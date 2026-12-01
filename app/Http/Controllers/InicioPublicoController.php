<?php

namespace App\Http\Controllers;

use App\Models\Entidad;
use Illuminate\View\View;

/**
 * Página pública de inicio ("/"). Muestra las empresas verificadas reales
 * de la base de datos.
 */
class InicioPublicoController extends Controller
{
    public function __invoke(): View
    {
        return view('publico.inicio', [
            // Las mejor calificadas primero; las que aún no tienen calificación, al final
            'empresas' => Entidad::verificadas()
                ->orderByRaw('calificacion_promedio IS NULL, calificacion_promedio DESC')
                ->orderBy('razon_social')
                ->limit(6)
                ->get(['id_entidad', 'razon_social', 'descripcion', 'calificacion_promedio']),
        ]);
    }
}
