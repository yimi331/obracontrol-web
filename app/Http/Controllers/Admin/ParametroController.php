<?php

namespace App\Http\Controllers\Admin;

use App\Models\Parametro;
use Illuminate\Database\Eloquent\Model;

/**
 * Parámetros del sistema (días de respuesta, máximo de versiones...).
 * Los leen los triggers y procedimientos, así que solo se edita el valor.
 * La base de datos valida que el valor coincida con su tipo (ENTERO, DECIMAL, TEXTO).
 */
class ParametroController extends CrudController
{
    protected string $titulo = 'Parámetros del sistema';
    protected string $ruta = 'admin.parametros';
    protected array $acciones = ['edit'];

    protected function modelo(): string
    {
        return Parametro::class;
    }

    protected function campos(): array
    {
        return [
            'codigo'      => ['etiqueta' => 'Código', 'tipo' => 'text', 'solo_crear' => true],
            'descripcion' => ['etiqueta' => 'Descripción', 'tipo' => 'text', 'solo_crear' => true],
            'valor'       => ['etiqueta' => 'Valor', 'tipo' => 'text'],
        ];
    }

    protected function reglas(?Model $registro): array
    {
        return match ($registro?->tipo_dato) {
            'ENTERO'  => ['valor' => ['required', 'integer']],
            'DECIMAL' => ['valor' => ['required', 'numeric']],
            default   => ['valor' => ['required', 'string', 'max:100']],
        };
    }

    protected function ordenar($consulta)
    {
        return $consulta->orderBy('codigo');
    }
}
