<?php

namespace App\Http\Requests\Auth;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida el formulario de registro de cliente antes de que llegue al controlador.
 * Si algo falla, Laravel vuelve al formulario con los errores, sin ejecutar el controlador.
 */
class RegistroClienteRequest extends FormRequest
{
    // Los errores se guardan aparte ("cliente") para no mezclarlos con los del
    // formulario de entidad, que está en la misma página.
    protected $errorBag = 'cliente';

    // Cualquiera puede registrarse (la ruta ya exige no tener sesión iniciada)
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Limpia los datos ANTES de validar, para que coincidan con los CHECK de la base:
     * correo en minúsculas, documento sin puntos ni espacios, teléfono sin espacios.
     * Así "+57 300 123 4567" queda "+573001234567".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'correo'              => strtolower(trim((string) $this->correo)),
            'nombre_razon_social' => trim((string) $this->nombre_razon_social),
            'documento'           => preg_replace('/[\s.]/', '', (string) $this->documento),
            'telefono'            => preg_replace('/[\s\-().]/', '', (string) $this->telefono),
        ]);
    }

    public function rules(): array
    {
        $reglasDocumento = ['required', 'regex:/^[0-9]{5,12}(-[0-9])?$/', Rule::unique('t_cliente', 'documento')];

        // Persona jurídica: el documento es un NIT y debe llevar dígito de verificación
        if ($this->input('tipo_persona') === Cliente::JURIDICA) {
            $reglasDocumento[] = 'regex:/-[0-9]$/';
        }

        return [
            'tipo_persona'        => ['required', Rule::in([Cliente::NATURAL, Cliente::JURIDICA])],
            'nombre_razon_social' => ['required', 'string', 'max:100'],
            'documento'           => $reglasDocumento,
            'telefono'            => ['required', 'regex:/^(\+57)?[0-9]{7,10}$/'],
            'correo'              => ['required', 'email', 'max:100', Rule::unique('t_usuario', 'correo')],
            'password'            => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            'acepta_politica'     => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_persona.required'        => 'Elige si eres persona natural o jurídica.',
            'tipo_persona.in'              => 'Elige si eres persona natural o jurídica.',
            'nombre_razon_social.required' => 'Escribe tu nombre o la razón social.',
            'nombre_razon_social.max'      => 'El nombre no puede tener más de 100 caracteres.',
            'documento.required'           => 'Escribe tu número de documento.',
            'documento.regex'              => 'El documento debe tener entre 5 y 12 números. Si es un NIT, escríbelo con el dígito de verificación: 900123456-7.',
            'documento.unique'             => 'Ya existe una cuenta con ese documento.',
            'telefono.required'            => 'Escribe tu número de celular.',
            'telefono.regex'               => 'El celular debe tener entre 7 y 10 números (puede empezar por +57).',
            'correo.required'              => 'Escribe tu correo electrónico.',
            'correo.email'                 => 'El correo no tiene un formato válido.',
            'correo.max'                   => 'El correo no puede tener más de 100 caracteres.',
            'correo.unique'                => 'Ya existe una cuenta con ese correo.',
            'password.required'            => 'Crea una contraseña.',
            'password.min'                 => 'La contraseña debe tener al menos 8 caracteres.',
            'password.regex'               => 'La contraseña debe incluir letras y números.',
            'acepta_politica.accepted'     => 'Debes aceptar la política de tratamiento de datos.',
        ];
    }
}
