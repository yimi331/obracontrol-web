<?php

namespace App\Models;

class TipoEvidencia extends BaseModel
{
    protected $table = 't_tipo_evidencia';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';

    // Códigos tal como están en la tabla
    const FOTO      = 'FOTO';
    const VIDEO     = 'VIDEO';
    const DOCUMENTO = 'DOCUMENTO';

    protected $fillable = ['codigo', 'descripcion', 'tamano_max_mb'];

    protected function casts(): array
    {
        return [
            'tamano_max_mb' => 'decimal:2',
        ];
    }
}
