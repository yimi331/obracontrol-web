<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Mockery;
use Tests\TestCase;

/**
 * "Continuar con Google" en la web y en la app. Google se simula:
 * Socialite (web) devuelve un usuario falso y el endpoint tokeninfo (app) se finge con Http::fake.
 */
class GoogleLoginTest extends TestCase
{
    use DatabaseTransactions;

    private const CLIENT_ID = 'prueba.apps.googleusercontent.com';

    private ?string $documento = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => self::CLIENT_ID, 'services.google.client_secret' => 'secreto']);
    }

    /** Google (web) responderá con este correo. */
    private function googleDevuelve(string $correo, string $nombre = 'Ana Gómez', bool $verificado = true): void
    {
        $usuario = (new UsuarioGoogle())->setRaw(['email_verified' => $verificado])
            ->map(['email' => $correo, 'name' => $nombre]);

        $proveedor = Mockery::mock(GoogleProvider::class);
        $proveedor->shouldReceive('redirectUrl')->andReturnSelf();
        $proveedor->shouldReceive('user')->andReturn($usuario);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);
    }

    /** Google (app) dirá que el id_token es de este correo. */
    private function tokenDe(string $correo, string $aud = self::CLIENT_ID): void
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response([
            'iss' => 'https://accounts.google.com', 'aud' => $aud, 'email' => $correo,
            'email_verified' => 'true', 'name' => 'Ana Gómez',
        ])]);
    }

    private function cliente(string $correo, string $estado = 'ACTIVO'): Usuario
    {
        $usuario = Cliente::registrar(
            ['correo' => $correo, 'password' => 'Clave12345'],
            ['tipo_persona' => 'NATURAL', 'nombre_razon_social' => 'Ana', 'documento' => $this->documentoLibre(), 'telefono' => '3001234567'],
            '1.0',
        )->usuario;
        $usuario->update(['estado' => $estado]);

        return $usuario;
    }

    /** Un documento que no esté en la base (puede tener datos de demostración). */
    private function documentoLibre(): string
    {
        do {
            $doc = (string) random_int(1000000000, 1999999999);
        } while (Cliente::where('documento', $doc)->exists());

        return $doc;
    }

    private function datosCliente(): array
    {
        $this->documento ??= $this->documentoLibre();

        return ['tipo_persona' => 'NATURAL', 'nombre_razon_social' => 'Ana Gómez', 'documento' => $this->documento,
            'telefono' => '3001234567', 'password' => 'MiClave2026', 'acepta_politica' => '1'];
    }

    // ---------------- Web ----------------

    public function test_sin_configurar_el_boton_avisa(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google')->assertRedirect('/login')->assertSessionHasErrors('correo');
        $this->followingRedirects()->get('/auth/google')->assertSee('todavía no está activado');
    }

    public function test_login_y_registro_muestran_el_boton(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión con Google')->assertSee(route('google.redirigir'));
        $this->get('/registro')->assertOk()->assertSee('Crear cuenta con Google');
    }

    public function test_correo_con_cuenta_entra_directo(): void
    {
        $usuario = $this->cliente('ana@prueba.com');
        $this->googleDevuelve('Ana@Prueba.com');

        $this->get('/auth/google/callback')->assertRedirect('/cliente')->assertCookie('ultimo_correo', 'ana@prueba.com');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_cuenta_suspendida_no_entra_con_google(): void
    {
        $this->cliente('ana@prueba.com', 'SUSPENDIDO');
        $this->googleDevuelve('ana@prueba.com');

        $this->get('/auth/google/callback')->assertRedirect('/login')
             ->assertSessionHasErrors(['correo' => 'Tu cuenta está suspendida. Comunícate con el administrador.']);
        $this->assertGuest();
    }

    public function test_correo_sin_verificar_no_entra(): void
    {
        $this->cliente('ana@prueba.com');
        $this->googleDevuelve('ana@prueba.com', verificado: false);

        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('correo');
        $this->assertGuest();
    }

    public function test_correo_nuevo_completa_datos_y_queda_como_cliente(): void
    {
        $this->googleDevuelve('nuevo@gmail.com', 'Pedro Pérez');

        $this->get('/auth/google/callback')->assertRedirect('/registro/google');
        $this->get('/registro/google')->assertOk()->assertSee('nuevo@gmail.com')->assertSee('value="Pedro Pérez"', false);

        // Faltan datos: vuelve con los errores
        $this->from('/registro/google')->post('/registro/google', ['tipo_persona' => 'NATURAL'])
             ->assertRedirect('/registro/google')->assertSessionHasErrorsIn('cliente', ['documento', 'telefono', 'password', 'acepta_politica']);
        $this->assertGuest();

        $this->post('/registro/google', $this->datosCliente())->assertRedirect('/cliente');

        $usuario = Usuario::where('correo', 'nuevo@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($usuario);
        $this->assertSame(Rol::idDe(Rol::CLIENTE), $usuario->id_rol);
        $this->assertDatabaseHas('t_cliente', ['id_usuario' => $usuario->id_usuario, 'documento' => $this->documento]);

        // Ya no se puede volver a usar el formulario
        $this->post('/logout');
        $this->get('/registro/google')->assertRedirect('/login');

        // Y puede entrar también con su correo y la contraseña que creó
        $this->post('/login', ['correo' => 'nuevo@gmail.com', 'password' => 'MiClave2026'])->assertRedirect('/cliente');
    }

    public function test_registro_google_sin_pasar_por_google_lo_manda_al_login(): void
    {
        $this->get('/registro/google')->assertRedirect('/login');
        $this->post('/registro/google', $this->datosCliente())->assertRedirect('/login');
        $this->assertDatabaseMissing('t_usuario', ['correo' => 'nuevo@gmail.com']);
    }

    // ---------------- App móvil ----------------

    public function test_app_correo_con_cuenta_recibe_token(): void
    {
        $this->cliente('ana@prueba.com');
        $this->tokenDe('ana@prueba.com');

        $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])
             ->assertOk()->assertJsonStructure(['token', 'usuario'])->assertJsonPath('usuario.correo', 'ana@prueba.com');
    }

    public function test_app_token_de_otra_aplicacion_se_rechaza(): void
    {
        $this->cliente('ana@prueba.com');
        $this->tokenDe('ana@prueba.com', aud: 'otra-app.apps.googleusercontent.com');

        $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])->assertUnprocessable()->assertJsonMissingPath('token');
    }

    public function test_app_correo_nuevo_pide_datos_y_se_registra(): void
    {
        $this->tokenDe('nuevo@gmail.com');

        $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])
             ->assertOk()->assertJson(['registro_pendiente' => true, 'correo' => 'nuevo@gmail.com', 'nombre' => 'Ana Gómez']);

        $this->postJson('/api/v1/auth/google-registro', ['id_token' => 'x', ...$this->datosCliente()])
             ->assertCreated()->assertJsonStructure(['token', 'usuario']);
        $this->assertDatabaseHas('t_usuario', ['correo' => 'nuevo@gmail.com', 'id_rol' => Rol::idDe(Rol::CLIENTE)]);

        // La segunda vez ya entra directo
        $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])->assertOk()->assertJsonStructure(['token']);

        // Y también con correo y contraseña desde la app
        $this->postJson('/api/v1/auth/login', ['correo' => 'nuevo@gmail.com', 'password' => 'MiClave2026'])
             ->assertOk()->assertJsonStructure(['token']);
    }
}
