<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use App\Models\Vistas\VInsumoObra;
use App\Models\Vistas\VResumenObra;

class Obra extends BaseModel
{
    use RefrescaAlCrear;   // estado y porcentaje_avance los pone el trigger

    protected $table = 't_obra';
    protected $primaryKey = 'id_obra';

    // Ciclo de vida, en orden
    const EN_EJECUCION     = 'EN_EJECUCION';
    const FINALIZADA_LIDER = 'FINALIZADA_LIDER';
    const APROBADA_ENTIDAD = 'APROBADA_ENTIDAD';
    const APROBADA_CLIENTE = 'APROBADA_CLIENTE';
    const CERRADA          = 'CERRADA';

    // estado y porcentaje_avance no se asignan: los maneja la base de datos y los métodos de abajo
    protected $fillable = ['id_cotizacion', 'id_lider', 'fecha_inicio', 'fecha_fin_estimada'];

    protected function casts(): array
    {
        return [
            'fecha_inicio'       => 'date',
            'fecha_fin_estimada' => 'date',
            'porcentaje_avance'  => 'decimal:2',
        ];
    }

    // ---------- Relaciones ----------

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'id_cotizacion', 'id_cotizacion');
    }

    public function lider()
    {
        return $this->belongsTo(Trabajador::class, 'id_lider', 'id_trabajador');
    }

    // Todas las versiones del cronograma
    public function cronogramas()
    {
        return $this->hasMany(Cronograma::class, 'id_obra', 'id_obra')->orderBy('version');
    }

    // El cronograma PUBLICADO (el que se está ejecutando). Solo puede haber uno.
    public function cronogramaVigente()
    {
        return $this->hasOne(Cronograma::class, 'id_obra', 'id_obra')
                    ->where('estado', Cronograma::PUBLICADO);
    }

    // El cronograma en BORRADOR, si hay uno en preparación. Solo puede haber uno.
    public function cronogramaBorrador()
    {
        return $this->hasOne(Cronograma::class, 'id_obra', 'id_obra')
                    ->where('estado', Cronograma::BORRADOR);
    }

    public function avances()
    {
        return $this->hasMany(AvanceObra::class, 'id_obra', 'id_obra');
    }

    public function novedades()
    {
        return $this->hasMany(Novedad::class, 'id_obra', 'id_obra');
    }

    public function resena()
    {
        return $this->hasOne(Resena::class, 'id_obra', 'id_obra');
    }

    // Fila de v_resumen_obra: trae cliente, entidad, líder y monto sin escribir los joins
    public function resumen()
    {
        return $this->hasOne(VResumenObra::class, 'id_obra', 'id_obra');
    }

    // Materiales de la cotización, sin precios (para el personal de la obra)
    public function insumos()
    {
        return $this->hasMany(VInsumoObra::class, 'id_obra', 'id_obra');
    }

    // ---------- Cambios de estado ----------
    // Cada uno pasa al estado siguiente. El trigger valida el orden y, al cerrar,
    // que no haya novedades del cliente abiertas.

    /** El líder termina la obra (EN_EJECUCION → FINALIZADA_LIDER). */
    public function finalizar(): void
    {
        $this->cambiarEstado(self::FINALIZADA_LIDER);
    }

    /** La entidad revisa y aprueba lo que hizo el líder (→ APROBADA_ENTIDAD). */
    public function aprobarPorEntidad(): void
    {
        $this->cambiarEstado(self::APROBADA_ENTIDAD);
    }

    /** El cliente recibe la obra a satisfacción (→ APROBADA_CLIENTE). */
    public function aprobarPorCliente(): void
    {
        $this->cambiarEstado(self::APROBADA_CLIENTE);
    }

    /** Se cierra la obra (→ CERRADA). Desde aquí el cliente puede calificar. */
    public function cerrar(): void
    {
        $this->cambiarEstado(self::CERRADA);
    }

    private function cambiarEstado(string $nuevoEstado): void
    {
        $this->estado = $nuevoEstado;
        $this->save();
        $this->refresh();
    }

    // ---------- Quién es quién en esta obra (para las Policies) ----------

    /** ¿Este usuario es el líder de esta obra? */
    public function esLider(Usuario $usuario): bool
    {
        return $usuario->trabajador !== null
            && (int) $usuario->trabajador->id_trabajador === (int) $this->id_lider;
    }

    /** ¿Este usuario es el cliente dueño de esta obra? */
    public function esCliente(Usuario $usuario): bool
    {
        return $usuario->cliente !== null
            && (int) $usuario->cliente->id_cliente === (int) $this->resumen?->id_cliente;
    }

    /** ¿Este usuario es el administrador de la entidad que ejecuta la obra? */
    public function esAdminEntidad(Usuario $usuario): bool
    {
        return $usuario->entidad !== null
            && (int) $usuario->entidad->id_entidad === (int) $this->resumen?->id_entidad;
    }

    /** ¿Este trabajador tiene alguna actividad asignada en el cronograma vigente? */
    public function esTrabajadorAsignado(Usuario $usuario): bool
    {
        if ($usuario->trabajador === null || $this->cronogramaVigente === null) {
            return false;
        }

        return ActividadTrabajador::where('id_trabajador', $usuario->trabajador->id_trabajador)
            ->whereHas('actividad', fn ($q) => $q->where('id_cronograma', $this->cronogramaVigente->id_cronograma))
            ->exists();
    }

    public function estaEnEjecucion(): bool
    {
        return $this->estado === self::EN_EJECUCION;
    }
}
