<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Vistas\VEntidadVerificada;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Directorio de entidades verificadas que ve el cliente.
 * Usa la vista v_entidades_verificadas (no expone datos del administrador).
 */
class EntidadController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        $entidades = VEntidadVerificada::query()
            ->when($buscar !== '', fn ($q) => $q->where('razon_social', 'like', "%{$buscar}%"))
            ->orderByDesc('calificacion_promedio')
            ->orderBy('razon_social')
            ->get();

        return view('cliente.entidades.index', compact('entidades', 'buscar'));
    }

    public function show(int $id): View
    {
        return view('cliente.entidades.show', [
            'entidad' => VEntidadVerificada::findOrFail($id),
        ]);
    }
}
