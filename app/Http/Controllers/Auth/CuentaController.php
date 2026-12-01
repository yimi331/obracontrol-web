<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lo que la cuenta necesita antes de usar el sistema (ver middleware CuentaCompleta):
 * cambiar la contraseña generada y aceptar la política de datos.
 * También sirve para que cualquier usuario cambie su contraseña cuando quiera.
 */
class CuentaController extends Controller
{
    public function editPassword(): View
    {
        return view('cuenta.password', [
            'obligatorio' => (bool) auth()->user()->debe_cambiar_password,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            // current_password compara con la contraseña guardada del usuario
            'password_actual' => ['required', 'current_password'],
            'password'        => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/',
                                  'confirmed', 'different:password_actual'],
        ], [
            'password.regex'     => 'La contraseña debe incluir letras y números.',
            'password.different' => 'La nueva contraseña debe ser diferente de la actual.',
        ]);

        $usuario = $request->user();
        $usuario->cambiarPassword($request->password);

        // Si todavía no acepta la política, el middleware lo lleva allá
        return redirect()->route($usuario->rutaInicio())->with('ok', 'Tu contraseña se cambió correctamente.');
    }

    public function editPolitica(): View
    {
        return view('cuenta.politica', [
            'version' => config('obracontrol.version_politica'),
        ]);
    }

    public function aceptarPolitica(Request $request): RedirectResponse
    {
        $request->validate(['acepta_politica' => ['accepted']]);

        $usuario = $request->user();
        $usuario->aceptarPolitica(config('obracontrol.version_politica'));

        return redirect()->route($usuario->rutaInicio())->with('ok', 'Gracias. Ya puedes usar ObraControl.');
    }
}
