<?php

namespace App\Http\Requests\Auth;

/**
 * Registro de cliente con Google: los mismos datos y reglas que el registro
 * normal, menos el correo (lo da Google) y la contraseña (no hace falta;
 * si algún día la quiere, la crea con "¿Olvidaste tu contraseña?").
 */
class RegistroGoogleRequest extends RegistroClienteRequest
{
    public function rules(): array
    {
        return array_diff_key(parent::rules(), array_flip(['correo', 'password']));
    }
}
