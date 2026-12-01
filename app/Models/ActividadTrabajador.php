<?php

namespace App\Models;

/**
 * Asignación de un trabajador a una actividad. Solo CRUD.
 */
class ActividadTrabajador extends BaseModel
{
    protected $table = 't_actividad_trabajador';
    protected $primaryKey = 'id_actividad_trabajador';

    const RESPONSABLE = 'RESPONSABLE';
    const APOYO       = 'APOYO';

    // flag_responsable es una columna generada: nunca se asigna
    protected $fillable = ['id_actividad', 'id_trabajador', 'rol_en_actividad'];

    protected function casts(): array
    {
        return [
            'fecha_asignacion' => 'datetime',
        ];
    }

    public function actividad()
    {
        return $this->belongsTo(Actividad::class, 'id_actividad', 'id_actividad');
    }

    public function trabajador()
    {
        return $this->belongsTo(Trabajador::class, 'id_trabajador', 'id_trabajador');
    }
}
