<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Novedad;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    /**
     * Panel del cliente: indicadores, cotizaciones por revisar, extensiones que
     * esperan su decisión, sus obras y sus solicitudes más recientes.
     */
    public function __invoke(Request $request): View
    {
        $cliente = $request->user()->cliente;
        $obras   = $cliente->obras()->orderByDesc('id_obra')->get();

        return view('cliente.inicio', [
            'cliente'      => $cliente,
            'obras'        => $obras,
            'solicitudes'  => $cliente->solicitudes()->with('vistaEstado')->withCount('envios')
                                ->orderByDesc('fecha_creacion')->limit(5)->get(),
            'totalSolicitudes' => $cliente->solicitudes()->count(),

            // Cotizaciones que el cliente debe aceptar o rechazar
            'cotizaciones' => Cotizacion::where('estado', Cotizacion::PENDIENTE)
                ->whereHas('solicitudEntidad.solicitud', fn ($q) => $q->where('id_cliente', $cliente->id_cliente))
                ->with(['solicitudEntidad.entidad', 'solicitudEntidad.solicitud'])
                ->orderByDesc('fecha_envio')->get(),

            // Extensiones de plazo que la entidad ya aprobó y esperan al cliente
            'decisiones'   => Novedad::whereIn('id_obra', $obras->pluck('id_obra'))
                ->where('estado', Novedad::ABIERTA)
                ->where('decision_entidad', Novedad::DECISION_APROBADA)
                ->where('decision_cliente', Novedad::DECISION_PENDIENTE)
                ->with('tipo')->get(),
        ]);
    }
}
