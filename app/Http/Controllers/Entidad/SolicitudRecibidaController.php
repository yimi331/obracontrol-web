<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use App\Models\SolicitudEntidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Solicitudes que los clientes le enviaron a la entidad.
 * La entidad acepta revisarlas (y luego cotiza) o las rechaza.
 */
class SolicitudRecibidaController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado');

        $envios = $request->user()->entidad->solicitudesRecibidas()
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->with(['solicitud', 'ultimaCotizacion'])
            ->orderByDesc('fecha_envio')
            ->get();

        return view('entidad.solicitudes.index', compact('envios', 'estado'));
    }

    public function show(SolicitudEntidad $envio): View
    {
        $this->authorize('view', $envio);

        $envio->load(['solicitud.adjuntos', 'solicitud.cliente', 'cotizaciones.items.material']);

        return view('entidad.solicitudes.show', compact('envio'));
    }

    /** Acepta revisar la solicitud: desde aquí la entidad puede cotizar. */
    public function aprobar(SolicitudEntidad $envio): RedirectResponse
    {
        $this->authorize('responder', $envio);

        $envio->aprobar();

        return redirect()->route('entidad.cotizaciones.create', $envio)
            ->with('ok', 'Aceptaste la solicitud. Ahora prepara la cotización.');
    }

    public function rechazar(Request $request, SolicitudEntidad $envio): RedirectResponse
    {
        $this->authorize('responder', $envio);

        $datos = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        $envio->rechazar($datos['motivo']);

        return redirect()->route('entidad.solicitudes.index')->with('ok', 'Solicitud rechazada.');
    }
}
