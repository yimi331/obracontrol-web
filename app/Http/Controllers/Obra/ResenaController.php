<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Obra;
use App\Models\Resena;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * El cliente califica la obra cerrada. La base de datos recalcula el promedio de la entidad.
 */
class ResenaController extends Controller
{
    public function store(Request $request, Obra $obra): RedirectResponse
    {
        $this->authorize('calificar', $obra);

        $datos = $request->validate([
            'calificacion_estrellas' => ['required', 'integer', 'between:1,5'],
            'comentario'             => ['nullable', 'string', 'max:300'],
        ]);

        Resena::create([...$datos, 'id_obra' => $obra->id_obra]);

        return back()->with('ok', '¡Gracias por calificar la obra!');
    }
}
