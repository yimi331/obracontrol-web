<?php

namespace App\Http\Controllers\Api;

use App\Models\AdjuntoNovedad;
use App\Models\Cotizacion;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Support\Facades\Storage;

/**
 * Arma el JSON que recibe la app móvil.
 *
 * Los nombres de los campos son los mismos de las tablas (id_obra,
 * porcentaje_avance...), así se relacionan fácil con el diccionario de
 * datos. Se centraliza aquí para que todos los controladores de la API
 * respondan con la misma forma.
 */
class Presentador
{
    /** URL pública de un archivo guardado en el disco de la web. */
    public static function url(?string $ruta): ?string
    {
        if ($ruta === null || $ruta === '') {
            return null;
        }
        if (str_starts_with($ruta, 'http://') || str_starts_with($ruta, 'https://')) {
            return $ruta;
        }

        // La app necesita la dirección completa; url() usa la misma por la que entró
        return url(Storage::disk(config('filesystems.archivos', 'public'))->url($ruta));
    }

    /** Evidencia o adjunto (cualquier modelo con url_archivo). */
    public static function archivo($modelo, string $columnaTipo): array
    {
        return [
            'id'     => $modelo->getKey(),
            'tipo'   => $modelo->{$columnaTipo},
            'url'    => self::url($modelo->url_archivo),
            'nombre' => basename((string) $modelo->url_archivo),
        ];
    }

    public static function usuario(Usuario $u): array
    {
        $u->loadMissing(['rol', 'cliente', 'trabajador.entidad', 'entidad']);
        $c = $u->cliente;
        $t = $u->trabajador;

        return [
            'id_usuario'            => $u->id_usuario,
            'correo'                => $u->correo,
            'rol'                   => $u->rol?->nombre_rol,
            'nombre'                => $c?->nombre_razon_social ?? $t?->nombre ?? $u->entidad?->razon_social ?? $u->correo,
            'debe_cambiar_password' => (bool) $u->debe_cambiar_password,
            // Igual que el middleware CuentaCompleta de la web
            'politica_vigente'      => (bool) $u->acepta_tratamiento_datos,
            'version_politica'      => config('obracontrol.version_politica'),
            'cliente'               => $c ? [
                'id_cliente'          => $c->id_cliente,
                'tipo_persona'        => $c->tipo_persona,
                'nombre_razon_social' => $c->nombre_razon_social,
                'documento'           => $c->documento,
                'telefono'            => $c->telefono,
            ] : null,
            'trabajador'            => $t ? self::trabajador($t) : null,
            // Cuenta corporativa: estado de la verificación (y el motivo si la rechazaron)
            'entidad'               => $u->entidad ? [
                'id_entidad'     => $u->entidad->id_entidad,
                'razon_social'   => $u->entidad->razon_social,
                'estado'         => $u->entidad->estado_verificacion,
                'motivo_rechazo' => $u->entidad->motivo_rechazo,
            ] : null,
        ];
    }

    public static function trabajador(Trabajador $t): array
    {
        return [
            'id_trabajador' => $t->id_trabajador,
            'nombre'        => $t->nombre,
            'foto_url'      => self::url($t->foto_url),
            'es_lider'      => (bool) $t->es_lider,
            'entidad'       => $t->relationLoaded('entidad') && $t->entidad
                ? ['id_entidad' => $t->entidad->id_entidad, 'razon_social' => $t->entidad->razon_social]
                : null,
        ];
    }

    public static function cotizacion(Cotizacion $c): array
    {
        return [
            'id_cotizacion'  => $c->id_cotizacion,
            'version'        => $c->version,
            'monto_total'    => (float) $c->monto_total,
            'plazo_estimado' => $c->plazo_estimado,
            'tipo_plazo'     => $c->tipo_plazo,
            'estado'         => $c->estado,
            'motivo_rechazo' => $c->motivo_rechazo,
            'fecha_envio'    => self::fechaHora($c->fecha_envio),
        ];
    }

    /**
     * Fila de v_resumen_obra. El valor de la obra solo lo ve el cliente
     * (al personal se le muestran los insumos sin precios, como en la web).
     */
    public static function resumenObra($r, Usuario $u): array
    {
        $esCliente = $u->cliente && (int) $u->cliente->id_cliente === (int) $r->id_cliente;

        return [
            'id_obra'            => $r->id_obra,
            'estado'             => $r->estado,
            'porcentaje_avance'  => (float) $r->porcentaje_avance,
            'fecha_inicio'       => self::fecha($r->fecha_inicio),
            'fecha_fin_estimada' => self::fecha($r->fecha_fin_estimada),
            'tipo_obra'          => $r->tipo_obra,
            'direccion_obra'     => $r->direccion_obra,
            'cliente'            => $r->cliente,
            'entidad'            => $r->entidad,
            'id_lider'           => $r->id_lider,
            'lider'              => $r->lider,
            'novedades_abiertas' => (int) $r->novedades_abiertas,
            'soy_lider'          => $u->trabajador && (int) $u->trabajador->id_trabajador === (int) $r->id_lider,
            'monto_total'        => $esCliente ? (float) $r->monto_total : null,
        ];
    }

    public static function novedad(Novedad $n, Obra $obra, Usuario $u): array
    {
        $autor = $n->autor;
        $deCliente = $autor && $obra->esCliente($autor);

        return [
            'id_novedad'            => $n->id_novedad,
            'tipo_novedad'          => $n->tipo_novedad,
            'tipo_descripcion'      => $n->tipo?->descripcion ?? $n->tipo_novedad,
            'descripcion'           => $n->descripcion,
            'fecha_novedad'         => self::fecha($n->fecha_novedad),
            'dias_solicitados'      => $n->dias_solicitados,
            'estado'                => $n->estado,
            'decision_entidad'      => $n->decision_entidad,
            'observacion_entidad'   => $n->observacion_entidad,
            'decision_cliente'      => $n->decision_cliente,
            'observacion_cliente'   => $n->observacion_cliente,
            'observacion_cierre'    => $n->observacion_cierre,
            'autor'                 => [
                'nombre' => $autor?->cliente?->nombre_razon_social ?? $autor?->trabajador?->nombre ?? $autor?->correo,
                'rol'    => $deCliente ? 'CLIENTE' : 'LIDER',
            ],
            'adjuntos'              => $n->adjuntos->map(fn (AdjuntoNovedad $a) => self::archivo($a, 'tipo_archivo'))->values(),
            'puede_decidir_cliente' => $u->can('decidirComoCliente', $n),
            'puede_cerrar'          => $u->can('cerrar', $n),
        ];
    }

    /** Fecha y hora como texto AAAA-MM-DD HH:MM:SS (hora de la base). */
    public static function fechaHora($valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        return $valor instanceof \DateTimeInterface ? $valor->format('Y-m-d H:i:s') : (string) $valor;
    }

    /** Fecha como texto AAAA-MM-DD (acepta Carbon o texto). */
    public static function fecha($valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        return $valor instanceof \DateTimeInterface ? $valor->format('Y-m-d') : substr((string) $valor, 0, 10);
    }
}
