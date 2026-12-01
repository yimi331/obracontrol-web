<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\Entidad;
use App\Models\Novedad;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Solicitud;
use App\Models\Usuario;
use App\Models\Vistas\VActividadTrabajador;
use App\Models\Vistas\VResumenObra;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Secciones de consulta del menú lateral (obras, cotizaciones, novedades, reseñas,
 * reportes y ayuda). Las mismas pantallas sirven para varios roles: lo que cambia
 * es el filtro, que SIEMPRE limita los datos a lo que pertenece al usuario.
 */
class SeccionController extends Controller
{
    // ---------------------------------------------------------------- Obras

    public function obras(Request $request): View
    {
        $u = $request->user();
        $obras = $this->obrasDe($u)->orderByDesc('id_obra')->get();
        $esTrabajador = $this->esTrabajador($u);

        return $this->lista(
            $esTrabajador ? 'Mis obras' : ($u->tieneRol(Rol::SUPER_ADMIN) ? 'Obras' : 'Mis obras'),
            'Avance y estado de cada obra. Entra a una para ver su cronograma, novedades y equipo.',
            ['Obra', $u->tieneRol(Rol::CLIENTE) ? 'Empresa' : 'Cliente', 'Líder', 'Avance', 'Entrega estimada', 'Estado'],
            $obras->map(fn ($o) => [
                ['texto' => $o->tipo_obra, 'url' => route('obras.show', $o->id_obra), 'detalle' => $o->direccion_obra],
                $u->tieneRol(Rol::CLIENTE) ? $o->entidad : $o->cliente,
                $o->lider,
                number_format((float) $o->porcentaje_avance, 0) . ' %',
                $this->fecha($o->fecha_fin_estimada),
                ['estado' => ['obra', $o->estado]],
            ]),
            ['obra', 'Todavía no hay obras'],
        );
    }

    // ---------------------------------------------------------------- Cotizaciones

    public function cotizaciones(Request $request): View
    {
        $u = $request->user();
        $esCliente = $u->tieneRol(Rol::CLIENTE);

        $cotizaciones = Cotizacion::with(['solicitudEntidad.solicitud.cliente', 'solicitudEntidad.entidad'])
            ->whereHas('solicitudEntidad', fn ($q) => $esCliente
                ? $q->whereHas('solicitud', fn ($s) => $s->where('id_cliente', $u->cliente->id_cliente))
                : $q->where('id_entidad', $u->entidad->id_entidad))
            ->orderByDesc('id_cotizacion')->get();

        return $this->lista(
            $esCliente ? 'Cotizaciones recibidas' : 'Cotizaciones enviadas',
            $esCliente ? 'Todas las cotizaciones que te han enviado las empresas.' : 'Todo lo que tu empresa ha cotizado y en qué quedó.',
            ['Obra', $esCliente ? 'Empresa' : 'Cliente', 'Versión', 'Valor', 'Enviada', 'Estado'],
            $cotizaciones->map(function (Cotizacion $c) use ($esCliente) {
                $envio = $c->solicitudEntidad;

                return [
                    [
                        'texto' => $envio->solicitud->tipo_obra,
                        'url'   => $esCliente
                            ? route('cliente.cotizaciones.show', $c)
                            : route('entidad.solicitudes.show', $envio),
                    ],
                    $esCliente ? $envio->entidad->razon_social : $envio->solicitud->cliente->nombre_razon_social,
                    'v' . $c->version,
                    $this->pesos($c->monto_total),
                    $this->fecha($c->fecha_envio),
                    ['estado' => ['cotizacion', $c->estado]],
                ];
            }),
            ['cotizacion', 'Todavía no hay cotizaciones'],
        );
    }

    // ---------------------------------------------------------------- Novedades

    public function novedades(Request $request): View
    {
        $u = $request->user();

        $novedades = Novedad::with(['tipo', 'obra.resumen'])
            ->whereIn('id_obra', $this->obrasDe($u)->pluck('id_obra'))
            // El cliente no ve las novedades internas (igual que en la página de la obra)
            ->when($u->tieneRol(Rol::CLIENTE), fn ($q) => $q->visiblesCliente())
            ->orderByDesc('id_novedad')->get();

        return $this->lista(
            'Novedades',
            'Lo que ha pasado en las obras: clima, materiales, cambios y extensiones de plazo.',
            ['Obra', 'Tipo', 'Descripción', 'Fecha', 'Estado'],
            $novedades->map(fn (Novedad $n) => [
                ['texto' => $n->obra->resumen->tipo_obra, 'url' => route('obras.show', $n->id_obra)],
                $n->tipo?->nombre ?? Str::headline(strtolower($n->tipo_novedad)),
                Str::limit($n->descripcion, 90),
                $this->fecha($n->fecha_novedad),
                ['estado' => ['novedad', $n->estado]],
            ]),
            ['alerta', 'No hay novedades registradas'],
        );
    }

