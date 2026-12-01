<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AvanceObra extends BaseModel
{
    use RefrescaAlCrear;   // numero_avance, notificado y fecha_avance los pone MySQL

    protected $table = 't_avance_obra';
    protected $primaryKey = 'id_avance';

    // numero_avance, porcentaje_registrado, notificado y fecha_notificacion
    // los manejan el trigger y el proceso nocturno (sp_publicar_avances).
    protected $fillable = ['id_obra', 'id_actividad', 'titulo', 'descripcion', 'fecha_avance'];

    protected function casts(): array
    {
        return [
            'numero_avance'         => 'integer',
            'fecha_avance'          => 'date',
            'porcentaje_registrado' => 'decimal:2',
            'notificado'            => 'boolean',
            'fecha_notificacion'    => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'id_obra', 'id_obra');
    }

    public function actividad()
    {
        return $this->belongsTo(Actividad::class, 'id_actividad', 'id_actividad');
    }

    public function evidencias()
    {
        return $this->hasMany(Evidencia::class, 'id_avance', 'id_avance');
    }

    // ---------- Scopes ----------

    // Los que ya se publicaron al cliente (el cliente solo debe ver estos)
    public function scopeNotificados($query)
    {
        return $query->where('notificado', true);
    }

    // ---------- Además del CRUD ----------

    /**
     * El líder registra un avance de una actividad con sus fotos, videos o documentos.
     *
     * @param Actividad      $actividad  actividad del cronograma PUBLICADO
     * @param array          $datos      ['titulo', 'descripcion']
     * @param UploadedFile[] $archivos   los archivos del formulario ($request->file('evidencias'))
     * @return static el avance con sus evidencias cargadas
     *
     * La base de datos valida que el cronograma esté PUBLICADO, la obra EN_EJECUCION
     * y la actividad sin completar; numera el avance y pasa la actividad a EN_CURSO.
     * Si algo falla, se deshace todo y se borran los archivos que alcanzaron a subirse.
     */
    public static function registrarConEvidencias(Actividad $actividad, array $datos, array $archivos): static
    {
        $rutasSubidas = [];

        try {
            return DB::transaction(function () use ($actividad, $datos, $archivos, &$rutasSubidas) {
                $avance = static::create([
                    'id_obra'      => $actividad->cronograma->id_obra,
                    'id_actividad' => $actividad->id_actividad,
                    'titulo'       => $datos['titulo'],
                    'descripcion'  => $datos['descripcion'] ?? null,
                ]);

                foreach ($archivos as $archivo) {
                    $evidencia = Evidencia::crearDesdeArchivo($archivo, ['id_avance' => $avance->id_avance]);
                    $rutasSubidas[] = $evidencia->url_archivo;
                }

                return $avance->load('evidencias');
            });
        } catch (Throwable $e) {
            // la transacción se deshizo, pero los archivos ya estaban en el disco
            Storage::disk(Evidencia::discoArchivos())->delete($rutasSubidas);
            throw $e;
        }
    }
}
