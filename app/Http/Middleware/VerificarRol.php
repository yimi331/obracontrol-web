<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a los usuarios que tienen alguno de los roles indicados.
 *
 * Uso en las rutas:
 *   ->middleware('rol:CLIENTE')
 *   ->middleware('rol:LIDER_OBRA,TRABAJADOR')   (varios roles separados por coma)
 *
 * Si el usuario no tiene el rol, responde 403 (prohibido).
 * El alias 'rol' se registra en bootstrap/app.php.
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()?->tieneRol(...$roles)) {
            abort(403, 'No tienes permiso para entrar aquí.');
        }

        return $next($request);
    }
}
