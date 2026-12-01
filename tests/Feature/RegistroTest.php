<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Entidad;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use DatabaseTransactions;

    private function datosCliente(array $cambios = []): array
    {
        return array_merge([
            'tipo' => 'cliente', 'tipo_persona' => 'NATURAL', 'nombre_razon_social' => 'Ana Pérez',
            'documento' => '1.098.765.431', 'telefono' => '+57 300 123 4567',
            'correo' => '  Ana@Correo.COM ', 'password' => 'Clave12345', 'acepta_politica' => '1',
        ], $cambios);
    }

    private function datosEntidad(array $cambios = []): array
    {
        return array_merge([
            'tipo' => 'entidad', 'razon_social' => 'Constructora SAS', 'nit' => '908.765.432-1',
            'telefono_contacto' => '601 234 5678', 'correo' => 'admin@constructora.com',
            'descripcion' => 'Construcción y remodelación de vivienda en Bogotá.',
            'certificado' => UploadedFile::fake()->create('certificado.pdf', 120, 'application/pdf'),
            'password' => 'Clave12345', 'acepta_politica' => '1',
        ], $cambios);
    }

    public function test_muestra_la_pagina_y_el_login_la_enlaza(): void
    {
        $this->get('/registro')->assertOk()->assertSee('Construyamos el comienzo.')->assertSee('name="tipo_persona"', false);
        $this->get('/login')->assertSee(route('registro'));
    }

    public function test_registra_cliente_limpia_datos_y_entra(): void
    {
        $this->post('/registro/cliente', $this->datosCliente())->assertRedirect('/cliente');

        $usuario = Usuario::where('correo', 'ana@correo.com')->first();
        $this->assertNotNull($usuario);
        $this->assertAuthenticatedAs($usuario);
        $this->assertTrue($usuario->tieneRol(Rol::CLIENTE));
        $this->assertTrue($usuario->acepta_tratamiento_datos);
        $this->assertSame('1.0', $usuario->version_politica);

        $cliente = $usuario->cliente;
        $this->assertSame('1098765431', $cliente->documento);
        $this->assertSame('+573001234567', $cliente->telefono);

        $this->get('/cliente')->assertSee('¡Bienvenido a ObraControl! Tu cuenta quedó creada.');
    }

    public function test_registra_entidad_en_revision_y_no_entra(): void
    {
        Storage::fake('public');
        $this->post('/registro/entidad', $this->datosEntidad())->assertRedirect('/login')->assertSessionHas('ok');

        $entidad = Entidad::where('nit', '908765432-1')->first();
        $this->assertNotNull($entidad);
        $this->assertSame('PENDIENTE', $entidad->fresh()->estado_verificacion);
        $this->assertSame('6012345678', $entidad->telefono_contacto);
        Storage::disk('public')->assertExists($entidad->certificado_url);
        $this->assertTrue($entidad->administrador->tieneRol(Rol::ADMIN_ENTIDAD));
        $this->assertGuest();   // queda en revisión: no inicia sesión

        // Mientras está en revisión no puede iniciar sesión
        $this->post('/login', ['correo' => 'admin@constructora.com', 'password' => 'Clave12345'])
             ->assertSessionHasErrors('correo');
        $this->assertGuest();
    }

    public function test_entidad_exige_certificado_pdf_y_descripcion(): void
    {
        $this->from('/registro')->post('/registro/entidad', $this->datosEntidad([
            'certificado' => UploadedFile::fake()->create('foto.txt', 10, 'text/plain'), 'descripcion' => 'corta',
        ]))->assertSessionHasErrorsIn('entidad', [
            'certificado' => 'El certificado debe ser un archivo PDF.',
            'descripcion' => 'La descripción debe tener al menos 20 caracteres.',
        ]);
    }

    public function test_api_registra_entidad_en_revision(): void
    {
        Storage::fake('public');
        $this->postJson('/api/v1/auth/registro-entidad', $this->datosEntidad(['correo' => 'app@constructora.com']))
             ->assertCreated()->assertJsonPath('estado', 'PENDIENTE')->assertJsonMissingPath('token');

        $this->postJson('/api/v1/auth/login', ['correo' => 'app@constructora.com', 'password' => 'Clave12345'])
             ->assertStatus(422)->assertJsonPath('message',
                 'Tu cuenta corporativa está en revisión. Podrás iniciar sesión cuando el administrador '
                 . 'verifique los datos y el certificado de tu empresa.');
    }

    public function test_errores_del_cliente_en_su_bolsa_y_en_espanol(): void
    {
        $this->from('/registro')->post('/registro/cliente', [
            'tipo' => 'cliente', 'tipo_persona' => 'OTRO', 'nombre_razon_social' => '', 'documento' => 'abc',
            'telefono' => '12', 'correo' => 'malo', 'password' => 'corta', 'acepta_politica' => '',
        ])->assertRedirect('/registro')->assertSessionHasErrorsIn('cliente', [
            'tipo_persona' => 'Elige si eres persona natural o jurídica.',
            'nombre_razon_social' => 'Escribe tu nombre o la razón social.',
            'telefono' => 'El celular debe tener entre 7 y 10 números (puede empezar por +57).',
            'correo' => 'El correo no tiene un formato válido.',
            'password' => 'La contraseña debe tener al menos 8 caracteres.',
            'acepta_politica' => 'Debes aceptar la política de tratamiento de datos.',
        ]);
        $this->assertGuest();
    }

    public function test_contrasena_sin_numeros(): void
    {
        $this->from('/registro')->post('/registro/cliente', $this->datosCliente(['password' => 'SoloLetras']))
             ->assertSessionHasErrorsIn('cliente', ['password' => 'La contraseña debe incluir letras y números.']);
    }

    public function test_juridica_exige_nit_con_digito(): void
    {
        $this->from('/registro')->post('/registro/cliente', $this->datosCliente(['tipo_persona' => 'JURIDICA', 'documento' => '900123456']))
             ->assertSessionHasErrorsIn('cliente', ['documento']);

        $this->post('/registro/cliente', $this->datosCliente(['tipo_persona' => 'JURIDICA', 'documento' => '900.123.456-7']))
             ->assertRedirect('/cliente');
    }

    public function test_correo_y_documento_repetidos(): void
    {
        $this->post('/registro/cliente', $this->datosCliente());
        $this->post('/logout');

        $this->from('/registro')->post('/registro/cliente', $this->datosCliente(['correo' => 'ANA@correo.com']))
             ->assertSessionHasErrorsIn('cliente', ['correo' => 'Ya existe una cuenta con ese correo.', 'documento' => 'Ya existe una cuenta con ese documento.']);
    }

    public function test_nit_repetido_y_formato(): void
    {
        Storage::fake('public');
        $this->post('/registro/entidad', $this->datosEntidad());

        $this->from('/registro')->post('/registro/entidad', $this->datosEntidad(['correo' => 'otro@constructora.com']))
             ->assertSessionHasErrorsIn('entidad', ['nit' => 'Ya existe una entidad registrada con ese NIT.']);
        $this->from('/registro')->post('/registro/entidad', $this->datosEntidad(['nit' => '12345']))
             ->assertSessionHasErrorsIn('entidad', ['nit']);
    }

    public function test_al_fallar_reabre_la_pestana_y_conserva_lo_escrito(): void
    {
        $html = $this->followingRedirects()->from('/registro')
            ->post('/registro/entidad', $this->datosEntidad(['nit' => 'malo']))
            ->assertSee('El NIT debe tener de 8 a 10 números')
            ->assertSee('value="Constructora SAS"', false)
            ->getContent();

        // La pestaña corporativa queda marcada y el formulario de cliente no hereda el correo
        $this->assertMatchesRegularExpression('/id="tipo-corporativo" class="oculto"\s+checked/', $html);
        $this->assertStringNotContainsString('id="cli-correo" name="correo" placeholder="nombre@correo.com"' . "\n" . '                   value="admin@constructora.com"', $html);
        $this->assertStringNotContainsString('value="Clave12345"', $html);
    }

    public function test_con_sesion_no_entra_al_registro(): void
    {
        $this->post('/registro/cliente', $this->datosCliente());
        $this->get('/registro')->assertRedirect('/cliente');
    }
}
