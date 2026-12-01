<?php

namespace App\Policies;

use App\Models\Cotizacion;
use App\Models\Usuario;

class CotizacionPolicy
{
    public function __construct(private SolicitudEntidadPolicy $envios) {}

    /** Ver: la entidad que la hizo y el cliente dueño de la solicitud. */
    public function view(Usuario $usuario, Cotizacion $cotizacion): bool
    {
        return $this->envios->view($usuario, $cotizacion->solicitudEntidad);
    }

    /** Aceptar o rechazar: el cliente dueño, mientras está PENDIENTE. */
    public function responder(Usuario $usuario, Cotizacion $cotizacion): bool
    {
        return $cotizacion->estaPendiente()
            && $this->envios->esCliente($usuario, $cotizacion->solicitudEntidad);
    }

    /** Crear la obra: la entidad, con la cotización ACEPTADA y sin obra todavía. */
    public function crearObra(Usuario $usuario, Cotizacion $cotizacion): bool
    {
        return $cotizacion->estado === Cotizacion::ACEPTADA
            && $cotizacion->obra === null
            && $this->envios->esEntidad($usuario, $cotizacion->solicitudEntidad);
    }
}
