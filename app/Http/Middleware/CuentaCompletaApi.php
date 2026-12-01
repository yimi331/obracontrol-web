<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Versión para la API del middleware CuentaCompleta de la web: en lugar
 * de redirigir, responde 403 con un código que la app entiende.
 *   1. CAMBIAR_PASSWORD: trabajador con contraseña generada por la entidad.
 *   2. ACEPTAR_POLITICA: no ha aceptado la política de datos (Ley 1581).
 * Alias: 'cuenta.completa.api' (bootstrap/app.php).
 */
class CuentaCompletaApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario?->debe_cambiar_password) {
            return response()->json([
                'message' => 'Antes de continuar debes cambiar la contraseña que te asignaron.',
                'codigo'  => 'CAMBIAR_PASSWORD',
            ], 403);
        }

        if ($usuario && ! $usuario->acepta_tratamiento_datos) {
            return response()->json([
                'message' => 'Antes de continuar debes aceptar la política de tratamiento de datos.',
                'codigo'  => 'ACEPTAR_POLITICA',
            ], 403);
        }

        return $next($request);
    }
}
