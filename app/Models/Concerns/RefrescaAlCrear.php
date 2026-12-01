<?php

namespace App\Models\Concerns;

/**
 * Vuelve a leer el registro de la base de datos justo después del INSERT.
 *
 * Por qué existe: varios triggers BEFORE INSERT cambian valores al guardar
 * (versión, estado, fechas límite, número de avance...). Eloquent no se
 * entera de esos cambios: después de create() el objeto en PHP tendría los
 * valores viejos o vacíos. Con este trait, después de cada create() el
 * objeto se recarga y queda igual a lo que quedó guardado en MySQL.
 *
 * Laravel ejecuta solo el método boot + NombreDelTrait cuando arranca el modelo.
 */
trait RefrescaAlCrear
{
    public static function bootRefrescaAlCrear(): void
    {
        static::created(fn ($modelo) => $modelo->refresh());
    }
}
