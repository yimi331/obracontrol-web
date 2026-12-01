<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;

class Actividad extends BaseModel
{
    use RefrescaAlCrear;   // estado tiene DEFAULT en MySQL

    protected $table = 't_actividad';
    protected $primaryKey = 'id_actividad';

    const PENDIENTE  = 'PENDIENTE';
    const EN_CURSO   = 'EN_CURSO';
    const COMPLETADA = 'COMPLETADA';

    protected $fillable = ['id_cronograma', 'nombre', 'descripcion', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin'    => 'date',
        ];
    }

    // ---------- Relaciones ----------

    public function cronograma()
    {
        return $this->belongsTo(Cronograma::class, 'id_cronograma', 'id_cronograma');
    }

    public function avances()
    {
        return $this->hasMany(AvanceObra::class, 'id_actividad', 'id_actividad')
                    ->orderBy('numero_avance');
    }

    // Filas de t_actividad_trabajador de esta actividad
    public function asignaciones()
    {
        return $this->hasMany(ActividadTrabajador::class, 'id_actividad', 'id_actividad');
    }

    // Trabajadores asignados, con el rol en ->pivot->rol_en_actividad
    public function trabajadores()
    {
        return $this->belongsToMany(
            Trabajador::class, 't_actividad_trabajador',
            'id_actividad', 'id_trabajador',
            'id_actividad', 'id_trabajador'
        )->withPivot('rol_en_actividad', 'fecha_asignacion');
    }

    // ---------- Además del CRUD ----------

    /**
     * El trabajador RESPONSABLE de la actividad, o null si aún no tiene.
     */
    public function responsable(): ?Trabajador
    {
        return $this->trabajadores()
                    ->wherePivot('rol_en_actividad', ActividadTrabajador::RESPONSABLE)
                    ->first();
    }

    /**
     * Asigna un trabajador a la actividad.
     *
     * @param string $rol  ActividadTrabajador::RESPONSABLE o ActividadTrabajador::APOYO
     *
     * La base de datos valida que el trabajador esté ACTIVO y sea de la entidad
     * de la obra, que no esté asignado dos veces y que haya un solo RESPONSABLE.
     */
    public function asignarTrabajador(Trabajador $trabajador, string $rol = ActividadTrabajador::APOYO): ActividadTrabajador
    {
        return $this->asignaciones()->create([
            'id_trabajador'    => $trabajador->id_trabajador,
            'rol_en_actividad' => $rol,
        ]);
    }

    /**
     * Quita un trabajador de la actividad.
     */
    public function quitarTrabajador(Trabajador $trabajador): void
    {
        $this->asignaciones()->where('id_trabajador', $trabajador->id_trabajador)->delete();
    }

    /**
     * Marca la actividad como COMPLETADA.
     * El trigger exige que tenga al menos un avance con evidencia.
     */
    public function completar(): void
    {
        $this->estado = self::COMPLETADA;
        $this->save();
    }

    public function estaCompletada(): bool
    {
        return $this->estado === self::COMPLETADA;
    }
}
