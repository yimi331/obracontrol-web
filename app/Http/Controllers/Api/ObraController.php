<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\AvanceObra;
use App\Models\Cliente;
use App\Models\Entidad;
use App\Models\Evidencia;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\Resena;
use App\Models\Vistas\VActividadTrabajador;
use App\Models\Vistas\VResumenObra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Obras para la app: cliente, líder y trabajadores. Usa ObraPolicy y
 * NovedadPolicy (las mismas de la web) y los métodos de los modelos
 * (AvanceObra::registrarConEvidencias, Novedad::registrar, Obra::finalizar...).
 * Las reglas del negocio las valida la base de datos.
 */
class ObraController extends Controller
{
    /** GET /api/v1/obras — las obras del usuario según su rol. */
    public function index(Request $request): JsonResponse
    {
        $u = $request->user();
        $consulta = VResumenObra::query();

        if ($u->cliente) {
            $consulta->where('id_cliente', $u->cliente->id_cliente);
        } elseif ($u->trabajador) {
            $id = $u->trabajador->id_trabajador;
            $asignadas = VActividadTrabajador::where('id_trabajador', $id)->distinct()->pluck('id_obra');
            $consulta->where(fn ($q) => $q->where('id_lider', $id)->orWhereIn('id_obra', $asignadas));
        } else {
            abort(403, 'Esta cuenta se usa en la página web.');
        }

        return response()->json(
            $consulta->orderByDesc('id_obra')->get()->map(fn ($r) => Presentador::resumenObra($r, $u))
        );
    }

    /** GET /api/v1/obras/{obra} — todo lo que la app muestra de la obra. */
    public function show(Request $request, Obra $obra): JsonResponse
    {
        $this->authorize('view', $obra);
        $u = $request->user();
        $esCliente = $obra->esCliente($u);

        // Mismas reglas que la página de la obra en la web
        $obra->load([
            'resumen', 'insumos', 'resena', 'lider',
            'cronogramaVigente.actividades' => fn ($q) => $q->orderBy('fecha_inicio')->orderBy('id_actividad'),
            'cronogramaVigente.actividades.trabajadores',
            // El cliente solo ve los avances ya publicados por el proceso nocturno
            'cronogramaVigente.actividades.avances' => fn ($q) => ($esCliente ? $q->where('notificado', true) : $q)->orderBy('numero_avance'),
            'cronogramaVigente.actividades.avances.evidencias',
            // El cliente no ve las novedades internas
            'novedades' => fn ($q) => ($esCliente ? $q->where('visible_cliente', true) : $q)
                ->with(['tipo', 'autor.cliente', 'autor.trabajador', 'adjuntos'])->orderByDesc('id_novedad'),
        ]);

        $cronograma = $obra->cronogramaVigente;

        return response()->json([
            'obra'         => Presentador::resumenObra($obra->resumen, $u),
            'permisos'     => [
                'es_cliente'        => $esCliente,
                'es_lider'          => $obra->esLider($u),
                'finalizar'         => $u->can('finalizar', $obra),
                'aprobar_cliente'   => $u->can('aprobarComoCliente', $obra),
                'calificar'         => $u->can('calificar', $obra),
                'registrar_avance'  => $u->can('registrarAvance', $obra),
                'registrar_novedad' => $u->can('registrarNovedad', $obra),
            ],
            'cronograma'   => $cronograma ? [
                'id_cronograma'     => $cronograma->id_cronograma,
                'version'           => $cronograma->version,
                'fecha_publicacion' => Presentador::fechaHora($cronograma->fecha_publicacion),
                'actividades'       => $cronograma->actividades->map(fn (Actividad $a) => $this->actividad($a))->values(),
            ] : null,
            'novedades'    => $obra->novedades->map(fn (Novedad $n) => Presentador::novedad($n, $obra, $u))->values(),
            'insumos'      => $obra->insumos->map(fn ($i) => [
                'material'      => $i->material,
                'tipo'          => $i->tipo,
                'unidad_medida' => $i->unidad_medida,
                'detalle'       => $i->detalle,
                'cantidad'      => (float) $i->cantidad,
            ])->values(),
            'trabajadores' => $this->equipo($obra),
            'contacto'     => $this->contacto($obra, $u, $esCliente),
            'resena'       => $obra->resena ? [
                'calificacion_estrellas' => $obra->resena->calificacion_estrellas,
                'comentario'             => $obra->resena->comentario,
                'fecha'                  => Presentador::fechaHora($obra->resena->fecha),
            ] : null,
        ]);
    }

