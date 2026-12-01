<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use App\Models\Vistas\VEstadoSolicitud;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\DB;

/**
 * Solicitud de obra que hace un cliente.
 * No tiene columna estado: el estado se calcula en la vista v_estado_solicitud.
 */
class Solicitud extends BaseModel
{
    use RefrescaAlCrear;   // fecha_creacion la pone MySQL

    protected $table = 't_solicitud';
    protected $primaryKey = 'id_solicitud';

    protected $fillable = [
        'id_cliente', 'tipo_obra', 'descripcion', 'presupuesto_estimado', 'direccion_obra',
    ];

    protected function casts(): array
    {
        return [
            'presupuesto_estimado' => 'decimal:2',
            'fecha_creacion'       => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function adjuntos()
    {
        return $this->hasMany(AdjuntoSolicitud::class, 'id_solicitud', 'id_solicitud');
    }

    // Cada envío de esta solicitud a una entidad (filas de t_solicitud_entidad)
    public function envios()
    {
        return $this->hasMany(SolicitudEntidad::class, 'id_solicitud', 'id_solicitud');
    }

    // Las entidades a las que se envió
    public function entidades()
    {
        return $this->belongsToMany(
            Entidad::class, 't_solicitud_entidad',
            'id_solicitud', 'id_entidad',
            'id_solicitud', 'id_entidad'
        )->withPivot('id_solicitud_entidad', 'estado', 'fecha_envio', 'fecha_limite_respuesta');
    }

    // Fila de la vista v_estado_solicitud para esta solicitud
    public function vistaEstado()
    {
        return $this->hasOne(VEstadoSolicitud::class, 'id_solicitud', 'id_solicitud');
    }

    // ---------- Atributo calculado ----------

    /**
     * $solicitud->estado_actual  → 'BORRADOR' | 'ABIERTA' | 'ACEPTADA' | 'CERRADA'
     * Se lee de la vista. Para listas, cargue antes la relación:
     * Solicitud::with('vistaEstado')->get()  (así no hace una consulta por fila).
     */
    protected function estadoActual(): Attribute
    {
        return Attribute::get(fn () => $this->vistaEstado?->estado);
    }

    // ---------- Además del CRUD ----------

    /**
     * Envía la solicitud a una o varias entidades.
     *
     * @param array $idsEntidades  ej. [3, 7, 12]
     *
     * Crea una fila en t_solicitud_entidad por cada entidad, en una transacción.
     * La base de datos valida que cada entidad esté VERIFICADA, calcula la fecha
     * límite de respuesta y no deja enviar dos veces a la misma entidad.
     */
    public function enviarA(array $idsEntidades): void
    {
        DB::transaction(function () use ($idsEntidades) {
            foreach ($idsEntidades as $idEntidad) {
                $this->envios()->create(['id_entidad' => $idEntidad]);
            }
        });
    }
}
