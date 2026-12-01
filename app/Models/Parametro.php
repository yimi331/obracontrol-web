<?php

namespace App\Models;

class Parametro extends BaseModel
{
    protected $table = 't_parametro';
    protected $primaryKey = 'codigo';
    public $incrementing = false;     // la llave la escribe el usuario, no es AUTO_INCREMENT
    protected $keyType = 'string';    // la llave es texto, no número

    protected $fillable = ['codigo', 'valor', 'tipo_dato', 'descripcion'];

    protected function casts(): array
    {
        return [
            'fecha_actualizacion' => 'datetime',
        ];
    }

    /**
     * Valor de un parámetro, o null si no existe.
     * Uso: Parametro::valor('MAX_VERSIONES_COTIZACION')  → "3"
     */
    public static function valor(string $codigo): ?string
    {
        return static::find($codigo)?->valor;
    }
}