    /** POST /api/v1/obras/{obra}/finalizar — el líder da por terminada la obra. */
    public function finalizar(Obra $obra): JsonResponse
    {
        $this->authorize('finalizar', $obra);
        $obra->finalizar();

        return response()->json(['message' => 'Marcaste la obra como terminada. La entidad la revisará.']);
    }

    /** POST /api/v1/obras/{obra}/aprobar-cliente — el cliente recibe la obra. */
    public function aprobarCliente(Obra $obra): JsonResponse
    {
        $this->authorize('aprobarComoCliente', $obra);
        $obra->aprobarPorCliente();

        return response()->json(['message' => 'Recibiste la obra. La entidad hará el cierre formal.']);
    }

    /** POST /api/v1/obras/{obra}/resena — el cliente califica la obra cerrada. */
    public function resena(Request $request, Obra $obra): JsonResponse
    {
        $this->authorize('calificar', $obra);
        $datos = $request->validate([
            'calificacion_estrellas' => ['required', 'integer', 'between:1,5'],
            'comentario'             => ['nullable', 'string', 'max:300'],
        ]);
        Resena::create([...$datos, 'id_obra' => $obra->id_obra]);

        return response()->json(['message' => '¡Gracias por calificar la obra!'], 201);
    }

    /** POST /api/v1/actividades/{actividad}/avances — el líder registra un avance con evidencias. */
    public function registrarAvance(Request $request, Actividad $actividad): JsonResponse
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

