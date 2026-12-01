<?php

namespace App\Policies;

use App\Models\Solicitud;
use App\Models\Usuario;
use App\Models\Vistas\VEstadoSolicitud;

class SolicitudPolicy
{
    /** Ver: el cliente dueño y las entidades a las que se envió. */
    public function view(Usuario $usuario, Solicitud $solicitud): bool
    {
        if ($this->esDueno($usuario, $solicitud)) {
            return true;
        }

        return $usuario->entidad !== null
            && $solicitud->envios()->where('id_entidad', $usuario->entidad->id_entidad)->exists();
    }

    /** Editar o borrar: solo el dueño y solo mientras no se haya enviado (BORRADOR). */
    public function update(Usuario $usuario, Solicitud $solicitud): bool
    {
        return $this->esDueno($usuario, $solicitud)
            && $solicitud->estado_actual === VEstadoSolicitud::BORRADOR;
    }

    public function delete(Usuario $usuario, Solicitud $solicitud): bool
    {
        return $this->update($usuario, $solicitud);
    }

    /** Enviar a entidades o agregar adjuntos: el dueño, mientras no esté aceptada ni cerrada. */
    public function enviar(Usuario $usuario, Solicitud $solicitud): bool
    {
        return $this->esDueno($usuario, $solicitud)
            && in_array($solicitud->estado_actual, [VEstadoSolicitud::BORRADOR, VEstadoSolicitud::ABIERTA], true);
    }

    public function adjuntar(Usuario $usuario, Solicitud $solicitud): bool
    {
        return $this->enviar($usuario, $solicitud);
    }

    private function esDueno(Usuario $usuario, Solicitud $solicitud): bool
    {
        return $usuario->cliente !== null
            && (int) $usuario->cliente->id_cliente === (int) $solicitud->id_cliente;
    }
}
