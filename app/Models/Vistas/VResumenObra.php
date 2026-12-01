<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_resumen_obra: una fila por obra con cliente, entidad, líder,
 * monto y novedades abiertas. Para los tableros y listados de obras.
 */
class VResumenObra extends ReadOnlyModel
{
    protected $table = 'v_resumen_obra';
    protected $primaryKey = 'id_obra';

    protected function casts(): array
    {
        return [
            'porcentaje_avance'  => 'decimal:2',
            'fecha_inicio'       => 'date',
            'fecha_fin_estimada' => 'date',
            'monto_total'        => 'decimal:2',
            'novedades_abiertas' => 'integer',
        ];
    }
}
