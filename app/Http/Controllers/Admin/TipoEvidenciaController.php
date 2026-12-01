<?php

namespace App\Http\Controllers\Admin;

use App\Models\TipoEvidencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Tipos de archivo y su tamaño máximo. FOTO, VIDEO y DOCUMENTO los usa el sistema
 * para clasificar archivos, por eso aquí solo se edita el tamaño y la descripción.
 */
class TipoEvidenciaController extends CrudController
{
    protected string $titulo = 'Tipos de archivo';
    protected string $ruta = 'admin.tipos-evidencia';
    protected array $acciones = ['edit'];

    protected function modelo(): string
    {
        return TipoEvidencia::class;
    }

    protected function campos(): array
    {
        return [
            'codigo'        => ['etiqueta' => 'Código', 'tipo' => 'text', 'solo_crear' => true],
            'descripcion'   => ['etiqueta' => 'Descripción', 'tipo' => 'text'],
            'tamano_max_mb' => ['etiqueta' => 'Tamaño máximo (MB)', 'tipo' => 'number'],
        ];
    }

    protected function reglas(?Model $registro): array
    {
        return [
            'descripcion'   => ['nullable', 'string', 'max:100'],
            'tamano_max_mb' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ];
    }

    protected function ordenar($consulta)
    {
        return $consulta->orderBy('codigo');
    }
}
