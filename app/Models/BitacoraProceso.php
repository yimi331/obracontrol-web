<?php

namespace App\Models;

/**
 * Registro de los procesos automáticos (eventos de MySQL).
 * Solo lectura: la llenan los procedimientos sp_..., nunca la aplicación.
 */
class BitacoraProceso extends ReadOnlyModel
{
    protected $table = 't_bitacora_proceso';
    protected $primaryKey = 'id_bitacora';

    protected function casts(): array
    {
        return [
            'fecha_inicio'    => 'datetime',
            'fecha_fin'       => 'datetime',
            'filas_afectadas' => 'integer',
        ];
    }
}
