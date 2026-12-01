<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Vistas\VActividadVencida;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    /**
     * Panel de la entidad: estado de verificación, solicitudes por responder,
     * cotizaciones aceptadas que esperan que se cree la obra, obras y actividades vencidas.
     */
    public function __invoke(Request $request): View
    {
        $entidad = $request->user()->entidad;

        $obras = $entidad->obras()->orderByDesc('id_obra')->get();

        return view('entidad.inicio', [
            'entidad'              => $entidad,
            'solicitudesPendientes'=> $entidad->solicitudesRecibidas()->pendientes()->with('solicitud')->get(),
            'cotizacionesSinObra'  => Cotizacion::where('estado', Cotizacion::ACEPTADA)
                ->whereDoesntHave('obra')
                ->whereHas('solicitudEntidad', fn ($q) => $q->where('id_entidad', $entidad->id_entidad))
                ->with('solicitudEntidad.solicitud')
                ->get(),
            'obras'                => $obras,
            'actividadesVencidas'  => VActividadVencida::whereIn('id_obra', $obras->pluck('id_obra'))->get(),
            'trabajadoresActivos'  => $entidad->trabajadores()->activos()->count(),
        ]);
    }
}
