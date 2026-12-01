<?php

namespace App\Models;

use App\Notifications\RestablecerPassword;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 't_usuario';
    protected $primaryKey = 'id_usuario';
    public $timestamps = false;

    // La contraseña está en la columna password_hash, no en password
    protected $authPasswordName = 'password_hash';

    // La tabla no tiene la columna remember_token ("Recordarme" desactivado)
    protected $rememberTokenName = '';

    const ACTIVO     = 'ACTIVO';
    const SUSPENDIDO = 'SUSPENDIDO';

    protected $fillable = [
        'correo', 'password_hash', 'id_rol',
        'acepta_tratamiento_datos', 'fecha_aceptacion_datos', 'version_politica',
        'debe_cambiar_password', 'estado',
    ];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'password_hash'            => 'hashed',
            'acepta_tratamiento_datos' => 'boolean',
            'debe_cambiar_password'    => 'boolean',
            'fecha_aceptacion_datos'   => 'datetime',
            'fecha_registro'           => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function cliente()
    {
        return $this->hasOne(Cliente::class, 'id_usuario', 'id_usuario');
    }

    public function trabajador()
    {
        return $this->hasOne(Trabajador::class, 'id_usuario', 'id_usuario');
    }

    public function entidad()
    {
        return $this->hasOne(Entidad::class, 'id_usuario_admin', 'id_usuario');
    }

    // Novedades que este usuario registró como autor
    public function novedades()
    {
        return $this->hasMany(Novedad::class, 'id_usuario', 'id_usuario');
    }

    // ---------- Además del CRUD ----------

    /**
     * ¿El usuario tiene alguno de estos roles?
     * Uso: $usuario->tieneRol(Rol::CLIENTE, Rol::SUPER_ADMIN)
     */
    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol?->nombre_rol, $roles, true);
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ACTIVO;
    }

    /**
     * Nombre de la ruta del panel de inicio según el rol.
     * La usan el login y el redireccionamiento de usuarios que ya iniciaron sesión.
     * Uso: redirect()->route($usuario->rutaInicio())
     */
    public function rutaInicio(): string
    {
        return match ($this->rol?->nombre_rol) {
            Rol::CLIENTE       => 'cliente.inicio',
            Rol::ADMIN_ENTIDAD => 'entidad.inicio',
            Rol::SUPER_ADMIN   => 'admin.inicio',
            default            => 'trabajador.inicio',
        };
    }

    /**
     * Registra que el usuario aceptó la Política de Tratamiento de Datos (Ley 1581).
     * La base de datos exige que se guarden juntas la aceptación, la fecha y la versión.
     */
    public function aceptarPolitica(string $version): void
    {
        $this->acepta_tratamiento_datos = true;
        $this->fecha_aceptacion_datos   = now();
        $this->version_politica         = $version;
        $this->save();
    }

    /**
     * Cambia la contraseña. Recibe la contraseña en texto plano:
     * el cast 'hashed' la encripta antes de guardarla.
     * Quita la obligación de cambiarla (la tienen los trabajadores nuevos).
     */
    public function cambiarPassword(string $nueva): void
    {
        $this->password_hash         = $nueva;
        $this->debe_cambiar_password = false;
        $this->save();
    }

    /**
     * Si la cuenta NO puede iniciar sesión todavía, devuelve el motivo; si puede, null.
     * Una cuenta corporativa (ADMIN_ENTIDAD) cuya entidad está en revisión
     * (PENDIENTE) no entra hasta que el super admin la apruebe.
     * BORRADOR y RECHAZADA sí entran, pero solo a su perfil (middleware
     * entidad.verificada), para completar o corregir los datos y reenviarlos.
     * La usan el login de la web y el de la app móvil.
     */
    public function motivoAccesoBloqueado(): ?string
    {
        if (! $this->estaActivo()) {
            return 'Tu cuenta está suspendida. Comunícate con el administrador.';
        }

        if ($this->tieneRol(Rol::ADMIN_ENTIDAD) && $this->entidad?->estado_verificacion === Entidad::PENDIENTE) {
            return 'Tu cuenta corporativa está en revisión. Podrás iniciar sesión cuando el administrador '
                 . 'verifique los datos y el certificado de tu empresa.';
        }

        return null;
    }

    // ---------- Recuperar contraseña ----------

    // Laravel busca el correo en "email"; en esta tabla la columna es "correo".
    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    // A qué dirección se mandan los correos (notificaciones) de este usuario
    public function routeNotificationForMail(): string
    {
        return $this->correo;
    }

    // Correo con el enlace para restablecer la contraseña, en español
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RestablecerPassword($token));
    }

    public function suspender(): void
    {
        $this->estado = self::SUSPENDIDO;
        $this->save();
    }

    public function activar(): void
    {
        $this->estado = self::ACTIVO;
        $this->save();
    }
}
