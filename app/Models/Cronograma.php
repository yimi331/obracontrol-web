<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use Illuminate\Support\Facades\DB;

class Cronograma extends BaseModel
{
    use RefrescaAlCrear;   // version y estado los pone el trigger

    protected $table = 't_cronograma';
    protected $primaryKey = 'id_cronograma';

    const BORRADOR    = 'BORRADOR';
    const PUBLICADO   = 'PUBLICADO';
    const REEMPLAZADO = 'REEMPLAZADO';

    // version, estado y fecha_publicacion los maneja la base de datos.
    // flag_publicado y flag_borrador son columnas generadas.
    protected $fillable = ['id_obra'];

    protected function casts(): array
    {
        return [
            'version'           => 'integer',
            'fecha_publicacion' => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'id_obra', 'id_obra');
    }

    public function actividades()
    {
        return $this->hasMany(Actividad::class, 'id_cronograma', 'id_cronograma')
                    ->orderBy('fecha_inicio');
    }

    // ---------- Scopes ----------

    public function scopePublicados($query)
    {
        return $query->where('estado', self::PUBLICADO);
    }

    // ---------- Además del CRUD ----------

    /**
     * Publica el cronograma (BORRADOR → PUBLICADO). El que estaba vigente pasa a REEMPLAZADO.
     *
     * Usa sp_publicar_cronograma, que exige que haya actividades y que cada una
     * tenga un trabajador RESPONSABLE.
     *
     * IMPORTANTE: no llamar dentro de DB::transaction() (el procedimiento tiene su
     * propia transacción).
     */
    public function publicar(): void
    {
        DB::statement('CALL sp_publicar_cronograma(?)', [$this->id_cronograma]);
        $this->refresh();
    }

    /**
     * Crea una nueva versión del cronograma de la obra, en BORRADOR, copiando las
     * actividades y asignaciones del vigente. Así el líder puede replanear.
     *
     * @return static el cronograma nuevo (BORRADOR)
     *
     * El procedimiento devuelve el id nuevo en una variable de MySQL (@nuevo);
     * después se lee con SELECT. Las dos consultas usan la misma conexión,
     * por eso la variable sigue disponible.
     *
     * IMPORTANTE: no llamar dentro de DB::transaction().
     */
    public static function nuevaVersion(Obra $obra): static
    {
        DB::statement('CALL sp_nueva_version_cronograma(?, @nuevo)', [$obra->id_obra]);
        $idNuevo = DB::selectOne('SELECT @nuevo AS id')->id;

        return static::findOrFail($idNuevo);
    }

    public function estaEnBorrador(): bool
    {
        return $this->estado === self::BORRADOR;
    }

    public function estaPublicado(): bool
    {
        return $this->estado === self::PUBLICADO;
    }
}
