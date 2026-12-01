<?php

namespace App\Models;

use App\Models\Concerns\ManejaArchivos;

/**
 * Foto, video o documento de un avance.
 * Crear con: Evidencia::crearDesdeArchivo($archivo, ['id_avance' => ...])
 */
class Evidencia extends BaseModel
{
    use ManejaArchivos;

    protected $table = 't_evidencia';
    protected $primaryKey = 'id_evidencia';

    protected string $columnaTipo     = 'tipo_evidencia';
    protected string $carpetaArchivos = 'evidencias';

    protected $fillable = ['id_avance', 'tipo_evidencia', 'url_archivo', 'tamano_mb'];

    protected function casts(): array
    {
        return [
            'tamano_mb'   => 'decimal:2',
            'fecha_carga' => 'datetime',
        ];
    }

    public function avance()
    {
        return $this->belongsTo(AvanceObra::class, 'id_avance', 'id_avance');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoEvidencia::class, 'tipo_evidencia', 'codigo');
    }
}
