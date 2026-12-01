<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Obra;
use App\Models\TipoNovedad;
use App\Models\Vistas\VEntidadVerificada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos y directorio de entidades verificadas.
 */
class CatalogoController extends Controller
{
    /** GET /api/v1/catalogos/tipos-novedad */
    public function tiposNovedad(): JsonResponse
    {
        return response()->json(
            TipoNovedad::orderBy('descripcion')->get()->map(fn ($t) => [
                'codigo'            => $t->codigo,
                'descripcion'       => $t->descripcion,
                'permite_extension' => $t->permite_extension,
                'requiere_adjunto'  => $t->requiere_adjunto,
                'es_interna'        => $t->es_interna,
                'autor_permitido'   => $t->autor_permitido,
            ])
        );
    }

    /** GET /api/v1/entidades?buscar= — mismo listado que la web (v_entidades_verificadas). */
    public function entidades(Request $request): JsonResponse
    {
        $buscar = trim((string) $request->query('buscar'));
        $obras  = $this->obrasRealizadas();

        $entidades = VEntidadVerificada::query()
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('razon_social', 'like', "%{$buscar}%")
                ->orWhere('descripcion', 'like', "%{$buscar}%")))
            ->orderByDesc('calificacion_promedio')
            ->orderBy('razon_social')
            ->get()
            ->map(fn ($e) => $this->datosEntidad($e, $obras));

        return response()->json($entidades);
    }

    /** GET /api/v1/entidades/{id} — con las reseñas de los clientes. */
    public function entidad(int $id): JsonResponse
    {
        $e = VEntidadVerificada::findOrFail($id);

        $resenas = DB::table('t_resena as r')
            ->join('v_resumen_obra as o', 'o.id_obra', '=', 'r.id_obra')
            ->where('o.id_entidad', $id)
            ->orderByDesc('r.fecha')
            ->get(['r.calificacion_estrellas', 'r.comentario', 'r.fecha']);

        return response()->json([...$this->datosEntidad($e, $this->obrasRealizadas()), 'resenas' => $resenas]);
    }

    /** Obras cerradas por entidad: respaldan su experiencia (requerimientos, sección 6). */
    private function obrasRealizadas(): array
    {
        return DB::table('v_resumen_obra')->where('estado', Obra::CERRADA)
            ->groupBy('id_entidad')->pluck(DB::raw('COUNT(*)'), 'id_entidad')->all();
    }

    private function datosEntidad($e, array $obras): array
    {
        return [
            'id_entidad'            => $e->id_entidad,
            'razon_social'          => $e->razon_social,
            'descripcion'           => $e->descripcion,
            'telefono_contacto'     => $e->telefono_contacto,
            'calificacion_promedio' => $e->calificacion_promedio === null ? null : (float) $e->calificacion_promedio,
            'trabajadores_activos'  => (int) $e->trabajadores_activos,
            'obras_realizadas'      => (int) ($obras[$e->id_entidad] ?? 0),
        ];
    }
}
