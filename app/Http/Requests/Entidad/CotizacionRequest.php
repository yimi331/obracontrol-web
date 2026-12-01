<?php

namespace App\Http\Requests\Entidad;

use App\Models\Cotizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cotización con sus ítems. El formulario trae varias filas de ítems;
 * las filas que se dejan sin material se ignoran.
 */
class CotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Quita las filas vacías antes de validar. */
    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($item) => filled($item['id_material'] ?? null))
            ->map(fn ($item) => [
                'id_material'    => $item['id_material'],
                'detalle'        => filled($item['detalle'] ?? null) ? trim($item['detalle']) : null,
                'cantidad'       => $item['cantidad'] ?? null,
                'valor_unitario' => $item['valor_unitario'] ?? null,
            ])
            ->values()
            ->all();

        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'plazo_estimado'         => ['required', 'integer', 'gt:0', 'max:3650'],
            'tipo_plazo'             => ['required', Rule::in([Cotizacion::PLAZO_HABILES, Cotizacion::PLAZO_CALENDARIO])],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.id_material'    => ['required', 'integer', Rule::exists('t_material', 'id_material')->where('estado', 'ACTIVO')],
            'items.*.detalle'        => ['nullable', 'string', 'max:200'],
            'items.*.cantidad'       => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'items.*.valor_unitario' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Agrega al menos un ítem a la cotización.',
            'items.min'      => 'Agrega al menos un ítem a la cotización.',
        ];
    }
}
