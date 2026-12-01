<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\AvanceObra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * El líder registra un avance de una actividad con sus evidencias (fotos, videos, documentos).
 * El cliente lo ve después del proceso nocturno que publica los avances.
 */
class AvanceController extends Controller
{
    public function store(Request $request, Actividad $actividad): RedirectResponse
    {
        $this->authorize('registrarAvance', $actividad->cronograma->obra);

        $datos = $request->validate([
            'titulo'      => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'archivos'    => ['required', 'array', 'min:1', 'max:10'],
            'archivos.*'  => ['file', 'mimes:jpg,jpeg,png,webp,heic,mp4,mov,pdf', 'max:102400'],
        ], [
            'archivos.required' => 'Agrega al menos una foto, video o documento como evidencia.',
        ]);

        $avance = AvanceObra::registrarConEvidencias($actividad, $datos, $request->file('archivos'));

        return back()->with('ok', "Avance {$avance->numero_avance} registrado en «{$actividad->nombre}».");
    }
}
