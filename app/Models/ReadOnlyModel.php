<?php

namespace App\Models;

use LogicException;

/**
 * Modelo de solo lectura.
 *
 * Para la bitácora y las vistas SQL (v_...): se pueden consultar,
 * pero si alguien intenta crear, modificar o borrar, se lanza un error.
 */
abstract class ReadOnlyModel extends BaseModel
{
    // Sin $fillable a propósito: así cualquier intento de create() o update()
    // llega hasta el bloqueo de abajo y muestra un mensaje claro, en vez del
    // error de "asignación masiva" de Laravel.
    protected $guarded = [];

    protected static function booted(): void
    {
        $bloquear = fn () => throw new LogicException(static::class . ' es de solo lectura.');

        static::creating($bloquear);
        static::updating($bloquear);
        static::deleting($bloquear);
    }
}
