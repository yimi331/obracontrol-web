<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Controlador base. Todos los controladores heredan de aquí.
 *
 * AuthorizesRequests agrega $this->authorize('accion', $registro), que pregunta
 * a la Policy del modelo si el usuario puede hacerlo. Si no puede, responde 403.
 * Ejemplo: $this->authorize('view', $obra)  → ObraPolicy::view()
 */
abstract class Controller
{
    use AuthorizesRequests;
}
