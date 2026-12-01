<?php

namespace App\Models;

use App\Models\Concerns\RefrescaAlCrear;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Novedad de una obra: clima, falta de material, accidente, observación del cliente...
 *
 * Hay tres clases, y la base de datos decide cuál es al crearla:
 *   - Extensión de plazo (dias_solicitados con valor): deciden la entidad y luego el cliente.
 *   - Interna (no visible al cliente): decide solo la entidad.
 *   - Informativa: nadie decide; se cierra con una observación.
 */
class Novedad extends BaseModel
{
    use RefrescaAlCrear;   // visible_cliente, decisiones y estado los calcula el trigger

    protected $table = 't_novedad';
    protected $primaryKey = 'id_novedad';

    // Estados
    const ABIERTA   = 'ABIERTA';
    const CERRADA   = 'CERRADA';
    const APROBADA  = 'APROBADA';
    const RECHAZADA = 'RECHAZADA';

    // Valores de decision_entidad y decision_cliente
    const DECISION_PENDIENTE = 'PENDIENTE';
    const DECISION_APROBADA  = 'APROBADA';
    const DECISION_RECHAZADA = 'RECHAZADA';

    // visible_cliente, decision_*, estado y fecha_resolucion los maneja la base de datos
    protected $fillable = [
        'id_obra', 'tipo_novedad', 'id_usuario', 'descripcion', 'fecha_novedad', 'dias_solicitados',
    ];

    protected function casts(): array
    {
        return [
            'fecha_novedad'    => 'date',
            'dias_solicitados' => 'integer',
            'visible_cliente'  => 'boolean',
            'fecha_resolucion' => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'id_obra', 'id_obra');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoNovedad::class, 'tipo_novedad', 'codigo');
    }

    public function autor()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function adjuntos()
    {
        return $this->hasMany(AdjuntoNovedad::class, 'id_novedad', 'id_novedad');
    }

    // ---------- Scopes ----------

    public function scopeAbiertas($query)
    {
        return $query->where('estado', self::ABIERTA);
    }

    // Las que el cliente puede ver (las internas no)
    public function scopeVisiblesCliente($query)
    {
        return $query->where('visible_cliente', true);
    }

    // ---------- Además del CRUD ----------

    /**
     * El líder o el cliente registra una novedad, con sus adjuntos.
     *
     * @param Obra           $obra
     * @param Usuario        $autor     el usuario que la registra (normalmente auth()->user())
     * @param array          $datos     ['tipo_novedad', 'descripcion', y opcional 'dias_solicitados']
     * @param UploadedFile[] $archivos
     * @return static la novedad con su estado y decisiones ya calculados
     *
     * Esta es la única regla que valida PHP: si el tipo exige adjunto y no viene ninguno.
     * Todo lo demás lo valida el trigger: que el autor sea el líder o el cliente de la
     * obra, que el tipo le corresponda a ese autor y las condiciones de la extensión.
     */
    public static function registrar(Obra $obra, Usuario $autor, array $datos, array $archivos = []): static
    {
        $tipo = TipoNovedad::findOrFail($datos['tipo_novedad']);

        if ($tipo->requiere_adjunto && count($archivos) === 0) {
            throw ValidationException::withMessages([
                'archivos' => "La novedad de tipo «{$tipo->descripcion}» requiere al menos un archivo adjunto.",
            ]);
        }

        $rutasSubidas = [];

        try {
            return DB::transaction(function () use ($obra, $autor, $datos, $archivos, &$rutasSubidas) {
                $novedad = static::create([
                    'id_obra'          => $obra->id_obra,
                    'id_usuario'       => $autor->id_usuario,
                    'tipo_novedad'     => $datos['tipo_novedad'],
                    'descripcion'      => $datos['descripcion'],
                    'dias_solicitados' => $datos['dias_solicitados'] ?? null,
                ]);

                foreach ($archivos as $archivo) {
                    $adjunto = AdjuntoNovedad::crearDesdeArchivo($archivo, ['id_novedad' => $novedad->id_novedad]);
                    $rutasSubidas[] = $adjunto->url_archivo;
                }

                return $novedad->load('adjuntos');
            });
        } catch (Throwable $e) {
            Storage::disk(AdjuntoNovedad::discoArchivos())->delete($rutasSubidas);
            throw $e;
        }
    }

    /**
     * La entidad aprueba o rechaza la novedad (extensiones e internas).
     *
     * @param string $decision     Novedad::DECISION_APROBADA o Novedad::DECISION_RECHAZADA
     * @param string $observacion  obligatoria (CHECK de la base de datos)
     *
     * El trigger resuelve el estado: si rechaza, queda RECHAZADA; si aprueba una
     * interna, queda APROBADA; si aprueba una extensión, sigue ABIERTA esperando al cliente.
     */
    public function decidirEntidad(string $decision, string $observacion): void
    {
        $this->decision_entidad    = $decision;
        $this->observacion_entidad = $observacion;
        $this->save();
        $this->refresh();
    }

    /**
     * El cliente aprueba o rechaza una extensión de plazo (solo después de la entidad).
     * Si aprueba, el trigger suma los días a la fecha de fin de la obra.
     */
    public function decidirCliente(string $decision, string $observacion): void
    {
        $this->decision_cliente    = $decision;
        $this->observacion_cliente = $observacion;
        $this->save();
        $this->refresh();
    }

    /**
     * Cierra una novedad informativa (las que nadie tiene que decidir).
     * La base de datos exige la observación de cierre.
     */
    public function cerrar(string $observacion): void
    {
        $this->estado             = self::CERRADA;
        $this->observacion_cierre = $observacion;
        $this->save();
        $this->refresh();
    }

    public function esExtensionDePlazo(): bool
    {
        return $this->dias_solicitados !== null;
    }

    public function estaAbierta(): bool
    {
        return $this->estado === self::ABIERTA;
    }

    /** ¿Está esperando la decisión de la entidad? */
    public function esperaDecisionEntidad(): bool
    {
        return $this->estaAbierta() && $this->decision_entidad === self::DECISION_PENDIENTE;
    }

    /** ¿Está esperando la decisión del cliente? (la entidad ya aprobó) */
    public function esperaDecisionCliente(): bool
    {
        return $this->estaAbierta()
            && $this->decision_entidad === self::DECISION_APROBADA
            && $this->decision_cliente === self::DECISION_PENDIENTE;
    }
}
