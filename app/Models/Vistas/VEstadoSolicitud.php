<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_estado_solicitud: el estado calculado de cada solicitud.
 * estado: BORRADOR | ABIERTA | ACEPTADA | CERRADA
 */
class VEstadoSolicitud extends ReadOnlyModel
{
    protected $table = 'v_estado_solicitud';
    protected $primaryKey = 'id_solicitud';

    const BORRADOR = 'BORRADOR';
    const ABIERTA  = 'ABIERTA';
    const ACEPTADA = 'ACEPTADA';
    const CERRADA  = 'CERRADA';

    protected function casts(): array
    {
        return [
            'fecha_creacion' => 'datetime',
        ];
    }
}
