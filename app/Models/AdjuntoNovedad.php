<?php

namespace App\Models;

use App\Models\Concerns\ManejaArchivos;

/**
 * Archivo adjunto a una novedad (foto del daño, del clima, del accidente...).
 * Crear con: AdjuntoNovedad::crearDesdeArchivo($archivo, ['id_novedad' => ...])
 */
class AdjuntoNovedad extends BaseModel
{
    use ManejaArchivos;

    protected $table = 't_adjunto_novedad';
    protected $primaryKey = 'id_adjunto';

    protected string $columnaTipo     = 'tipo_archivo';
    protected string $carpetaArchivos = 'adjuntos/novedades';

    protected $fillable = ['id_novedad', 'tipo_archivo', 'url_archivo', 'tamano_mb'];

    protected function casts(): array
    {
        return [
            'tamano_mb'   => 'decimal:2',
            'fecha_carga' => 'datetime',
        ];
    }

    public function novedad()
    {
        return $this->belongsTo(Novedad::class, 'id_novedad', 'id_novedad');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoEvidencia::class, 'tipo_archivo', 'codigo');
    }
}
