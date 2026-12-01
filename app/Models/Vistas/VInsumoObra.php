<?php

namespace App\Models\Vistas;

use App\Models\ReadOnlyModel;

/**
 * Vista v_insumos_obra: materiales de la cotización aceptada, SIN precios.
 * No tiene llave única (una obra tiene varias filas), por eso no se usa find().
 * Uso: VInsumoObra::where('id_obra', 5)->get()  o  $obra->insumos
 */
class VInsumoObra extends ReadOnlyModel
{
    protected $table = 'v_insumos_obra';
    protected $primaryKey = null;
    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
        ];
    }
}
