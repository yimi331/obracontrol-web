<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_actividades_trabajador: actividades del cronograma vigente asignadas
 * a cada trabajador. Para el panel "Mis actividades".
 * No tiene llave única. Uso: VActividadTrabajador::where('id_trabajador', 8)->get()
 */
class VActividadTrabajador extends ReadOnlyModel
{
    protected $table = 'v_actividades_trabajador';
    protected $primaryKey = null;
    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin'    => 'date',
        ];
    }
}
