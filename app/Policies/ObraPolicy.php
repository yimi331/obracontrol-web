<?php

namespace App\Policies;

use App\Models\Obra;
use App\Models\Usuario;

/**
 * Quién puede hacer qué en una obra. El cargo depende de la obra, no de la cuenta:
 * el mismo trabajador puede ser líder en una obra y apoyo en otra.
 *
 * Uso en controladores: $this->authorize('finalizar', $obra)
 * Uso en vistas:        @can('finalizar', $obra) ... @endcan
 *
 * Las Policies deciden QUIÉN. Las reglas del negocio (orden de los estados,
 * fechas, etc.) las sigue validando la base de datos.
 */
class ObraPolicy
{
    /** Ver la obra: el cliente dueño, la entidad, el líder y los trabajadores asignados. */
    public function view(Usuario $usuario, Obra $obra): bool
    {
        return $obra->esCliente($usuario)
            || $obra->esAdminEntidad($usuario)
            || $obra->esLider($usuario)
            || $obra->esTrabajadorAsignado($usuario);
    }

    /** Crear o editar cronogramas y actividades: la entidad (al iniciar) y el líder (al replanear). */
    public function gestionarCronograma(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estaEnEjecucion()
            && ($obra->esAdminEntidad($usuario) || $obra->esLider($usuario));
    }

    /** Registrar avances con evidencias y completar actividades: solo el líder. */
    public function registrarAvance(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estaEnEjecucion() && $obra->esLider($usuario);
    }

    /** Registrar novedades: el líder (en ejecución o recién finalizada) y el cliente (hasta que se cierre). */
    public function registrarNovedad(Usuario $usuario, Obra $obra): bool
    {
        if ($obra->esLider($usuario)) {
            return in_array($obra->estado, [Obra::EN_EJECUCION, Obra::FINALIZADA_LIDER], true);
        }

        return $obra->esCliente($usuario) && $obra->estado !== Obra::CERRADA;
    }

    /** El líder da por terminada la obra. */
    public function finalizar(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estado === Obra::EN_EJECUCION && $obra->esLider($usuario);
    }

    /** La entidad revisa y aprueba lo que hizo el líder. */
    public function aprobarComoEntidad(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estado === Obra::FINALIZADA_LIDER && $obra->esAdminEntidad($usuario);
    }

    /** El cliente recibe la obra a satisfacción. */
    public function aprobarComoCliente(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estado === Obra::APROBADA_ENTIDAD && $obra->esCliente($usuario);
    }

    /** La entidad cierra formalmente la obra (después de que el cliente la aprobó). */
    public function cerrar(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estado === Obra::APROBADA_CLIENTE && $obra->esAdminEntidad($usuario);
    }

    /** El cliente califica la obra cerrada, una sola vez. */
    public function calificar(Usuario $usuario, Obra $obra): bool
    {
        return $obra->estado === Obra::CERRADA
            && $obra->esCliente($usuario)
            && $obra->resena === null;
    }
}
