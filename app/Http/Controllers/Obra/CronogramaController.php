<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Cronograma;
use App\Models\Obra;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cronograma de la obra. Siempre se edita un BORRADOR:
 *   - la primera vez se crea vacío (normalmente lo arma la entidad);
 *   - después, "nueva versión" copia el vigente para replanear (normalmente el líder).
 * Al publicar, el vigente pasa a REEMPLAZADO.
 */
class CronogramaController extends Controller
{
    /** Crea el borrador (vacío o copia del vigente) y lleva a editarlo. */
    public function store(Obra $obra): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $obra);

        // Si ya hay un borrador en preparación, se sigue con ese
        if ($obra->cronogramaBorrador) {
            return redirect()->route('cronogramas.edit', $obra->cronogramaBorrador);
        }

        $borrador = $obra->cronogramaVigente
            ? Cronograma::nuevaVersion($obra)
            : Cronograma::create(['id_obra' => $obra->id_obra]);

        return redirect()->route('cronogramas.edit', $borrador)
            ->with('ok', "Borrador del cronograma versión {$borrador->version} creado.");
    }

    public function edit(Cronograma $cronograma): View|RedirectResponse
    {
        $obra = $cronograma->obra;
        $this->authorize('gestionarCronograma', $obra);

        if (! $cronograma->estaEnBorrador()) {
            return redirect()->route('obras.show', $obra)->with('error', 'Ese cronograma ya no está en borrador.');
        }

        $cronograma->load('actividades.trabajadores');

        return view('obras.cronograma', [
            'cronograma'   => $cronograma,
            'obra'         => $obra,
            'trabajadores' => Trabajador::where('id_entidad', $obra->resumen->id_entidad)
                                ->activos()->orderBy('nombre')->get(),
        ]);
    }

    /** Publica el borrador. Exige actividades y un RESPONSABLE en cada una. */
    public function publicar(Cronograma $cronograma): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $cronograma->obra);

        $cronograma->publicar();

        return redirect()->route('obras.show', $cronograma->id_obra)
            ->with('ok', "Cronograma versión {$cronograma->version} publicado.");
    }

    /** Descarta el borrador (sus actividades se borran con él). */
    public function destroy(Cronograma $cronograma): RedirectResponse
    {
        $this->authorize('gestionarCronograma', $cronograma->obra);

        $idObra = $cronograma->id_obra;
        $cronograma->delete();

        return redirect()->route('obras.show', $idObra)->with('ok', 'Borrador descartado.');
    }
}
