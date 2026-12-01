<?php

namespace App\Models;

class Material extends BaseModel
{
    protected $table = 't_material';
    protected $primaryKey = 'id_material';

    const ACTIVO   = 'ACTIVO';
    const INACTIVO = 'INACTIVO';

    // Valores de la columna tipo
    const TIPO_MATERIAL     = 'MATERIAL';
    const TIPO_MANO_DE_OBRA = 'MANO_DE_OBRA';
    const TIPO_OTRO         = 'OTRO';

    protected $fillable = ['nombre', 'tipo', 'unidad_medida', 'estado'];

    /**
     * Solo materiales activos (los únicos que se pueden poner en una cotización).
     * Uso: Material::activos()->get()
     */
    public function scopeActivos($query)
    {
        return $query->where('estado', self::ACTIVO);
    }
}
