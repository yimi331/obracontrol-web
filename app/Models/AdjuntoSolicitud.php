<?php

namespace App\Models;

use App\Models\Concerns\ManejaArchivos;

/**
 * Archivo adjunto a una solicitud (planos, fotos del sitio...).
 * Crear con: AdjuntoSolicitud::crearDesdeArchivo($archivo, ['id_solicitud' => ...])
 */
class AdjuntoSolicitud extends BaseModel
{
    use ManejaArchivos;

    protected $table = 't_adjunto_solicitud';
    protected $primaryKey = 'id_adjunto';

    protected string $columnaTipo     = 'tipo_archivo';
    protected string $carpetaArchivos = 'adjuntos/solicitudes';

    protected $fillable = ['id_solicitud', 'tipo_archivo', 'url_archivo', 'tamano_mb'];

    protected function casts(): array
    {
        return [
            'tamano_mb'   => 'decimal:2',
            'fecha_carga' => 'datetime',
        ];
    }

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'id_solicitud', 'id_solicitud');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoEvidencia::class, 'tipo_archivo', 'codigo');
    }
}
