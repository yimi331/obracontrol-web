<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;

/**
 * Renglón de una cotización. Solo CRUD: los triggers validan que la
 * cotización esté PENDIENTE, que el material esté activo y el detalle de
 * «Otro», y recalculan el monto_total de la cotización.
 */
class ItemCotizacion extends BaseModel
{
    use RefrescaAlCrear;   // para leer subtotal, que lo calcula MySQL

    protected $table = 't_item_cotizacion';
    protected $primaryKey = 'id_item';

    // subtotal es una columna generada (cantidad * valor_unitario): nunca se asigna
    protected $fillable = ['id_cotizacion', 'id_material', 'detalle', 'cantidad', 'valor_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad'       => 'decimal:2',
            'valor_unitario' => 'decimal:2',
            'subtotal'       => 'decimal:2',
        ];
    }

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'id_cotizacion', 'id_cotizacion');
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'id_material', 'id_material');
    }
}
