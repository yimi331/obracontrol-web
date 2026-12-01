<?php

namespace App\Http\Requests\Auth;

/**
 * Registro de cliente con Google: los mismos datos y reglas que el registro
 * normal, menos el correo (lo da Google). La contraseña sí se pide, para que
 * también pueda entrar con correo y contraseña (por ejemplo en la app).
 */
class RegistroGoogleRequest extends RegistroClienteRequest
{
    public function rules(): array
    {
        return array_diff_key(parent::rules(), array_flip(['correo']));
    }
}
