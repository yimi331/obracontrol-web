<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_bitacora_procesos: la última ejecución de cada proceso automático.
 * Para que el super admin revise si los eventos nocturnos están corriendo.
 */
class VBitacoraProceso extends ReadOnlyModel
{
    protected $table = 'v_bitacora_procesos';
    protected $primaryKey = 'proceso';
    public $incrementing = false;
    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'fecha_inicio'    => 'datetime',
            'fecha_fin'       => 'datetime',
            'filas_afectadas' => 'integer',
        ];
    }
}
