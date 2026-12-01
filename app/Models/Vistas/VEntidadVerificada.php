<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_entidades_verificadas: lo que un cliente puede ver de las entidades
 * (sin datos del administrador). Para el listado "Buscar entidades".
 */
class VEntidadVerificada extends ReadOnlyModel
{
    protected $table = 'v_entidades_verificadas';
    protected $primaryKey = 'id_entidad';

    protected function casts(): array
    {
        return [
            'calificacion_promedio' => 'decimal:1',
            'trabajadores_activos'  => 'integer',
        ];
    }
}
