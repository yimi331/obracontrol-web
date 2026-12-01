<?php

namespace App\Policies;

use App\Models\Novedad;
use App\Models\Usuario;

class NovedadPolicy
{
    /** Ver la novedad: quien ve la obra. Las internas no las ve el cliente. */
    public function view(Usuario $usuario, Novedad $novedad): bool
    {
        $obra = $novedad->obra;

        if ($obra->esCliente($usuario)) {
            return $novedad->visible_cliente;
        }

        return $usuario->can('view', $obra);
    }

    /** La entidad aprueba o rechaza (extensiones de plazo y novedades internas). */
    public function decidirComoEntidad(Usuario $usuario, Novedad $novedad): bool
    {
        return $novedad->esperaDecisionEntidad() && $novedad->obra->esAdminEntidad($usuario);
    }

    /** El cliente aprueba o rechaza una extensión de plazo (después de la entidad). */
    public function decidirComoCliente(Usuario $usuario, Novedad $novedad): bool
    {
        return $novedad->esperaDecisionCliente() && $novedad->obra->esCliente($usuario);
    }

    /** Las novedades informativas (las que nadie decide) las cierra la entidad con una observación. */
    public function cerrar(Usuario $usuario, Novedad $novedad): bool
    {
        return $novedad->estaAbierta()
            && $novedad->decision_entidad === null
            && $novedad->obra->esAdminEntidad($usuario);
    }
}
