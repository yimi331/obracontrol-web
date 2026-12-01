<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las secciones de trabajadores, solicitudes, cotizaciones y obras de la entidad
 * solo se pueden usar cuando la entidad ya está VERIFICADA por el super admin.
 * Si no, se le manda a su perfil con un aviso. Alias: 'entidad.verificada'.
 */
class EntidadVerificada
{
    public function handle(Request $request, Closure $next): Response
    {
        $entidad = $request->user()?->entidad;

        if (! $entidad?->estaVerificada()) {
            return redirect()->route('entidad.perfil.edit')
                ->with('error', 'Tu entidad debe estar verificada para usar esta sección. Completa el perfil y solicita la verificación.');
        }

        return $next($request);
    }
}
