<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_actividades_vencidas: actividades del cronograma vigente que pasaron
 * su fecha de fin sin completarse.
 */
class VActividadVencida extends ReadOnlyModel
{
    protected $table = 'v_actividades_vencidas';
    protected $primaryKey = 'id_actividad';

    protected function casts(): array
    {
        return [
            'fecha_fin'    => 'date',
            'dias_vencida' => 'integer',
        ];
    }
}
