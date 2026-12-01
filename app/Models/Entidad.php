<?php

namespace App\Models;

use App\Models\Vistas\VResumenObra;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Entidad extends BaseModel
{
    protected $table = 't_entidad';
    protected $primaryKey = 'id_entidad';

    // Valores de estado_verificacion
    const BORRADOR   = 'BORRADOR';
    const PENDIENTE  = 'PENDIENTE';
    const VERIFICADA = 'VERIFICADA';
    const RECHAZADA  = 'RECHAZADA';

    // estado_verificacion, motivo_rechazo y calificacion_promedio NO están aquí:
    // los dos primeros se cambian con los métodos de abajo y el tercero lo calcula un trigger.
    protected $fillable = [
        'id_usuario_admin', 'razon_social', 'nit', 'certificado_url',
        'descripcion', 'telefono_contacto',
    ];

    protected function casts(): array
    {
        return [
            'calificacion_promedio' => 'decimal:1',
        ];
    }

    // ---------- Relaciones ----------

    public function administrador()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_admin', 'id_usuario');
    }

    public function trabajadores()
    {
        return $this->hasMany(Trabajador::class, 'id_entidad', 'id_entidad');
    }

    // Solicitudes que los clientes le enviaron a esta entidad
    public function solicitudesRecibidas()
    {
        return $this->hasMany(SolicitudEntidad::class, 'id_entidad', 'id_entidad');
    }

    // Obras de la entidad, leídas desde la vista v_resumen_obra
    public function obras()
    {
        return $this->hasMany(VResumenObra::class, 'id_entidad', 'id_entidad');
    }

    // ---------- Scopes ----------

    // Uso: Entidad::verificadas()->get()
    public function scopeVerificadas($query)
    {
        return $query->where('estado_verificacion', self::VERIFICADA);
    }

    // Para el super admin: Entidad::pendientes()->get()
    public function scopePendientes($query)
    {
        return $query->where('estado_verificacion', self::PENDIENTE);
    }

    // ---------- Además del CRUD ----------

    /**
     * Registro de una entidad nueva: crea la cuenta del administrador y la entidad.
     * La entidad nace en BORRADOR (la base de datos la deja incompleta en ese estado).
     *
     * @param array  $datosUsuario     ['correo' => ..., 'password' => texto plano]
     * @param array  $datosEntidad     ['razon_social', y opcionales: 'nit', 'descripcion', 'telefono_contacto']
     * @param string $versionPolitica  versión de la política de datos aceptada
     */
    public static function registrar(array $datosUsuario, array $datosEntidad, string $versionPolitica): static
    {
        return DB::transaction(function () use ($datosUsuario, $datosEntidad, $versionPolitica) {
            $usuario = Usuario::create([
                'correo'                   => $datosUsuario['correo'],
                'password_hash'            => $datosUsuario['password'],
                'id_rol'                   => Rol::idDe(Rol::ADMIN_ENTIDAD),
                'acepta_tratamiento_datos' => true,
                'fecha_aceptacion_datos'   => now(),
                'version_politica'         => $versionPolitica,
            ]);

            return static::create([
                ...$datosEntidad,
                'id_usuario_admin' => $usuario->id_usuario,
            ]);
        });
    }

    /**
     * ¿Tiene todo lo que la base de datos exige para enviarla a verificación?
     * Sirve para mostrar u ocultar el botón "Enviar a verificación".
     */
    public function estaCompleta(): bool
    {
        return filled($this->nit)
            && filled($this->certificado_url)
            && filled($this->descripcion)
            && filled($this->telefono_contacto);
    }

    /**
     * Registro desde la página web o la app: guarda el certificado PDF, crea la
     * cuenta y la entidad, y la manda directo a revisión (PENDIENTE). La cuenta
     * no puede iniciar sesión hasta que el super admin la verifique.
     *
     * @param array $datos  correo, password, razon_social, nit, telefono_contacto, descripcion
     */
    public static function solicitarRegistro(array $datos, UploadedFile $certificado, string $versionPolitica): static
    {
        $disco = config('filesystems.archivos', 'public');
        $ruta  = $certificado->store('certificados', $disco);

        try {
            return DB::transaction(function () use ($datos, $ruta, $versionPolitica) {
                $entidad = static::registrar(
                    ['correo' => $datos['correo'], 'password' => $datos['password']],
                    [
                        'razon_social'      => $datos['razon_social'],
                        'nit'               => $datos['nit'],
                        'telefono_contacto' => $datos['telefono_contacto'],
                        'descripcion'       => $datos['descripcion'],
                        'certificado_url'   => $ruta,
                    ],
                    $versionPolitica,
                );
                $entidad->enviarAVerificacion();   // BORRADOR → PENDIENTE

                return $entidad;
            });
        } catch (\Throwable $e) {
            Storage::disk($disco)->delete($ruta);   // no dejar el PDF huérfano
            throw $e;
        }
    }

    /**
     * La entidad pide ser verificada (BORRADOR o RECHAZADA → PENDIENTE).
     * Si le falta NIT, certificado, descripción o teléfono, la base de datos
     * lo rechaza (CHECK chk_entidad_completa_al_enviar).
     */
    public function enviarAVerificacion(): void
    {
        $this->estado_verificacion = self::PENDIENTE;
        $this->motivo_rechazo      = null;
        $this->save();
    }

    /**
     * El super admin aprueba la entidad. Desde aquí puede vincular trabajadores
     * y recibir solicitudes (lo validan los triggers).
     */
    public function verificar(): void
    {
        $this->estado_verificacion = self::VERIFICADA;
        $this->motivo_rechazo      = null;
        $this->save();
    }

    /**
     * El super admin rechaza la entidad. La base de datos exige el motivo.
     */
    public function rechazar(string $motivo): void
    {
        $this->estado_verificacion = self::RECHAZADA;
        $this->motivo_rechazo      = $motivo;
        $this->save();
    }

    public function estaVerificada(): bool
    {
        return $this->estado_verificacion === self::VERIFICADA;
    }
}
