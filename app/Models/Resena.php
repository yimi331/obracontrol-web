<?php

namespace App\Models;

/**
 * Calificación del cliente a una obra cerrada. Solo CRUD.
 * El trigger valida que la obra esté CERRADA y recalcula el promedio de la entidad.
 */
class Resena extends BaseModel
{
    protected $table = 't_resena';
    protected $primaryKey = 'id_resena';

    protected $fillable = ['id_obra', 'calificacion_estrellas', 'comentario'];

    protected function casts(): array
    {
        return [
            'calificacion_estrellas' => 'integer',
            'fecha'                  => 'datetime',
        ];
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'id_obra', 'id_obra');
    }
}
