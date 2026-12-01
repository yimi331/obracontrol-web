<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\ActividadTrabajador;
use App\Models\Cronograma;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Actividades del cronograma. Crear, editar, borrar y asignar trabajadores solo
 * se puede en un BORRADOR (lo valida la base de datos). Completar se hace sobre
 * el cronograma PUBLICADO y exige al menos un avance con evidencia.
 */
class ActividadController extends Controller
{
    public function store(Request $request, Cronograma $cronograma): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $cronograma->obra);

        $cronograma->actividades()->create($this->validar($request));

        return back()->with('ok', 'Actividad agregada.');
    }

    public function update(Request $request, Actividad $actividad): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $actividad->cronograma->obra);

        $actividad->update($this->validar($request));

        return back()->with('ok', 'Actividad actualizada.');
    }

    public function destroy(Actividad $actividad): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $actividad->cronograma->obra);

        $actividad->delete();

        return back()->with('ok', 'Actividad eliminada.');
    }

    /** Asigna un trabajador como RESPONSABLE o APOYO. */
    public function asignar(Request $request, Actividad $actividad): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $actividad->cronograma->obra);

        $datos = $request->validate([
            'id_trabajador'    => ['required', 'integer'],
            'rol_en_actividad' => ['required', Rule::in([ActividadTrabajador::RESPONSABLE, ActividadTrabajador::APOYO])],
        ]);

        // Que sea de la entidad y esté activo lo valida el trigger
        $trabajador = Trabajador::findOrFail($datos['id_trabajador']);
        $actividad->asignarTrabajador($trabajador, $datos['rol_en_actividad']);

        return back()->with('ok', "{$trabajador->nombre} asignado a «{$actividad->nombre}».");
    }

    public function quitar(Actividad $actividad, Trabajador $trabajador): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $actividad->cronograma->obra);

        $actividad->quitarTrabajador($trabajador);

        return back()->with('ok', "{$trabajador->nombre} ya no está en «{$actividad->nombre}».");
    }

    /** El líder marca la actividad como completada. */
    public function completar(Actividad $actividad): RedirectResponse
    {
        $this->authorize('registrarAvance', $actividad->cronograma->obra);

        $actividad->completar();

        return back()->with('ok', "Actividad «{$actividad->nombre}» completada.");
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre'       => ['required', 'string', 'max:100'],
            'descripcion'  => ['nullable', 'string', 'max:300'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin'    => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ]);
    }
}
