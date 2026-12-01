<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\SolicitudEntidad;
use App\Models\Usuario;
use App\Models\Vistas\VActividadTrabajador;
use App\Models\Vistas\VActividadVencida;
use App\Models\Vistas\VResumenObra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bandeja de notificaciones (MOD-NOT). Como piden los requerimientos, NO hay
 * tabla de notificaciones ni push: se calculan con el estado actual de los
 * datos cada vez que la app las pide. Lo pendiente sale siempre; lo
 * informativo (avances, decisiones), solo de los últimos DIAS días.
 */
class NotificacionController extends Controller
{
    private const DIAS = 15;

    /** GET /api/v1/notificaciones */
    public function index(Request $request): JsonResponse
    {
        $u = $request->user();
        $lista = $u->cliente ? $this->cliente($u) : ($u->trabajador ? $this->trabajador($u) : []);

        usort($lista, fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']));

        return response()->json(array_values($lista));
    }

    private function cliente(Usuario $u): array
    {
        $idCliente = $u->cliente->id_cliente;
        $desde = now()->subDays(self::DIAS);
        $n = [];

        // Cotizaciones que esperan respuesta
        Cotizacion::where('estado', Cotizacion::PENDIENTE)
            ->whereHas('solicitudEntidad.solicitud', fn ($q) => $q->where('id_cliente', $idCliente))
            ->with('solicitudEntidad.entidad', 'solicitudEntidad.solicitud')->get()
            ->each(function ($c) use (&$n) {
                $n[] = $this->item('COTIZACION', 'Cotización por responder',
                    "{$c->solicitudEntidad->entidad->razon_social} envió la versión {$c->version} para «{$c->solicitudEntidad->solicitud->tipo_obra}»",
                    $c->fecha_envio, idCotizacion: $c->id_cotizacion);
            });

        $obras = VResumenObra::where('id_cliente', $idCliente)->get();
        $idsObras = $obras->pluck('id_obra');

        // Extensiones de plazo que esperan al cliente (la entidad ya aprobó)
        Novedad::whereIn('id_obra', $idsObras)->where('estado', Novedad::ABIERTA)
            ->where('decision_entidad', Novedad::DECISION_APROBADA)
            ->where('decision_cliente', Novedad::DECISION_PENDIENTE)->get()
            ->each(function ($nv) use (&$n, $obras) {
                $obra = $obras->firstWhere('id_obra', $nv->id_obra);
                $n[] = $this->item('EXTENSION', 'Extensión de plazo por decidir',
                    "{$nv->dias_solicitados} día(s) más en «{$obra->tipo_obra}». La entidad ya la aprobó.",
                    $nv->fecha_novedad, idObra: $nv->id_obra);
            });

        foreach ($obras as $o) {
            if ($o->estado === Obra::APROBADA_ENTIDAD) {
                $n[] = $this->item('CIERRE', 'La obra está lista para recibir',
                    "La entidad aprobó el trabajo de «{$o->tipo_obra}». Revise la evidencia y reciba la obra.", now(), idObra: $o->id_obra);
            }
            if ($o->estado === Obra::CERRADA && ! DB::table('t_resena')->where('id_obra', $o->id_obra)->exists()) {
                $n[] = $this->item('CIERRE', 'Califique a la entidad',
                    "La obra «{$o->tipo_obra}» quedó cerrada. Cuéntenos cómo le fue con {$o->entidad}.", now(), idObra: $o->id_obra);
            }
        }

        // Avances publicados por el proceso nocturno (agrupados por obra)
        DB::table('t_avance_obra')->whereIn('id_obra', $idsObras)->where('notificado', true)
            ->where('fecha_notificacion', '>=', $desde)
            ->groupBy('id_obra')->selectRaw('id_obra, COUNT(*) AS total, MAX(fecha_notificacion) AS fecha')->get()
            ->each(function ($a) use (&$n, $obras) {
                $obra = $obras->firstWhere('id_obra', $a->id_obra);
                $n[] = $this->item('AVANCE', 'Nuevos avances en su obra',
                    "{$a->total} avance(s) con evidencia en «{$obra->tipo_obra}» · {$obra->porcentaje_avance} %",
                    $a->fecha, idObra: $a->id_obra);
            });

        // Solicitudes que una entidad no respondió a tiempo
        SolicitudEntidad::where('estado', SolicitudEntidad::EXPIRADA)
            ->where('fecha_limite_respuesta', '>=', $desde)
            ->whereHas('solicitud', fn ($q) => $q->where('id_cliente', $idCliente))
            ->with('entidad', 'solicitud')->get()
            ->each(function ($se) use (&$n) {
                $n[] = $this->item('SOLICITUD', 'Una entidad no respondió',
                    "{$se->entidad->razon_social} no respondió a tiempo «{$se->solicitud->tipo_obra}». Puede enviarla a otra entidad.",
                    $se->fecha_limite_respuesta, idSolicitud: $se->id_solicitud);
            });

        return $n;
    }

    private function trabajador(Usuario $u): array
    {
        $id = $u->trabajador->id_trabajador;
        $n = [];

        // Líder: actividades vencidas de sus obras
        $lideradas = VResumenObra::where('id_lider', $id)->where('estado', Obra::EN_EJECUCION)->get();
        VActividadVencida::whereIn('id_obra', $lideradas->pluck('id_obra'))->get()
            ->each(function ($a) use (&$n, $lideradas) {
                $obra = $lideradas->firstWhere('id_obra', $a->id_obra);
                $n[] = $this->item('ACTIVIDAD', 'Actividad vencida',
                    "«{$a->nombre}» en «{$obra->tipo_obra}» venció hace {$a->dias_vencida} día(s) sin completarse.",
                    $a->fecha_fin, idObra: $a->id_obra);
            });

        // Líder: decisiones recientes sobre sus novedades
        Novedad::where('id_usuario', $u->id_usuario)->whereIn('estado', [Novedad::APROBADA, Novedad::RECHAZADA])
            ->where('fecha_resolucion', '>=', now()->subDays(self::DIAS))->with('tipo')->get()
            ->each(function ($nv) use (&$n) {
                $n[] = $this->item('NOVEDAD', $nv->estado === Novedad::APROBADA ? 'Novedad aprobada' : 'Novedad rechazada',
                    "{$nv->tipo?->descripcion}" . ($nv->dias_solicitados ? " ({$nv->dias_solicitados} día(s))" : ''),
                    $nv->fecha_resolucion, idObra: $nv->id_obra);
            });

        // Todos: actividades que empiezan hoy o mañana
        VActividadTrabajador::where('id_trabajador', $id)->where('estado', '<>', 'COMPLETADA')
            ->whereBetween('fecha_inicio', [today(), today()->addDay()])->get()
            ->each(function ($a) use (&$n) {
                $cuando = $a->fecha_inicio->isToday() ? 'hoy' : 'mañana';
                $n[] = $this->item('ACTIVIDAD', "Empieza {$cuando}: {$a->nombre}",
                    'Usted es ' . ($a->rol_en_actividad === 'RESPONSABLE' ? 'el responsable' : 'apoyo') . ' de esta actividad.',
                    $a->fecha_inicio, idObra: $a->id_obra);
            });

        return $n;
    }

    private function item(string $tipo, string $titulo, string $detalle, $fecha,
                          ?int $idObra = null, ?int $idSolicitud = null, ?int $idCotizacion = null): array
    {
        return [
            'tipo'          => $tipo,
            'titulo'        => $titulo,
            'detalle'       => $detalle,
            'fecha'         => Presentador::fechaHora($fecha),
            'id_obra'       => $idObra,
            'id_solicitud'  => $idSolicitud,
            'id_cotizacion' => $idCotizacion,
        ];
    }
}
