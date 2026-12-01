<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use Illuminate\Support\Facades\DB;

/**
 * Una solicitud enviada a una entidad (relación N:M entre solicitud y entidad).
 * Aquí la entidad acepta o rechaza revisar la solicitud, y sobre ella se cotiza.
 */
class SolicitudEntidad extends BaseModel
{
    use RefrescaAlCrear;   // estado, fecha_envio y fecha_limite_respuesta los pone el trigger

    protected $table = 't_solicitud_entidad';
    protected $primaryKey = 'id_solicitud_entidad';

    const PENDIENTE = 'PENDIENTE';
    const APROBADA  = 'APROBADA';
    const RECHAZADA = 'RECHAZADA';
    const EXPIRADA  = 'EXPIRADA';
    const CANCELADA = 'CANCELADA';

    protected $fillable = ['id_solicitud', 'id_entidad'];

    protected function casts(): array
    {
        return [
            'fecha_envio'            => 'datetime',
            'fecha_limite_respuesta' => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'id_solicitud', 'id_solicitud');
    }

    public function entidad()
    {
        return $this->belongsTo(Entidad::class, 'id_entidad', 'id_entidad');
    }

    public function cotizaciones()
    {
        return $this->hasMany(Cotizacion::class, 'id_solicitud_entidad', 'id_solicitud_entidad')
                    ->orderBy('version');
    }

    // La cotización con la versión más alta
    public function ultimaCotizacion()
    {
        return $this->hasOne(Cotizacion::class, 'id_solicitud_entidad', 'id_solicitud_entidad')
                    ->latestOfMany('version');
    }

    // ---------- Scopes ----------

    // Uso: $entidad->solicitudesRecibidas()->pendientes()->get()
    public function scopePendientes($query)
    {
        return $query->where('estado', self::PENDIENTE);
    }

    // ---------- Además del CRUD ----------

    /**
     * La entidad acepta revisar la solicitud (PENDIENTE → APROBADA).
     * El trigger valida la transición y renueva el plazo de respuesta;
     * refresh() trae la nueva fecha límite.
     */
    public function aprobar(): void
    {
        $this->estado = self::APROBADA;
        $this->save();
        $this->refresh();
    }

    /**
     * La entidad no acepta la solicitud (PENDIENTE → RECHAZADA). La base de datos exige el motivo.
     */
    public function rechazar(string $motivo): void
    {
        $this->estado         = self::RECHAZADA;
        $this->motivo_rechazo = $motivo;
        $this->save();
    }

    /**
     * La entidad envía una cotización (nueva o una versión corregida) con sus ítems.
     *
     * @param array $datos  ['plazo_estimado' => 30, 'tipo_plazo' => 'HABILES']
     * @param array $items  lista de ['id_material', 'detalle', 'cantidad', 'valor_unitario']
     * @return Cotizacion la cotización con su versión y monto_total ya calculados
     *
     * La base de datos valida: que esta solicitud esté APROBADA, que la versión
     * anterior esté RECHAZADA, el máximo de versiones, que los materiales estén
     * activos y el detalle de «Otro». También calcula la versión y suma el total.
     */
    public function crearCotizacion(array $datos, array $items): Cotizacion
    {
        return DB::transaction(function () use ($datos, $items) {
            $cotizacion = Cotizacion::create([
                'id_solicitud_entidad' => $this->id_solicitud_entidad,
                'plazo_estimado'       => $datos['plazo_estimado'],
                'tipo_plazo'           => $datos['tipo_plazo'],
            ]);

            foreach ($items as $item) {
                $cotizacion->items()->create($item);
            }

            // el trigger ya sumó los ítems en monto_total: se vuelve a leer
            return $cotizacion->refresh()->load('items');
        });
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }
}
