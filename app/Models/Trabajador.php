<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Trabajador extends BaseModel
{
    protected $table = 't_trabajador';
    protected $primaryKey = 'id_trabajador';

    const ACTIVO   = 'ACTIVO';
    const RETIRADO = 'RETIRADO';

    protected $fillable = ['id_usuario', 'id_entidad', 'nombre', 'foto_url', 'es_lider'];

    protected function casts(): array
    {
        return [
            'es_lider' => 'boolean',
        ];
    }

    // ---------- Relaciones ----------

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function entidad()
    {
        return $this->belongsTo(Entidad::class, 'id_entidad', 'id_entidad');
    }

    // Filas de t_actividad_trabajador de este trabajador
    public function asignaciones()
    {
        return $this->hasMany(ActividadTrabajador::class, 'id_trabajador', 'id_trabajador');
    }

    // Actividades asignadas, con el rol (RESPONSABLE / APOYO) en ->pivot
    public function actividades()
    {
        return $this->belongsToMany(
            Actividad::class, 't_actividad_trabajador',
            'id_trabajador', 'id_actividad',
            'id_trabajador', 'id_actividad'
        )->withPivot('rol_en_actividad', 'fecha_asignacion');
    }

    // Obras en las que este trabajador es el líder
    public function obrasLideradas()
    {
        return $this->hasMany(Obra::class, 'id_lider', 'id_trabajador');
    }

    // ---------- Scopes ----------

    public function scopeActivos($query)
    {
        return $query->where('estado', self::ACTIVO);
    }

    // Los que se pueden escoger como líder de una obra
    public function scopeLideresElegibles($query)
    {
        return $query->where('estado', self::ACTIVO)->where('es_lider', true);
    }

    // ---------- Además del CRUD ----------

    /**
     * La entidad registra un trabajador y se le crea la cuenta de acceso.
     *
     * @param Entidad $entidad  la entidad que lo contrata (debe estar VERIFICADA: lo valida el trigger)
     * @param array   $datos    ['correo', 'nombre', 'foto_url', 'es_lider']
     * @return array ['trabajador' => Trabajador, 'password' => contraseña generada]
     *
     * La contraseña se genera aleatoria y se devuelve en texto plano SOLO para
     * mostrársela una vez a la entidad. En la base queda encriptada.
     * El trabajador debe cambiarla al entrar (debe_cambiar_password = true) y
     * aceptar la política de datos en su primer ingreso.
     */
    public static function crearConCuenta(Entidad $entidad, array $datos): array
    {
        $password = Str::password(12);

        $trabajador = DB::transaction(function () use ($entidad, $datos, $password) {
            $usuario = Usuario::create([
                'correo'                   => $datos['correo'],
                'password_hash'            => $password,
                'id_rol'                   => Rol::idDe(Rol::TRABAJADOR),
                'acepta_tratamiento_datos' => false,
                'debe_cambiar_password'    => true,
            ]);

            return static::create([
                'id_usuario' => $usuario->id_usuario,
                'id_entidad' => $entidad->id_entidad,
                'nombre'     => $datos['nombre'],
                'foto_url'   => $datos['foto_url'],
                'es_lider'   => $datos['es_lider'] ?? false,
            ]);
        });

        return ['trabajador' => $trabajador, 'password' => $password];
    }

    /**
     * Retira al trabajador de la entidad y suspende su cuenta para que no pueda entrar.
     * No se borra: sus avances y asignaciones quedan como historial.
     */
    public function retirar(): void
    {
        DB::transaction(function () {
            $this->estado = self::RETIRADO;
            $this->save();
            $this->usuario->suspender();
        });
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ACTIVO;
    }

    /**
     * ¿Es el líder de esta obra? (el cargo depende de la obra, no de la cuenta)
     */
    public function esLiderDe(Obra $obra): bool
    {
        return (int) $obra->id_lider === (int) $this->id_trabajador;
    }
}
