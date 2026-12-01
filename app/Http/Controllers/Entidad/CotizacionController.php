<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use App\Http\Requests\Entidad\CotizacionRequest;
use App\Models\Material;
use App\Models\SolicitudEntidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * La entidad envía una cotización (la primera o una versión corregida).
 * La versión, el total y el máximo de versiones los maneja la base de datos.
 */
class CotizacionController extends Controller
{
    public function create(SolicitudEntidad $envio): View
    {
        $this->authorize('cotizar', $envio);

        $envio->load(['solicitud', 'ultimaCotizacion.items']);

        return view('entidad.cotizaciones.form', [
            'envio'      => $envio,
            'materiales' => Material::activos()->orderBy('tipo')->orderBy('nombre')->get(),
            // Si el cliente rechazó la anterior, el formulario arranca con esos ítems
            'anterior'   => $envio->ultimaCotizacion,
        ]);
    }

    public function store(CotizacionRequest $request, SolicitudEntidad $envio): RedirectResponse
    {
        $this->authorize('cotizar', $envio);

        $cotizacion = $envio->crearCotizacion(
            $request->safe()->only(['plazo_estimado', 'tipo_plazo']),
            $request->validated('items'),
        );

        return redirect()->route('entidad.solicitudes.show', $envio)
            ->with('ok', "Cotización versión {$cotizacion->version} enviada por $ " . number_format($cotizacion->monto_total, 0, ',', '.') . '.');
    }
}
