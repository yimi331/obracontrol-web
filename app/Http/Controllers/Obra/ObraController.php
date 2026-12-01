<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Obra;
use App\Models\TipoNovedad;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Página de la obra, compartida por todos los que participan en ella
 * (cliente, entidad, líder y trabajadores asignados). Cada uno ve los botones
 * que su cargo le permite, con @can en la vista.
 */
class ObraController extends Controller
{
    public function show(Request $request, Obra $obra): View
    {
        $this->authorize('view', $obra);

        $usuario   = $request->user();
        $esCliente = $obra->esCliente($usuario);

        $obra->load([
            'resumen',
            'insumos',
            'resena',
            'cronogramaBorrador',
            'cronogramaVigente.actividades.trabajadores',
            // El cliente solo ve los avances que ya se le publicaron (proceso nocturno)
            'cronogramaVigente.actividades.avances' => fn ($q) => $esCliente ? $q->where('notificado', true) : $q,
            'cronogramaVigente.actividades.avances.evidencias',
            // El cliente no ve las novedades internas
            'novedades' => fn ($q) => ($esCliente ? $q->where('visible_cliente', true) : $q)
                                        ->with(['tipo', 'autor', 'adjuntos'])->orderByDesc('id_novedad'),
        ]);

        // Tipos de novedad que este usuario puede registrar
        $autor = $obra->esLider($usuario) ? TipoNovedad::AUTOR_LIDER : TipoNovedad::AUTOR_CLIENTE;

        return view('obras.show', [
            'obra'          => $obra,
            'tiposNovedad'  => TipoNovedad::paraAutor($autor)->orderBy('descripcion')->get(),
            'esCliente'     => $esCliente,
        ]);
    }
}
