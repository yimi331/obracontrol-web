<?php

namespace App\Models;

class Rol extends BaseModel
{
    protected $table = 't_rol';
    protected $primaryKey = 'id_rol';

    protected $fillable = ['nombre_rol', 'descripcion'];

    // Nombres de los roles tal como están en t_rol.nombre_rol
    const CLIENTE       = 'CLIENTE';
    const ADMIN_ENTIDAD = 'ADMIN_ENTIDAD';
    const LIDER_OBRA    = 'LIDER_OBRA';
    const TRABAJADOR    = 'TRABAJADOR';
    const SUPER_ADMIN   = 'SUPER_ADMIN';

    // ---------- Relaciones ----------

    public function usuarios()
    {
        return $this->hasMany(Usuario::class, 'id_rol', 'id_rol');
    }

    // ---------- Además del CRUD ----------

    /**
     * Devuelve el id de un rol a partir de su nombre.
     * Uso: Rol::idDe(Rol::CLIENTE)  → 1
     * Si el rol no existe en t_rol, lanza un error (ModelNotFoundException).
     */
    public static function idDe(string $nombreRol): int
    {
        return static::where('nombre_rol', $nombreRol)->firstOrFail()->id_rol;
    }
}
