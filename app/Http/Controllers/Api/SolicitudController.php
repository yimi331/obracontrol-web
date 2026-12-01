<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\SolicitudRequest;
use App\Models\AdjuntoSolicitud;
use App\Models\Cotizacion;
use App\Models\Solicitud;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Solicitudes del cliente y sus cotizaciones. Mismas reglas que
 * Cliente\SolicitudController y Cliente\CotizacionController de la web
 * (SolicitudPolicy, CotizacionPolicy y los triggers).
 */
class SolicitudController extends Controller
{
    /** GET /api/v1/solicitudes */
    public function index(Request $request): JsonResponse
    {
        $solicitudes = $request->user()->cliente->solicitudes()
            ->with('vistaEstado')->withCount('envios')
            ->orderByDesc('fecha_creacion')->get()
            ->map(fn (Solicitud $s) => $this->solicitud($s) + ['envios_count' => $s->envios_count]);

        return response()->json($solicitudes);
    }

    /** POST /api/v1/solicitudes (multipart: campos + archivos[]) */
    public function store(SolicitudRequest $request): JsonResponse
    {
        $solicitud = DB::transaction(function () use ($request) {
            $solicitud = $request->user()->cliente->solicitudes()->create($request->safe()->except('archivos'));
            foreach ($request->file('archivos', []) as $archivo) {
                AdjuntoSolicitud::crearDesdeArchivo($archivo, ['id_solicitud' => $solicitud->id_solicitud]);
            }

            return $solicitud;
        });

        return response()->json($this->detalle($request, $solicitud->fresh()), 201);
    }

    /** GET /api/v1/solicitudes/{solicitud} */
    public function show(Request $request, Solicitud $solicitud): JsonResponse
    {
        $this->authorize('view', $solicitud);

        return response()->json($this->detalle($request, $solicitud));
    }

    /** POST /api/v1/solicitudes/{solicitud}/adjuntos */
    public function adjuntar(Request $request, Solicitud $solicitud): JsonResponse
    {
        $this->authorize('adjuntar', $solicitud);
        $request->validate([
            'archivos'   => ['required', 'array', 'max:10'],
            'archivos.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,mp4,mov', 'max:102400'],
        ]);
        foreach ($request->file('archivos') as $archivo) {
            AdjuntoSolicitud::crearDesdeArchivo($archivo, ['id_solicitud' => $solicitud->id_solicitud]);
        }

        return response()->json($this->detalle($request, $solicitud));
    }

    /** POST /api/v1/solicitudes/{solicitud}/enviar  {entidades: [1, 2]} */
    public function enviar(Request $request, Solicitud $solicitud): JsonResponse
    {
        $this->authorize('enviar', $solicitud);
        $datos = $request->validate([
            'entidades'   => ['required', 'array', 'min:1'],
            'entidades.*' => ['integer'],
        ], ['entidades.required' => 'Elige al menos una entidad.']);

        $solicitud->enviarA($datos['entidades']);

        return response()->json($this->detalle($request, $solicitud->fresh()));
    }

    /** GET /api/v1/cotizaciones/{cotizacion} */
    public function cotizacion(Request $request, Cotizacion $cotizacion): JsonResponse
    {
        $this->authorize('view', $cotizacion);
        $cotizacion->load(['items.material', 'solicitudEntidad.entidad', 'solicitudEntidad.solicitud']);
        $se = $cotizacion->solicitudEntidad;

        return response()->json(Presentador::cotizacion($cotizacion) + [
            'items' => $cotizacion->items->map(fn ($i) => [
                'id_item'        => $i->id_item,
                'material'       => $i->material?->nombre,
                'tipo'           => $i->material?->tipo,
                'unidad_medida'  => $i->material?->unidad_medida,
                'detalle'        => $i->detalle,
                'cantidad'       => (float) $i->cantidad,
                'valor_unitario' => (float) $i->valor_unitario,
                'subtotal'       => (float) $i->subtotal,
            ]),
            'entidad'           => ['id_entidad' => $se->entidad->id_entidad, 'razon_social' => $se->entidad->razon_social],
            'solicitud'         => ['id_solicitud' => $se->solicitud->id_solicitud, 'tipo_obra' => $se->solicitud->tipo_obra],
            'puede_responder'   => $request->user()->can('responder', $cotizacion),
            'es_ultima_version' => $cotizacion->esUltimaVersionPosible(),
        ]);
    }

    /** POST /api/v1/cotizaciones/{cotizacion}/aceptar */
    public function aceptar(Cotizacion $cotizacion): JsonResponse
    {
        $this->authorize('responder', $cotizacion);
        $cotizacion->aceptar();

        return response()->json(['message' => 'Cotización aceptada. La entidad programará el inicio de la obra.']);
    }

    /** POST /api/v1/cotizaciones/{cotizacion}/rechazar {motivo} */
    public function rechazar(Request $request, Cotizacion $cotizacion): JsonResponse
    {
        $this->authorize('responder', $cotizacion);
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:300']]);
        $cotizacion->rechazar($datos['motivo']);
        $cotizacion->refresh();

        return response()->json([
            'message' => $cotizacion->estado === Cotizacion::SIN_ACUERDO
                ? 'Cotización rechazada. Era la última versión permitida: la negociación con esta entidad terminó.'
                : 'Cotización rechazada. La entidad puede enviarte una versión ajustada.',
            'estado'  => $cotizacion->estado,
        ]);
    }

    private function solicitud(Solicitud $s): array
    {
        return [
            'id_solicitud'         => $s->id_solicitud,
            'tipo_obra'            => $s->tipo_obra,
            'descripcion'          => $s->descripcion,
            'presupuesto_estimado' => (float) $s->presupuesto_estimado,
            'direccion_obra'       => $s->direccion_obra,
            'fecha_creacion'       => Presentador::fechaHora($s->fecha_creacion),
            'estado'               => $s->estado_actual,
        ];
    }

    private function detalle(Request $request, Solicitud $s): array
    {
        $s->load(['adjuntos', 'vistaEstado', 'envios.entidad', 'envios.cotizaciones']);
        $u = $request->user();

        return $this->solicitud($s) + [
            'envios_count' => $s->envios->count(),
            'adjuntos'     => $s->adjuntos->map(fn ($a) => Presentador::archivo($a, 'tipo_archivo')),
            'envios'       => $s->envios->sortByDesc('fecha_envio')->values()->map(fn ($e) => [
                'id_solicitud_entidad'   => $e->id_solicitud_entidad,
                'estado'                 => $e->estado,
                'fecha_envio'            => Presentador::fechaHora($e->fecha_envio),
                'fecha_limite_respuesta' => Presentador::fechaHora($e->fecha_limite_respuesta),
                'motivo_rechazo'         => $e->motivo_rechazo,
                'entidad'                => [
                    'id_entidad'            => $e->entidad->id_entidad,
                    'razon_social'          => $e->entidad->razon_social,
                    'calificacion_promedio' => $e->entidad->calificacion_promedio,
                ],
                'cotizaciones'           => $e->cotizaciones->sortBy('version')->values()
                    ->map(fn ($c) => Presentador::cotizacion($c)),
            ]),
            'permisos'     => ['enviar' => $u->can('enviar', $s), 'adjuntar' => $u->can('adjuntar', $s)],
        ];
    }
}
