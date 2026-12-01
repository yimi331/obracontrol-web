<?php

namespace App\Http\Controllers\Trabajador;

use App\Http\Controllers\Controller;
use App\Models\Vistas\VActividadTrabajador;
use App\Models\Vistas\VResumenObra;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    /**
     * Panel del trabajador: las obras donde es líder y sus actividades asignadas
     * en los cronogramas vigentes. Desde aquí entra a cada obra.
     */
    public function __invoke(Request $request): View
    {
        $trabajador = $request->user()->trabajador;

        return view('trabajador.inicio', [
            'trabajador'     => $trabajador->load('entidad'),
            'obrasLideradas' => VResumenObra::where('id_lider', $trabajador->id_trabajador)
                                    ->orderByDesc('id_obra')->get(),
            'actividades'    => VActividadTrabajador::where('id_trabajador', $trabajador->id_trabajador)
                                    ->orderBy('fecha_inicio')->get(),
        ]);
    }
}