        return response()->json([
            'message' => "Avance {$avance->numero_avance} registrado en «{$actividad->nombre}».",
            'avance'  => $this->avance($avance),
        ], 201);
    }

    /** POST /api/v1/actividades/{actividad}/completar */
    public function completarActividad(Actividad $actividad): JsonResponse
    {
        $this->authorize('registrarAvance', $actividad->cronograma->obra);
        $actividad->completar();

        return response()->json(['message' => "Actividad «{$actividad->nombre}» completada."]);
    }

    /** POST /api/v1/obras/{obra}/novedades (multipart) — líder o cliente. */
    public function registrarNovedad(Request $request, Obra $obra): JsonResponse
    {
        $this->authorize('registrarNovedad', $obra);
        $datos = $request->validate([
            'tipo_novedad'     => ['required', 'string', Rule::exists('t_tipo_novedad', 'codigo')],
            'descripcion'      => ['required', 'string', 'max:500'],
            'dias_solicitados' => ['nullable', 'integer', 'gt:0', 'max:365'],
            'archivos'         => ['nullable', 'array', 'max:10'],
            'archivos.*'       => ['file', 'mimes:jpg,jpeg,png,webp,heic,mp4,mov,pdf', 'max:102400'],
        ]);

        $novedad = Novedad::registrar($obra, $request->user(), $datos, $request->file('archivos', []));
        $novedad->load(['tipo', 'autor.cliente', 'autor.trabajador', 'adjuntos']);

        return response()->json(Presentador::novedad($novedad, $obra, $request->user()), 201);
    }

    /** POST /api/v1/novedades/{novedad}/decision-cliente {decision, observacion} */
    public function decidirNovedadCliente(Request $request, Novedad $novedad): JsonResponse
    {
        $this->authorize('decidirComoCliente', $novedad);
        $datos = $request->validate([
            'decision'    => ['required', Rule::in([Novedad::DECISION_APROBADA, Novedad::DECISION_RECHAZADA])],
            'observacion' => ['required', 'string', 'max:300'],
        ]);
        $novedad->decidirCliente($datos['decision'], $datos['observacion']);
        $novedad->refresh();

        return response()->json([
            'message' => $novedad->estado === Novedad::APROBADA && $novedad->esExtensionDePlazo()
                ? "Aprobaste la extensión: la obra tiene {$novedad->dias_solicitados} días más."
                : 'Decisión registrada.',
            'estado'  => $novedad->estado,
        ]);
    }

    /** POST /api/v1/novedades/{novedad}/cerrar {observacion} — según NovedadPolicy. */
    public function cerrarNovedad(Request $request, Novedad $novedad): JsonResponse
    {
        $this->authorize('cerrar', $novedad);
        $datos = $request->validate(['observacion' => ['required', 'string', 'max:300']]);
        $novedad->cerrar($datos['observacion']);

        return response()->json(['message' => 'Novedad cerrada.']);
    }

    /** GET /api/v1/trabajador/actividades — agenda del trabajador (cronogramas vigentes). */
    public function misActividades(Request $request): JsonResponse
    {
        $trabajador = $request->user()->trabajador;
        abort_if($trabajador === null, 403, 'Solo los trabajadores tienen agenda.');

        $obras = VResumenObra::whereIn('id_obra',
            VActividadTrabajador::where('id_trabajador', $trabajador->id_trabajador)->pluck('id_obra'))
            ->get()->keyBy('id_obra');

        return response()->json(
            VActividadTrabajador::where('id_trabajador', $trabajador->id_trabajador)
                ->orderBy('fecha_inicio')->get()
                ->map(fn ($a) => [
                    'id_actividad'     => $a->id_actividad,
                    'id_obra'          => $a->id_obra,
                    'nombre'           => $a->nombre,
                    'fecha_inicio'     => Presentador::fecha($a->fecha_inicio),
                    'fecha_fin'        => Presentador::fecha($a->fecha_fin),
                    'estado'           => $a->estado,
                    'rol_en_actividad' => $a->rol_en_actividad,
                    'tipo_obra'        => $obras[$a->id_obra]->tipo_obra ?? '',
                    'direccion_obra'   => $obras[$a->id_obra]->direccion_obra ?? '',
                ])
        );
    }

    // ------------------------------------------------------------------

    private function actividad(Actividad $a): array
    {
        return [
            'id_actividad' => $a->id_actividad,
            'nombre'       => $a->nombre,
            'descripcion'  => $a->descripcion,
            'fecha_inicio' => Presentador::fecha($a->fecha_inicio),
            'fecha_fin'    => Presentador::fecha($a->fecha_fin),
            'estado'       => $a->estado,
            'trabajadores' => $a->trabajadores->map(fn ($t) => [
                'id_trabajador'    => $t->id_trabajador,
                'nombre'           => $t->nombre,
                'foto_url'         => Presentador::url($t->foto_url),
                'rol_en_actividad' => $t->pivot->rol_en_actividad,
            ])->values(),
            'avances'      => $a->avances->map(fn (AvanceObra $av) => $this->avance($av))->values(),
        ];
    }

    private function avance(AvanceObra $av): array
    {
        return [
            'id_avance'     => $av->id_avance,
            'numero_avance' => $av->numero_avance,
            'titulo'        => $av->titulo,
            'descripcion'   => $av->descripcion,
            'fecha_avance'  => Presentador::fecha($av->fecha_avance),
            'notificado'    => (bool) $av->notificado,
            'evidencias'    => $av->evidencias->map(fn (Evidencia $e) => Presentador::archivo($e, 'tipo_evidencia'))->values(),
        ];
    }

    /** Líder + trabajadores asignados en el cronograma vigente, con su foto (el cliente puede verla). */
    /**
     * A quién puede llamar o escribir por WhatsApp desde la app (función solo de la app):
     * el cliente y los trabajadores, a la empresa; el líder de obra, al cliente.
     */
    private function contacto(Obra $obra, $u, bool $esCliente): ?array
    {
        $r = $obra->resumen;
        if (! $esCliente && $obra->esLider($u)) {
            $cliente = Cliente::find($r->id_cliente);

            return $cliente?->telefono ? ['quien' => 'Cliente', 'nombre' => $cliente->nombre_razon_social, 'telefono' => $cliente->telefono] : null;
        }
        $entidad = Entidad::find($r->id_entidad);

        return $entidad?->telefono_contacto
            ? ['quien' => 'Empresa', 'nombre' => $entidad->razon_social, 'telefono' => $entidad->telefono_contacto]
            : null;
    }

    private function equipo(Obra $obra): array
    {
        $equipo = collect([$obra->lider]);
        foreach ($obra->cronogramaVigente?->actividades ?? [] as $a) {
            $equipo = $equipo->merge($a->trabajadores);
        }

        return $equipo->filter()->unique('id_trabajador')->values()
            ->map(fn ($t) => ['id_trabajador' => $t->id_trabajador, 'nombre' => $t->nombre, 'foto_url' => Presentador::url($t->foto_url)])
            ->all();
    }
}
