<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Antes de usar el sistema, la cuenta debe estar "completa":
 *   1. Si tiene debe_cambiar_password (trabajadores con contraseña generada),
 *      primero cambia la contraseña.
 *   2. Si no ha aceptado la Política de Tratamiento de Datos (Ley 1581),
 *      primero la acepta.
 *
 * Se pone en todas las rutas de los paneles. Alias: 'cuenta.completa'.
 */
class CuentaCompleta
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario?->debe_cambiar_password) {
            return redirect()->route('cuenta.password')
                ->with('error', 'Antes de continuar debes cambiar la contraseña que te asignaron.');
        }

        if ($usuario && ! $usuario->acepta_tratamiento_datos) {
            return redirect()->route('cuenta.politica');
        }

        return $next($request);
    }
}
