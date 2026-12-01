<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Vistas\VResumenObra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/resenas — las reseñas que le corresponden a cada rol (igual que la web):
 *   cliente: las que él dejó · entidad, líder y trabajador: las de su empresa · super admin: todas.
 */
class ResenaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $u = $request->user();
        $obras = VResumenObra::query();

        if ($u->tieneRol(Rol::CLIENTE)) {
            $obras->where('id_cliente', $u->cliente->id_cliente);
        } elseif ($u->tieneRol(Rol::ADMIN_ENTIDAD)) {
            $obras->where('id_entidad', $u->entidad->id_entidad);
        } elseif (! $u->tieneRol(Rol::SUPER_ADMIN)) {
            $obras->where('id_entidad', $u->trabajador->id_entidad);
        }

        $resenas = Resena::with('obra.resumen')
            ->whereIn('id_obra', $obras->pluck('id_obra'))
            ->orderByDesc('fecha')->orderByDesc('id_resena')
            ->get();

        return response()->json([
            'promedio' => $resenas->isEmpty() ? null : round($resenas->avg('calificacion_estrellas'), 1),
            'resenas'  => $resenas->map(fn (Resena $r) => [
                'id_obra'                => $r->id_obra,
                'obra'                   => $r->obra->resumen->tipo_obra,
                'empresa'                => $r->obra->resumen->entidad,
                'cliente'                => $r->obra->resumen->cliente,
                'calificacion_estrellas' => $r->calificacion_estrellas,
                'comentario'             => $r->comentario,
                'fecha'                  => Presentador::fechaHora($r->fecha),
            ])->values(),
        ]);
    }
}