    // ---------------------------------------------------------------- Reseñas

    public function resenas(Request $request): View
    {
        $u = $request->user();
        // El trabajador y el líder ven las reseñas de toda su empresa, no solo de sus obras
        $obras = $u->trabajador
            ? VResumenObra::where('id_entidad', $u->trabajador->id_entidad)
            : $this->obrasDe($u);

        $resenas = Resena::with('obra.resumen')
            ->whereIn('id_obra', $obras->pluck('id_obra'))
            ->orderByDesc('id_resena')->get();

        $titulo = match (true) {
            $u->tieneRol(Rol::CLIENTE)     => 'Mis reseñas',
            $u->tieneRol(Rol::SUPER_ADMIN) => 'Reseñas',
            default                        => 'Reseñas de mi empresa',
        };

        return $this->lista(
            $titulo,
            'Calificaciones que dejan los clientes al recibir una obra.',
            ['Obra', 'Empresa', 'Cliente', 'Calificación', 'Comentario', 'Fecha'],
            $resenas->map(fn (Resena $r) => [
                ['texto' => $r->obra->resumen->tipo_obra, 'url' => route('obras.show', $r->id_obra)],
                $r->obra->resumen->entidad,
                $r->obra->resumen->cliente,
                str_repeat('★', $r->calificacion_estrellas) . str_repeat('☆', 5 - $r->calificacion_estrellas),
                $r->comentario ?: '—',
                $this->fecha($r->fecha),
            ]),
            ['estrella', 'Todavía no hay reseñas', 'Aparecen cuando un cliente recibe la obra y califica a la empresa.'],
        );
    }

    // ---------------------------------------------------------------- Solicitudes (super admin)

    public function solicitudes(): View
    {
        $solicitudes = Solicitud::with(['cliente', 'vistaEstado'])->withCount('envios')
            ->orderByDesc('id_solicitud')->get();

        return $this->lista(
            'Solicitudes',
            'Todas las solicitudes de obra que han creado los clientes.',
            ['Solicitud', 'Cliente', 'Presupuesto', 'Enviada a', 'Creada', 'Estado'],
            $solicitudes->map(fn (Solicitud $s) => [
                ['texto' => $s->tipo_obra, 'detalle' => $s->direccion_obra],
                $s->cliente->nombre_razon_social,
                $s->presupuesto_estimado ? $this->pesos($s->presupuesto_estimado) : '—',
                $s->envios_count . ' empresa(s)',
                $this->fecha($s->fecha_creacion),
                ['estado' => ['solicitud', $s->vistaEstado?->estado]],
            ]),
            ['solicitud', 'No hay solicitudes'],
        );
    }

    // ---------------------------------------------------------------- Reportes (entidad y super admin)

    public function reportes(Request $request): View
    {
        $u = $request->user();
        $obras = $this->obrasDe($u)->get();
        $esAdmin = $u->tieneRol(Rol::SUPER_ADMIN);

        $indicadores = [
            ['Obras en total', $obras->count(), 'obra'],
            ['En ejecución', $obras->where('estado', 'EN_EJECUCION')->count(), 'reloj'],
            ['Avance promedio', number_format((float) $obras->avg('porcentaje_avance'), 0) . ' %', 'cronograma'],
            ['Valor contratado', $this->pesos($obras->sum('monto_total')), 'cotizacion'],
        ];

        if ($esAdmin) {
            $estados = Entidad::selectRaw('estado_verificacion as estado, count(*) as total')
                ->groupBy('estado_verificacion')->pluck('total', 'estado');
            $filas = collect(['VERIFICADA', 'PENDIENTE', 'RECHAZADA', 'BORRADOR'])
                ->map(fn ($e) => [['estado' => ['entidad', $e]], (string) ($estados[$e] ?? 0)]);
            [$tabla, $columnas] = ['Empresas por estado', ['Estado', 'Empresas']];
        } else {
            $porEstado = Cotizacion::whereHas('solicitudEntidad', fn ($q) => $q->where('id_entidad', $u->entidad->id_entidad))
                ->selectRaw('estado, count(*) as total, sum(monto_total) as valor')->groupBy('estado')->get();
            $filas = $porEstado->map(fn ($r) => [['estado' => ['cotizacion', $r->estado]], (string) $r->total, $this->pesos($r->valor)]);
            [$tabla, $columnas] = ['Cotizaciones por estado', ['Estado', 'Cantidad', 'Valor']];
        }

        return view('secciones.lista', [
            'titulo'      => 'Reportes',
            'subtitulo'   => $esAdmin ? 'Resumen de todo el sistema.' : 'Cómo va tu empresa.',
            'indicadores' => $indicadores,
            'tituloTabla' => $tabla,
            'columnas'    => $columnas,
            'filas'       => $filas,
            'vacio'       => ['carpeta', 'Aún no hay datos'],
        ]);
    }

