<?php

namespace App\Http\Requests\Cliente;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear o editar una solicitud de obra. Los adjuntos son opcionales.
 * Quién puede hacerlo lo decide la Policy en el controlador.
 */
class SolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_obra'            => ['required', 'string', 'max:150'],
            'descripcion'          => ['required', 'string', 'max:1000'],
            'presupuesto_estimado' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'direccion_obra'       => ['required', 'string', 'max:200'],
            'archivos'             => ['nullable', 'array', 'max:10'],
            // El tamaño exacto por tipo (foto 10 MB, video 100 MB, documento 20 MB)
            // lo valida la base de datos; aquí solo el máximo general.
            'archivos.*'           => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,mp4,mov', 'max:102400'],
        ];
    }
}
