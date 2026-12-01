<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\SolicitudRequest;
use App\Models\AdjuntoSolicitud;
use App\Models\Solicitud;
use App\Models\Vistas\VEntidadVerificada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Solicitudes de obra del cliente: crear, ver, editar (mientras es borrador),
 * borrar (mientras es borrador) y enviar a una o varias entidades.
 */
class SolicitudController extends Controller
{
    public function index(Request $request): View
    {
        return view('cliente.solicitudes.index', [
            'solicitudes' => $request->user()->cliente->solicitudes()
                ->with('vistaEstado')->withCount('envios')
                ->orderByDesc('fecha_creacion')->get(),
        ]);
    }

    public function create(): View
    {
        return view('cliente.solicitudes.form', ['solicitud' => new Solicitud()]);
    }

    public function store(SolicitudRequest $request): RedirectResponse
    {
        $solicitud = DB::transaction(function () use ($request) {
            $solicitud = $request->user()->cliente->solicitudes()->create(
                $request->safe()->except('archivos')
            );
            $this->guardarAdjuntos($request, $solicitud);

            return $solicitud;
        });

        return redirect()->route('cliente.solicitudes.show', $solicitud)
            ->with('ok', 'Solicitud creada. Ahora elige a qué entidades enviarla.');
    }

    public function show(Solicitud $solicitud): View
    {
        $this->authorize('view', $solicitud);

        $solicitud->load(['adjuntos', 'vistaEstado', 'envios.entidad', 'envios.cotizaciones']);

        // Entidades verificadas a las que todavía no se ha enviado
        $yaEnviadas = $solicitud->envios->pluck('id_entidad');
        $entidadesDisponibles = VEntidadVerificada::whereNotIn('id_entidad', $yaEnviadas)
            ->orderBy('razon_social')->get();

        return view('cliente.solicitudes.show', compact('solicitud', 'entidadesDisponibles'));
    }

    public function edit(Solicitud $solicitud): View
    {
        $this->authorize('update', $solicitud);

        return view('cliente.solicitudes.form', compact('solicitud'));
    }

    public function update(SolicitudRequest $request, Solicitud $solicitud): RedirectResponse
    {
        $this->authorize('update', $solicitud);

        $solicitud->update($request->safe()->except('archivos'));
        $this->guardarAdjuntos($request, $solicitud);

        return redirect()->route('cliente.solicitudes.show', $solicitud)->with('ok', 'Solicitud actualizada.');
    }

    public function destroy(Solicitud $solicitud): RedirectResponse
    {
        $this->authorize('delete', $solicitud);

        // Borra uno por uno para que también se borren los archivos del disco
        $solicitud->adjuntos->each->delete();
        $solicitud->delete();

        return redirect()->route('cliente.solicitudes.index')->with('ok', 'Solicitud eliminada.');
    }

    /**
     * Envía la solicitud a las entidades elegidas. La base de datos valida que
     * estén verificadas y calcula el plazo de respuesta de cada una.
     */
    public function enviar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $this->authorize('enviar', $solicitud);

        $datos = $request->validate([
            'entidades'   => ['required', 'array', 'min:1'],
            'entidades.*' => ['integer'],
        ], [
            'entidades.required' => 'Elige al menos una entidad.',
        ]);

        $solicitud->enviarA($datos['entidades']);

        $total = count($datos['entidades']);

        return back()->with('ok', $total === 1
            ? 'Solicitud enviada a 1 entidad.'
            : "Solicitud enviada a {$total} entidades.");
    }

    private function guardarAdjuntos(Request $request, Solicitud $solicitud): void
    {
        foreach ($request->file('archivos', []) as $archivo) {
            AdjuntoSolicitud::crearDesdeArchivo($archivo, ['id_solicitud' => $solicitud->id_solicitud]);
        }
    }
}
