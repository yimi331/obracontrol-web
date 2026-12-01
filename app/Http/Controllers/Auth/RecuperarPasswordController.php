<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * "¿Olvidaste tu contraseña?" en dos pasos:
 *   1. El usuario escribe su correo → se le envía un enlace con un token.
 *   2. Abre el enlace y escribe la contraseña nueva → se cambia y el token se borra.
 *
 * Laravel (Password broker) genera, guarda (tabla password_reset_tokens),
 * vence (60 min) y valida los tokens.
 */
class RecuperarPasswordController extends Controller
{
    /**
     * Envía el enlace (lo usan la web y la app). Solo se envía si el correo
     * pertenece a una cuenta. Devuelve el estado del Password broker, o
     * 'ERROR_CORREO' si el servidor de correo falló (queda en el log).
     */
    public static function enviar(string $correo): string
    {
        try {
            return Password::sendResetLink(['correo' => $correo]);
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            report($e);

            return 'ERROR_CORREO';
        }
    }

    /** Paso 1: formulario para pedir el enlace. */
    public function create(): View
    {
        // Correo ya escrito: el que venía en el login (?correo=) o el último
        // con el que se inició sesión en este navegador.
        $correo = (string) request()->query('correo', LoginController::correoRecordado(request()));

        return view('auth.olvide-password', ['correo' => $correo]);
    }

    /** Paso 1: envía el enlace al correo. */
    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->merge(['correo' => strtolower(trim((string) $request->correo))]);

        $request->validate(
            ['correo' => ['required', 'email']],
            [
                'correo.required' => 'Escribe el correo de tu cuenta.',
                'correo.email'    => 'El correo no tiene un formato válido.',
            ],
        );

        $estado = self::enviar($request->correo);

        if ($estado === 'ERROR_CORREO') {
            return back()->onlyInput('correo')->withErrors([
                'correo' => 'No pudimos enviar el correo en este momento. Inténtalo de nuevo en unos minutos.',
            ]);
        }

        if ($estado === Password::RESET_THROTTLED) {
            return back()->onlyInput('correo')->withErrors([
                'correo' => 'Ya te enviamos un enlace hace poco. Espera un minuto antes de pedir otro.',
            ]);
        }

        // Mismo mensaje exista o no la cuenta: así nadie puede averiguar
        // qué correos están registrados.
        return back()->with('ok', 'Si el correo está registrado, te enviamos un enlace para crear una contraseña nueva. '
            . 'Revisa tu bandeja de entrada (y la carpeta de spam).');
    }

    /** Paso 2: formulario de la contraseña nueva (se llega desde el enlace del correo). */
    public function edit(Request $request, string $token): View
    {
        return view('auth.restablecer-password', [
            'token'  => $token,
            'correo' => $request->query('correo', ''),
        ]);
    }

    /** Paso 2: guarda la contraseña nueva. */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['correo' => strtolower(trim((string) $request->correo))]);

        $request->validate(
            [
                'token'    => ['required'],
                'correo'   => ['required', 'email'],
                'password' => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
            ],
            [
                'correo.required'    => 'Escribe el correo de tu cuenta.',
                'correo.email'       => 'El correo no tiene un formato válido.',
                'password.required'  => 'Escribe la contraseña nueva.',
                'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
                'password.regex'     => 'La contraseña debe incluir letras y números.',
                'password.confirmed' => 'Las dos contraseñas no coinciden.',
            ],
        );

        $estado = Password::reset(
            $request->only('correo', 'password', 'password_confirmation', 'token'),
            function (Usuario $usuario, string $password) {
                $usuario->cambiarPassword($password);   // el cast 'hashed' la encripta
                $usuario->tokens()->delete();            // cierra la sesión de la app móvil
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->onlyInput('correo')->withErrors([
                'correo' => 'El enlace no es válido o ya venció. Pide uno nuevo desde "¿Olvidaste tu contraseña?".',
            ]);
        }

        return redirect()->route('login')->with('ok', 'Tu contraseña se cambió. Ya puedes iniciar sesión con la nueva.');
    }
}
