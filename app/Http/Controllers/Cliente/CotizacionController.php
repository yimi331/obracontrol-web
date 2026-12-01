<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * El cliente revisa una cotización y la acepta o la rechaza (pide ajustes).
 */
class CotizacionController extends Controller
{
    public function show(Cotizacion $cotizacion): View
    {
        $this->authorize('view', $cotizacion);

        $cotizacion->load(['items.material', 'solicitudEntidad.entidad', 'solicitudEntidad.solicitud']);

        return view('cliente.cotizaciones.show', compact('cotizacion'));
    }

    /**
     * Acepta la cotización. El procedimiento cancela lo que seguía abierto
     * con las demás entidades; después la entidad crea la obra.
     */
    public function aceptar(Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('responder', $cotizacion);

        $cotizacion->aceptar();

        return redirect()->route('cliente.solicitudes.show', $cotizacion->solicitudEntidad->id_solicitud)
            ->with('ok', 'Cotización aceptada. La entidad programará el inicio de la obra.');
    }

    /**
     * Rechaza la cotización con un motivo. Si era la última versión permitida,
     * la base de datos la deja SIN_ACUERDO y termina la negociación con esa entidad.
     */
    public function rechazar(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('responder', $cotizacion);

        $datos = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        $cotizacion->rechazar($datos['motivo']);

        $mensaje = $cotizacion->estado === Cotizacion::SIN_ACUERDO
            ? 'Cotización rechazada. Era la última versión permitida: la negociación con esta entidad terminó.'
            : 'Cotización rechazada. La entidad puede enviarte una versión ajustada.';

        return redirect()->route('cliente.solicitudes.show', $cotizacion->solicitudEntidad->id_solicitud)
            ->with('ok', $mensaje);
    }
}
