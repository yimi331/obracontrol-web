<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    // Intentos fallidos permitidos antes de bloquear, y por cuántos segundos
    private const MAX_INTENTOS = 5;
    private const SEGUNDOS_BLOQUEO = 60;

    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Procesa el formulario de inicio de sesión.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validar que vengan los dos campos
        $datos = $request->validate(
            [
                'correo'   => ['required', 'email'],
                'password' => ['required', 'string'],
            ],
            [
                'correo.required'   => 'Ingresa tu correo electrónico.',
                'correo.email'      => 'El correo no tiene un formato válido.',
                'password.required' => 'Ingresa tu contraseña.',
            ],
        );

        $correo = strtolower(trim($datos['correo']));

        // 2. Frenar intentos repetidos (protege contra adivinar contraseñas).
        //    La llave combina el correo y la IP de quien intenta.
        $llave = Str::transliterate($correo . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            $segundos = RateLimiter::availableIn($llave);

            return back()->onlyInput('correo')->withErrors([
                'correo' => "Demasiados intentos. Intenta de nuevo en {$segundos} segundos.",
            ]);
        }

        // 3. Comprobar correo y contraseña. Auth::attempt busca el usuario por
        //    correo y compara la contraseña con password_hash.
        if (! Auth::attempt(['correo' => $correo, 'password' => $datos['password']])) {
            RateLimiter::hit($llave, self::SEGUNDOS_BLOQUEO);

            return back()->onlyInput('correo')->withErrors([
                'correo' => 'Correo electrónico o contraseña incorrectos.',
            ]);
        }

        RateLimiter::clear($llave);
        /** @var \App\Models\Usuario $usuario */
        $usuario = Auth::user();

        // 4. No pueden entrar: una cuenta suspendida (trabajador retirado, sanción...)
        //    ni una cuenta corporativa que el super admin todavía no ha verificado.
        if ($motivo = $usuario->motivoAccesoBloqueado()) {
            $this->cerrarSesion($request);

            return back()->onlyInput('correo')->withErrors(['correo' => $motivo]);
        }

        // 5. Nueva sesión (evita que alguien reutilice una sesión vieja) y
        //    redirección al panel según el rol. intended() lleva a la página que
        //    el usuario intentaba abrir antes de que le pidieran iniciar sesión.
        $request->session()->regenerate();

        return redirect()->intended(route($usuario->rutaInicio()));
    }

    /**
     * Cierra la sesión.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->cerrarSesion($request);

        return redirect()->route('login')->with('ok', 'Cerraste sesión correctamente.');
    }

    private function cerrarSesion(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();      // borra los datos de la sesión
        $request->session()->regenerateToken(); // nuevo token CSRF
    }
}