    // ---------------------------------------------------------------- Perfil del trabajador y ayuda

    public function perfilTrabajador(Request $request): View
    {
        return view('secciones.perfil-trabajador', [
            'usuario'    => $request->user(),
            'trabajador' => $request->user()->trabajador->load('entidad'),
        ]);
    }

    public function ayuda(Request $request): View
    {
        $u = $request->user();
        $preguntas = match (true) {
            $u->tieneRol(Rol::CLIENTE) => [
                ['¿Cómo pido una cotización?', 'Entra a Mis solicitudes, crea una solicitud, adjunta fotos y envíala a las empresas verificadas que quieras.'],
                ['¿Cómo acepto una cotización?', 'En Cotizaciones abre la que te interese, revisa cada ítem y toca Aceptar. Si quieres cambios, recházala explicando el motivo.'],
                ['¿Cómo sigo mi obra?', 'En Mis obras entra a la obra: verás el avance, las fotos y las novedades.'],
                ['¿Cuándo puedo calificar?', 'Cuando la empresa aprueba la obra y tú confirmas que la recibiste.'],
            ],
            $u->tieneRol(Rol::ADMIN_ENTIDAD) => [
                ['¿Por qué mi empresa debe ser verificada?', 'El administrador revisa el NIT y el certificado para proteger a los clientes. Sin verificación no se reciben solicitudes.'],
                ['¿Cómo agrego trabajadores?', 'En Trabajadores, crea la cuenta. El sistema muestra la contraseña una sola vez: anótala y entrégasela.'],
                ['¿Cómo respondo una solicitud?', 'En Solicitudes, apruébala y arma la cotización ítem por ítem.'],
                ['¿Qué hago cuando aceptan la cotización?', 'Crea la obra, elige el líder y publica el cronograma.'],
            ],
            $u->tieneRol(Rol::SUPER_ADMIN) => [
                ['¿Qué reviso antes de verificar una empresa?', 'Que el NIT y la razón social coincidan con el certificado, que esté vigente (máximo 30 días), con matrícula activa y objeto de construcción o remodelación.'],
                ['¿Qué pasa al suspender un usuario?', 'No puede iniciar sesión hasta que lo actives de nuevo.'],
                ['¿Para qué son los procesos nocturnos?', 'Actualizan avances, publican fotos al cliente y vencen solicitudes. Se pueden ejecutar a mano.'],
            ],
            default => [
                ['¿Cómo registro un avance?', 'Entra a la obra, abre tu actividad y toca registrar avance. Adjunta fotos como evidencia.'],
                ['¿Qué es una novedad?', 'Algo que afecta la obra: lluvia, falta de material, un accidente o un cambio. Regístrala para que quede constancia.'],
                ['¿Quién marca la obra como terminada?', 'El líder de la obra, cuando las actividades están completas.'],
                ['Antes de empezar a trabajar', 'Revisa casco, botas, guantes, gafas y arnés. En la app tienes la lista de seguridad del día.'],
            ],
        };

        return view('secciones.ayuda', compact('preguntas'));
    }

    // ---------------------------------------------------------------- Apoyo

    private function esTrabajador(Usuario $u): bool
    {
        return $u->tieneRol(Rol::TRABAJADOR) || $u->tieneRol(Rol::LIDER_OBRA);
    }

    /** Obras que el usuario puede ver, según su rol. */
    private function obrasDe(Usuario $u): Builder
    {
        $consulta = VResumenObra::query();

        if ($u->tieneRol(Rol::SUPER_ADMIN)) {
            return $consulta;
        }
        if ($u->tieneRol(Rol::CLIENTE)) {
            return $consulta->where('id_cliente', $u->cliente->id_cliente);
        }
        if ($u->tieneRol(Rol::ADMIN_ENTIDAD)) {
            return $consulta->where('id_entidad', $u->entidad->id_entidad);
        }

        // Trabajador o líder: las obras que lidera y las que tienen actividades suyas
        $id = $u->trabajador->id_trabajador;

        return $consulta->where(fn ($q) => $q->where('id_lider', $id)
            ->orWhereIn('id_obra', VActividadTrabajador::where('id_trabajador', $id)->pluck('id_obra')));
    }

    private function lista(string $titulo, string $subtitulo, array $columnas, $filas, array $vacio): View
    {
        return view('secciones.lista', compact('titulo', 'subtitulo', 'columnas', 'filas', 'vacio'));
    }

    private function fecha($valor): string
    {
        return $valor ? Carbon::parse($valor)->translatedFormat('j M Y') : '—';
    }

    private function pesos($valor): string
    {
        return '$ ' . number_format((float) $valor, 0, ',', '.');
    }
}
