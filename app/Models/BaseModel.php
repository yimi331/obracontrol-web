<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo estándar del proyecto.
 *
 * Eloquent (la clase Model de Laravel) ya trae el CRUD completo:
 * all(), find(), create(), update(), delete(), where()...
 * Esta clase solo adapta Laravel a cómo están hechas las tablas de obracontrol.
 * Todos los modelos de tablas heredan de aquí.
 */
abstract class BaseModel extends Model
{
    // Las tablas no tienen created_at / updated_at
    public $timestamps = false;
}
