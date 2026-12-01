<?php

namespace App\Http\Controllers\Admin;

use App\Models\TipoNovedad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Catálogo de tipos de novedad (clima, falta de material, accidente...). */
class TipoNovedadController extends CrudController
{
    protected string $titulo = 'Tipos de novedad';
    protected string $ruta = 'admin.tipos-novedad';

    protected function modelo(): string
    {
        return TipoNovedad::class;
    }

    protected function campos(): array
    {
        return [
            'codigo'            => ['etiqueta' => 'Código (MAYÚSCULAS_Y_GUION_BAJO)', 'tipo' => 'text', 'solo_crear' => true],
            'descripcion'       => ['etiqueta' => 'Descripción', 'tipo' => 'text'],
            'autor_permitido'   => ['etiqueta' => 'Quién la registra', 'tipo' => 'select', 'opciones' => [
                TipoNovedad::AUTOR_LIDER   => 'Líder',
                TipoNovedad::AUTOR_CLIENTE => 'Cliente',
                TipoNovedad::AUTOR_AMBOS   => 'Ambos',
            ]],
            'permite_extension' => ['etiqueta' => 'Permite pedir más días', 'tipo' => 'checkbox'],
            'requiere_adjunto'  => ['etiqueta' => 'Requiere adjunto', 'tipo' => 'checkbox'],
            'es_interna'        => ['etiqueta' => 'Interna (no la ve el cliente)', 'tipo' => 'checkbox'],
        ];
    }

    /**
     * La base de datos además exige que los tipos con extensión o internos
     * sean solo del líder (CHECK chk_tipo_novedad_*).
     */
    protected function reglas(?Model $registro): array
    {
        $reglas = [
            'descripcion'       => ['nullable', 'string', 'max:150'],
            'autor_permitido'   => ['required', Rule::in([TipoNovedad::AUTOR_LIDER, TipoNovedad::AUTOR_CLIENTE, TipoNovedad::AUTOR_AMBOS])],
            'permite_extension' => ['boolean'],
            'requiere_adjunto'  => ['boolean'],
            'es_interna'        => ['boolean'],
        ];

        if (! $registro?->exists) {
            $reglas['codigo'] = ['required', 'regex:/^[A-Z_]+$/', 'max:30', Rule::unique('t_tipo_novedad', 'codigo')];
        }

        return $reglas;
    }

    protected function ordenar($consulta)
    {
        return $consulta->orderBy('codigo');
    }
}
