<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use Illuminate\Support\Facades\DB;

class Cotizacion extends BaseModel
{
    use RefrescaAlCrear;   // version, estado, monto_total y fecha_envio los pone el trigger

    protected $table = 't_cotizacion';
    protected $primaryKey = 'id_cotizacion';

    const PENDIENTE   = 'PENDIENTE';
    const ACEPTADA    = 'ACEPTADA';
    const RECHAZADA   = 'RECHAZADA';
    const SIN_ACUERDO = 'SIN_ACUERDO';
    const CANCELADA   = 'CANCELADA';

    const PLAZO_HABILES    = 'HABILES';
    const PLAZO_CALENDARIO = 'CALENDARIO';

    // version, monto_total, estado y fecha_envio los calcula la base de datos.
    // flag_pendiente es una columna generada: nunca se asigna.
    protected $fillable = ['id_solicitud_entidad', 'plazo_estimado', 'tipo_plazo'];

    protected function casts(): array
    {
        return [
            'version'        => 'integer',
            'monto_total'    => 'decimal:2',
            'plazo_estimado' => 'integer',
            'fecha_envio'    => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function solicitudEntidad()
    {
        return $this->belongsTo(SolicitudEntidad::class, 'id_solicitud_entidad', 'id_solicitud_entidad');
    }

    public function items()
    {
        return $this->hasMany(ItemCotizacion::class, 'id_cotizacion', 'id_cotizacion');
    }

    // La obra que se creó a partir de esta cotización (si fue aceptada)
    public function obra()
    {
        return $this->hasOne(Obra::class, 'id_cotizacion', 'id_cotizacion');
    }

    // ---------- Además del CRUD ----------

    /**
     * El cliente acepta la cotización.
     *
     * Se hace con el procedimiento sp_aceptar_cotizacion porque además cancela
     * lo que seguía abierto con las demás entidades. Un UPDATE directo del estado
     * a ACEPTADA lo bloquea el trigger.
     *
     * IMPORTANTE: no llamar dentro de DB::transaction(). El procedimiento tiene su
     * propia transacción (START TRANSACTION), y en MySQL eso confirma (COMMIT) lo
     * que estuviera abierto afuera.
     */
    public function aceptar(): void
    {
        DB::statement('CALL sp_aceptar_cotizacion(?)', [$this->id_cotizacion]);
        $this->refresh();
    }

    /**
     * El cliente rechaza la cotización y pide ajustes. La base de datos exige el motivo.
     * Si era la última versión permitida, el trigger la deja en SIN_ACUERDO en vez de
     * RECHAZADA; por eso se hace refresh() para leer cómo quedó.
     */
    public function rechazar(string $motivo): void
    {
        $this->estado         = self::RECHAZADA;
        $this->motivo_rechazo = $motivo;
        $this->save();
        $this->refresh();
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    /**
     * ¿Ya no se puede enviar otra versión después de esta?
     * Sirve para avisarle al cliente: "si rechaza esta, termina la negociación".
     */
    public function esUltimaVersionPosible(): bool
    {
        return $this->version >= (int) Parametro::valor('MAX_VERSIONES_COTIZACION');
    }
}
