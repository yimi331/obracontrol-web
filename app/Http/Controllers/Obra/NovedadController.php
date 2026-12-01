<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Novedad;
use App\Models\Obra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Novedades de la obra: el líder o el cliente las registran; la entidad y el
 * cliente deciden las extensiones de plazo; la entidad decide las internas y
 * cierra las informativas.
 */
class NovedadController extends Controller
{
    public function store(Request $request, Obra $obra): RedirectResponse
    {
        $this->authorize('registrarNovedad', $obra);

        $datos = $request->validate([
            'tipo_novedad'     => ['required', 'string', Rule::exists('t_tipo_novedad', 'codigo')],
            'descripcion'      => ['required', 'string', 'max:500'],
            'dias_solicitados' => ['nullable', 'integer', 'gt:0', 'max:365'],
            'archivos'         => ['nullable', 'array', 'max:10'],
            'archivos.*'       => ['file', 'mimes:jpg,jpeg,png,webp,heic,mp4,mov,pdf', 'max:102400'],
        ]);

        // Si el tipo exige adjunto lo valida el modelo; el resto, el trigger
        Novedad::registrar($obra, $request->user(), $datos, $request->file('archivos', []));

        return back()->with('ok', 'Novedad registrada.');
    }

    public function decidirComoEntidad(Request $request, Novedad $novedad): RedirectResponse
    {
        $this->authorize('decidirComoEntidad', $novedad);

        $datos = $this->validarDecision($request);
        $novedad->decidirEntidad($datos['decision'], $datos['observacion']);

        return back()->with('ok', 'Decisión registrada.');
    }

    public function decidirComoCliente(Request $request, Novedad $novedad): RedirectResponse
    {
        $this->authorize('decidirComoCliente', $novedad);

        $datos = $this->validarDecision($request);
        $novedad->decidirCliente($datos['decision'], $datos['observacion']);

        return back()->with('ok', $novedad->estado === Novedad::APROBADA && $novedad->esExtensionDePlazo()
            ? "Aprobaste la extensión: la obra tiene {$novedad->dias_solicitados} días más."
            : 'Decisión registrada.');
    }

    public function cerrar(Request $request, Novedad $novedad): RedirectResponse
    {
        $this->authorize('cerrar', $novedad);

        $datos = $request->validate(['observacion' => ['required', 'string', 'max:300']]);
        $novedad->cerrar($datos['observacion']);

        return back()->with('ok', 'Novedad cerrada.');
    }

    private function validarDecision(Request $request): array
    {
        return $request->validate([
            'decision'    => ['required', Rule::in([Novedad::DECISION_APROBADA, Novedad::DECISION_RECHAZADA])],
            'observacion' => ['required', 'string', 'max:300'],
        ]);
    }
}
