<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Obra;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Obras de la entidad: listado y creación de la obra a partir de una cotización aceptada.
 * Ver y gestionar una obra se hace en las rutas compartidas de obra (Obra\ObraController).
 */
class ObraController extends Controller
{
    public function index(Request $request): View
    {
        return view('entidad.obras.index', [
            'obras' => $request->user()->entidad->obras()->orderByDesc('id_obra')->get(),
        ]);
    }

    public function create(Request $request, Cotizacion $cotizacion): View
    {
        $this->authorize('crearObra', $cotizacion);

        return view('entidad.obras.form', [
            'cotizacion' => $cotizacion->load('solicitudEntidad.solicitud'),
            'lideres'    => $request->user()->entidad->trabajadores()->lideresElegibles()->orderBy('nombre')->get(),
        ]);
    }

    /**
     * Crea la obra. La base de datos valida que la cotización esté aceptada y que el
     * líder sea un trabajador activo de la entidad con es_lider; la obra nace EN_EJECUCION.
     */
    public function store(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('crearObra', $cotizacion);

        $entidad = $request->user()->entidad;

        $datos = $request->validate([
            'id_lider'           => ['required', 'integer', Rule::exists('t_trabajador', 'id_trabajador')
                                        ->where('id_entidad', $entidad->id_entidad)
                                        ->where('estado', Trabajador::ACTIVO)
                                        ->where('es_lider', true)],
            'fecha_inicio'       => ['required', 'date'],
            'fecha_fin_estimada' => ['required', 'date', 'after:fecha_inicio'],
        ], [
            'id_lider.exists' => 'Elige un trabajador activo que pueda ser líder.',
        ]);

        $obra = Obra::create([...$datos, 'id_cotizacion' => $cotizacion->id_cotizacion]);

        return redirect()->route('obras.show', $obra)
            ->with('ok', 'Obra creada. Ahora arma el cronograma con sus actividades.');
    }
}
