<?php

namespace App\Http\Controllers\Admin;

use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Catálogo de materiales y mano de obra que usan las cotizaciones. */
class MaterialController extends CrudController
{
    protected string $titulo = 'Materiales';
    protected string $ruta = 'admin.materiales';

    protected function modelo(): string
    {
        return Material::class;
    }

    protected function campos(): array
    {
        return [
            'nombre'        => ['etiqueta' => 'Nombre', 'tipo' => 'text'],
            'tipo'          => ['etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => [
                Material::TIPO_MATERIAL     => 'Material',
                Material::TIPO_MANO_DE_OBRA => 'Mano de obra',
                Material::TIPO_OTRO         => 'Otro',
            ]],
            'unidad_medida' => ['etiqueta' => 'Unidad de medida', 'tipo' => 'text'],
            'estado'        => ['etiqueta' => 'Estado', 'tipo' => 'select', 'opciones' => [
                Material::ACTIVO   => 'Activo',
                Material::INACTIVO => 'Inactivo',
            ]],
        ];
    }

    protected function reglas(?Model $registro): array
    {
        return [
            'nombre'        => ['required', 'string', 'max:150',
                                Rule::unique('t_material', 'nombre')->ignore($registro?->id_material, 'id_material')],
            'tipo'          => ['required', Rule::in([Material::TIPO_MATERIAL, Material::TIPO_MANO_DE_OBRA, Material::TIPO_OTRO])],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'estado'        => ['required', Rule::in([Material::ACTIVO, Material::INACTIVO])],
        ];
    }

    protected function ordenar($consulta)
    {
        return $consulta->orderBy('tipo')->orderBy('nombre');
    }
}
