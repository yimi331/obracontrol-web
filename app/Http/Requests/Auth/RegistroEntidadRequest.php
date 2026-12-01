<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida el formulario de registro de una entidad (cuenta corporativa).
 */
class RegistroEntidadRequest extends FormRequest
{
    // Errores aparte ("entidad") para no mezclarlos con los del formulario de cliente
    protected $errorBag = 'entidad';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Limpia los datos antes de validar: "900.123.456-7" queda "900123456-7"
     * y "+57 601 234 5678" queda "+576012345678".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'correo'            => strtolower(trim((string) $this->correo)),
            'razon_social'      => trim((string) $this->razon_social),
            'descripcion'       => trim((string) $this->descripcion),
            'nit'               => preg_replace('/[\s.]/', '', (string) $this->nit),
            'telefono_contacto' => preg_replace('/[\s\-().]/', '', (string) $this->telefono_contacto),
        ]);
    }

    public function rules(): array
    {
        return [
            'razon_social'      => ['required', 'string', 'max:120'],
            'nit'               => ['required', 'regex:/^[0-9]{8,10}-[0-9]$/', Rule::unique('t_entidad', 'nit')],
            'telefono_contacto' => ['required', 'regex:/^(\+57)?[0-9]{7,10}$/'],
            // Para validar que es una empresa real: el super admin revisa estos
            // datos antes de dejarla iniciar sesión.
            'descripcion'       => ['required', 'string', 'min:20', 'max:500'],
            'certificado'       => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'correo'            => ['required', 'email', 'max:100', Rule::unique('t_usuario', 'correo')],
            'password'          => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            'acepta_politica'   => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'razon_social.required'      => 'Escribe la razón social de la empresa.',
            'razon_social.max'           => 'La razón social no puede tener más de 120 caracteres.',
            'nit.required'               => 'Escribe el NIT de la empresa.',
            'nit.regex'                  => 'El NIT debe tener de 8 a 10 números, un guion y el dígito de verificación: 900123456-7.',
            'nit.unique'                 => 'Ya existe una entidad registrada con ese NIT.',
            'telefono_contacto.required' => 'Escribe el teléfono de contacto.',
            'telefono_contacto.regex'    => 'El teléfono debe tener entre 7 y 10 números (puede empezar por +57).',
            'descripcion.required'       => 'Describe a qué se dedica la empresa.',
            'descripcion.min'            => 'La descripción debe tener al menos 20 caracteres.',
            'descripcion.max'            => 'La descripción no puede tener más de 500 caracteres.',
            'certificado.required'       => 'Adjunta el certificado de existencia y representación legal (Cámara de Comercio).',
            'certificado.file'           => 'El certificado no se pudo subir. Inténtalo de nuevo.',
            'certificado.uploaded'       => 'El certificado no se pudo subir (puede ser demasiado pesado). Máximo 20 MB.',
            'certificado.mimes'          => 'El certificado debe ser un archivo PDF.',
            'certificado.max'            => 'El certificado no puede pesar más de 20 MB.',
            'correo.required'            => 'Escribe el correo del administrador.',
            'correo.email'               => 'El correo no tiene un formato válido.',
            'correo.max'                 => 'El correo no puede tener más de 100 caracteres.',
            'correo.unique'              => 'Ya existe una cuenta con ese correo.',
            'password.required'          => 'Crea una contraseña.',
            'password.min'               => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex'             => 'La contraseña debe incluir letras y números.',
            'acepta_politica.accepted'   => 'Debes aceptar la política de tratamiento de datos.',
        ];
    }
}
