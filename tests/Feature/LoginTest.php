<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use DatabaseTransactions;   // cada prueba se deshace al terminar

    private static int $doc = 5000000;

    /** Crea la cuenta y su perfil (cliente, entidad o trabajador), como en el sistema real. */
    private function crearUsuario(string $rol, string $correo, string $estado = 'ACTIVO'): Usuario
    {
        $usuario = Usuario::create([
            'correo' => $correo, 'password_hash' => 'Clave12345', 'id_rol' => Rol::idDe($rol),
            'acepta_tratamiento_datos' => true, 'fecha_aceptacion_datos' => now(), 'version_politica' => '1.0',
            'estado' => $estado,
        ]);

        match ($rol) {
            Rol::CLIENTE => \App\Models\Cliente::create(['id_usuario' => $usuario->id_usuario, 'tipo_persona' => 'NATURAL',
                'nombre_razon_social' => 'Cliente', 'documento' => (string) self::$doc++, 'telefono' => '3001234567']),
            Rol::ADMIN_ENTIDAD => \App\Models\Entidad::create(['id_usuario_admin' => $usuario->id_usuario, 'razon_social' => 'Entidad']),
            Rol::TRABAJADOR, Rol::LIDER_OBRA => $this->perfilTrabajador($usuario),
            default => null,
        };

        return $usuario;
    }

    private function perfilTrabajador(Usuario $usuario): void
    {
        $admin = Usuario::create(['correo' => 'adm' . self::$doc++ . '@prueba.com', 'password_hash' => 'Clave12345',
            'id_rol' => Rol::idDe(Rol::ADMIN_ENTIDAD)]);
        $entidad = \App\Models\Entidad::create(['id_usuario_admin' => $admin->id_usuario, 'razon_social' => 'E',
            'nit' => '9' . self::$doc++ . '0-1', 'certificado_url' => 'c', 'descripcion' => 'd', 'telefono_contacto' => '6012345678']);
        $entidad->enviarAVerificacion();
        $entidad->verificar();
        \App\Models\Trabajador::create(['id_usuario' => $usuario->id_usuario, 'id_entidad' => $entidad->id_entidad,
            'nombre' => 'Trabajador', 'foto_url' => 'f.jpg']);
    }

    public function test_muestra_el_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Bienvenido de nuevo.')->assertSee('name="_token"', false);
    }

    public function test_la_raiz_es_la_pagina_publica_y_enlaza_al_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Quiénes somos')->assertSee(route('login'));
    }

    public function test_cada_rol_llega_a_su_panel(): void
    {
        $casos = [
            [Rol::CLIENTE, '/cliente', 'Mis solicitudes'],
            [Rol::ADMIN_ENTIDAD, '/entidad', 'Trabajadores'],
            [Rol::TRABAJADOR, '/trabajador', 'Mis actividades'],
            [Rol::LIDER_OBRA, '/trabajador', 'Mis actividades'],
            [Rol::SUPER_ADMIN, '/admin', 'Panel del super admin'],
        ];

        foreach ($casos as $i => [$rol, $url, $titulo]) {
            $this->crearUsuario($rol, "u{$i}@prueba.com");

            $this->post('/login', ['correo' => "  U{$i}@Prueba.com ", 'password' => 'Clave12345'])
                 ->assertRedirect($url);
            $this->get($url)->assertOk()->assertSee($titulo)->assertSee("u{$i}@prueba.com");   // la cabecera muestra el correo del usuario

            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_contrasena_incorrecta(): void
    {
        $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        $this->from('/login')->post('/login', ['correo' => 'ana@prueba.com', 'password' => 'mala'])
             ->assertRedirect('/login')
             ->assertSessionHasErrors(['correo' => 'Correo electrónico o contraseña incorrectos.'])
             ->assertSessionHasInput('correo', 'ana@prueba.com')
             ->assertSessionMissing('_old_input.password');
        $this->assertGuest();

        // el mensaje se ve en la página
        $this->followingRedirects()->from('/login')
             ->post('/login', ['correo' => 'ana@prueba.com', 'password' => 'mala'])
             ->assertSee('Correo electrónico o contraseña incorrectos.');
    }

    public function test_campos_vacios(): void
    {
        $this->from('/login')->post('/login', ['correo' => '', 'password' => ''])
             ->assertSessionHasErrors(['correo' => 'Ingresa tu correo electrónico.', 'password' => 'Ingresa tu contraseña.']);
    }

    public function test_cuenta_suspendida_no_entra(): void
    {
        $this->crearUsuario(Rol::TRABAJADOR, 'retirado@prueba.com', 'SUSPENDIDO');

        $this->from('/login')->post('/login', ['correo' => 'retirado@prueba.com', 'password' => 'Clave12345'])
             ->assertSessionHasErrors(['correo' => 'Tu cuenta está suspendida. Comunícate con el administrador.']);
        $this->assertGuest();
    }

    public function test_bloqueo_tras_5_intentos(): void
    {
        $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['correo' => 'ana@prueba.com', 'password' => 'mala']);
        }

        // ni con la contraseña correcta entra mientras está bloqueado
        $this->followingRedirects()->from('/login')
             ->post('/login', ['correo' => 'ana@prueba.com', 'password' => 'Clave12345'])
             ->assertSee('Demasiados intentos. Intenta de nuevo en');
        $this->assertGuest();
    }

    public function test_un_rol_no_entra_al_panel_de_otro(): void
    {
        $cliente = $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        $this->actingAs($cliente)->get('/admin')->assertForbidden();
        $this->actingAs($cliente)->get('/entidad')->assertForbidden();
        $this->actingAs($cliente)->get('/trabajador')->assertForbidden();
        $this->actingAs($cliente)->get('/cliente')->assertOk();
    }

    public function test_sin_sesion_lo_manda_al_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/cliente')->assertRedirect('/login');
    }

    public function test_con_sesion_el_login_lo_manda_a_su_panel(): void
    {
        $admin = $this->crearUsuario(Rol::SUPER_ADMIN, 'admin@prueba.com');

        $this->actingAs($admin)->get('/login')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/')->assertOk();   // la página pública se ve también con sesión
    }

    public function test_vuelve_a_la_pagina_que_intentaba_abrir(): void
    {
        $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        $this->get('/cliente')->assertRedirect('/login');
        $this->post('/login', ['correo' => 'ana@prueba.com', 'password' => 'Clave12345'])->assertRedirect('/cliente');
    }

    public function test_logout_muestra_mensaje(): void
    {
        $cliente = $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        $this->actingAs($cliente)->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertSee('Cerraste sesión correctamente.');
    }

    public function test_recuerda_el_correo_para_el_login_y_olvide_password(): void
    {
        $this->crearUsuario(Rol::CLIENTE, 'ana@prueba.com');

        // Sin haber iniciado sesión antes, los campos salen vacíos
        $this->get('/olvide-password')->assertOk()->assertDontSee('value="ana@prueba.com"', false);

        // Al iniciar sesión queda guardado el correo en una cookie
        $this->post('/login', ['correo' => ' Ana@Prueba.com ', 'password' => 'Clave12345'])
             ->assertCookie('ultimo_correo', 'ana@prueba.com');
        $this->post('/logout');

        // ...y aparece ya escrito en el login y en "¿Olvidaste tu contraseña?"
        $this->withCookie('ultimo_correo', 'ana@prueba.com')
             ->get('/login')->assertSee('value="ana@prueba.com"', false);
        $this->withCookie('ultimo_correo', 'ana@prueba.com')
             ->get('/olvide-password')->assertSee('value="ana@prueba.com"', false);

        // El correo escrito en el login (?correo=) tiene prioridad
        $this->withCookie('ultimo_correo', 'ana@prueba.com')
             ->get('/olvide-password?correo=otro@prueba.com')->assertSee('value="otro@prueba.com"', false);
    }

    public function test_paginas_legales_publicas(): void
    {
        $this->get('/privacidad')->assertOk()->assertSee('Política de privacidad')->assertSee('Ley 1581');
        $this->get('/terminos')->assertOk()->assertSee('Términos de uso');
        $this->get('/')->assertSee(route('privacidad'))->assertSee(route('terminos'));
        $this->get('/login')->assertSee(route('privacidad'));
    }
}
