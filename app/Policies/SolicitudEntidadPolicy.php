<?php

namespace App\Policies;

use App\Models\SolicitudEntidad;
use App\Models\Usuario;

/**
 * Una solicitud enviada a una entidad: la ven la entidad que la recibió y el cliente dueño.
 */
class SolicitudEntidadPolicy
{
    public function view(Usuario $usuario, SolicitudEntidad $envio): bool
    {
        return $this->esEntidad($usuario, $envio) || $this->esCliente($usuario, $envio);
    }

    /** La entidad acepta revisarla o la rechaza (solo mientras está PENDIENTE). */
    public function responder(Usuario $usuario, SolicitudEntidad $envio): bool
    {
        return $envio->estaPendiente() && $this->esEntidad($usuario, $envio);
    }

    /** La entidad envía una cotización (la solicitud debe estar APROBADA). */
    public function cotizar(Usuario $usuario, SolicitudEntidad $envio): bool
    {
        if ($envio->estado !== SolicitudEntidad::APROBADA || ! $this->esEntidad($usuario, $envio)) {
            return false;
        }

        // Misma regla que el trigger de t_cotizacion: solo hay nueva versión si no hay ninguna
        // o si la última fue RECHAZADA, y sin pasar el máximo de versiones.
        $ultima = $envio->cotizaciones()->orderByDesc('version')->first();

        return $ultima === null
            || ($ultima->estado === 'RECHAZADA'
                && $ultima->version < (int) \App\Models\Parametro::valor('MAX_VERSIONES_COTIZACION'));
    }

    public function esEntidad(Usuario $usuario, SolicitudEntidad $envio): bool
    {
        return $usuario->entidad !== null
            && (int) $usuario->entidad->id_entidad === (int) $envio->id_entidad;
    }

    public function esCliente(Usuario $usuario, SolicitudEntidad $envio): bool
    {
        return $usuario->cliente !== null
            && (int) $usuario->cliente->id_cliente === (int) $envio->solicitud->id_cliente;
    }
}
