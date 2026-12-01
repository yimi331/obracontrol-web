<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroGoogleRequest;
use App\Models\Cliente;
use App\Models\Usuario;
use App\Support\CuentaGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Continuar con Google" en la web:
 *   1. /auth/google lleva a la página de Google para elegir la cuenta.
 *   2. Google vuelve a /auth/google/callback con el correo (ya verificado).
 *      - Si ese correo tiene cuenta en ObraControl, entra como en el login normal.
 *      - Si no, se le pide lo que falta para crear su cuenta de cliente
 *        (documento, celular...) en /registro/google.
 */
class GoogleController extends Controller
{
    public const SESION = 'registro_google';

    /** Paso 1: ir a Google. */
    public function redirigir(): RedirectResponse
    {
        if (! CuentaGoogle::activo()) {
            return redirect()->route('login')->withErrors(['correo' =>
                'El acceso con Google todavía no está activado. Por ahora entra con tu correo y contraseña.']);
        }

        return $this->driver()->redirect();
    }

    /** Paso 2: Google vuelve aquí. */
    public function volver(Request $request): RedirectResponse
    {
        if (! CuentaGoogle::activo()) {
            return redirect()->route('login');
        }

        try {
            $google = $this->driver()->user();
        } catch (\Throwable $e) {
            // Canceló en Google, el enlace venció o Google no respondió
            report($e);

            return redirect()->route('login')->withErrors(['correo' => 'No pudimos conectarnos con Google. Inténtalo de nuevo.']);
        }

        $correo = strtolower(trim((string) $google->getEmail()));
        if ($correo === '' || ! ($google->user['email_verified'] ?? false)) {
            return redirect()->route('login')->withErrors(['correo' => 'Tu cuenta de Google no tiene un correo verificado.']);
        }

        if ($usuario = Usuario::where('correo', $correo)->first()) {
            return LoginController::ingresar($request, $usuario);
        }

        $request->session()->put(self::SESION, ['correo' => $correo, 'nombre' => (string) $google->getName()]);

        return redirect()->route('registro.google');
    }

    /** Correo de Google sin cuenta: formulario con lo que falta. */
    public function create(Request $request): View|RedirectResponse
    {
        $datos = $request->session()->get(self::SESION);
        if (! $datos) {
            return redirect()->route('login');
        }

        return view('auth.registro-google', $datos);
    }

    /** Crea la cuenta de cliente con el correo de Google y entra. */
    public function store(RegistroGoogleRequest $request): RedirectResponse
    {
        $datos = $request->session()->get(self::SESION);
        if (! $datos) {
            return redirect()->route('login');
        }

        // Pudo registrarse con ese correo en otra pestaña mientras tanto
        $usuario = Usuario::where('correo', $datos['correo'])->first();

        if (! $usuario) {
            $usuario = Cliente::registrar(
                // Contraseña al azar que nadie conoce: entra con Google
                ['correo' => $datos['correo'], 'password' => Str::password(32)],
                $request->safe()->only(['tipo_persona', 'nombre_razon_social', 'documento', 'telefono']),
                config('obracontrol.version_politica'),
            )->usuario;
        }

        $request->session()->forget(self::SESION);

        return LoginController::ingresar($request, $usuario)
            ->with('ok', '¡Bienvenido a ObraControl! Tu cuenta quedó creada.');
    }

    /** La dirección de vuelta se arma con el dominio por donde se entró (127.0.0.1, ngrok...). */
    private function driver(): \Laravel\Socialite\Two\AbstractProvider
    {
        return Socialite::driver('google')->redirectUrl(route('google.callback'));
    }
}
