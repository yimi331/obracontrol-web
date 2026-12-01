<?php

namespace App\Policies;

use App\Models\Trabajador;
use App\Models\Usuario;

/**
 * Los trabajadores solo los administra la entidad a la que pertenecen.
 */
class TrabajadorPolicy
{
    public function update(Usuario $usuario, Trabajador $trabajador): bool
    {
        return $usuario->entidad !== null
            && (int) $usuario->entidad->id_entidad === (int) $trabajador->id_entidad;
    }

    public function retirar(Usuario $usuario, Trabajador $trabajador): bool
    {
        return $trabajador->estaActivo() && $this->update($usuario, $trabajador);
    }
}
