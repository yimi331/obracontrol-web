<?php

namespace App\Models;

class TipoNovedad extends BaseModel
{
    protected $table = 't_tipo_novedad';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';

    // Valores de autor_permitido
    const AUTOR_LIDER   = 'LIDER';
    const AUTOR_CLIENTE = 'CLIENTE';
    const AUTOR_AMBOS   = 'AMBOS';

    protected $fillable = [
        'codigo', 'descripcion', 'permite_extension',
        'requiere_adjunto', 'es_interna', 'autor_permitido',
    ];

    protected function casts(): array
    {
        return [
            'permite_extension' => 'boolean',
            'requiere_adjunto'  => 'boolean',
            'es_interna'        => 'boolean',
        ];
    }

    /**
     * Tipos que puede registrar un autor (LIDER o CLIENTE), para llenar el <select>.
     * Uso: TipoNovedad::paraAutor(TipoNovedad::AUTOR_CLIENTE)->get()
     */
    public function scopeParaAutor($query, string $autor)
    {
        return $query->whereIn('autor_permitido', [$autor, self::AUTOR_AMBOS]);
    }
}
