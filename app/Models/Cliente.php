<?php

namespace App\Models;

use App\Models\Vistas\VResumenObra;
use Illuminate\Support\Facades\DB;

class Cliente extends BaseModel
{
    protected $table = 't_cliente';
    protected $primaryKey = 'id_cliente';

    const NATURAL  = 'NATURAL';
    const JURIDICA = 'JURIDICA';

    protected $fillable = [
        'id_usuario', 'tipo_persona', 'nombre_razon_social', 'documento', 'telefono',
    ];

    // ---------- Relaciones ----------

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function solicitudes()
    {
        return $this->hasMany(Solicitud::class, 'id_cliente', 'id_cliente');
    }

    // Obras del cliente, leídas desde la vista v_resumen_obra (ya trae entidad y líder)
    public function obras()
    {
        return $this->hasMany(VResumenObra::class, 'id_cliente', 'id_cliente');
    }

    // ---------- Además del CRUD ----------

    /**
     * Registro de un cliente nuevo: crea la cuenta y el perfil juntos.
     *
     * @param array  $datosUsuario     ['correo' => ..., 'password' => contraseña en texto plano]
     * @param array  $datosCliente     ['tipo_persona', 'nombre_razon_social', 'documento', 'telefono']
     * @param string $versionPolitica  versión de la política de datos que aceptó (ej. '1.0')
     * @return static el cliente creado
     *
     * Se hace en una transacción: si falla el perfil (documento repetido, formato
     * inválido...), tampoco queda creada la cuenta.
     * La base de datos valida el formato del correo, documento y teléfono.
     */
    public static function registrar(array $datosUsuario, array $datosCliente, string $versionPolitica): static
    {
        return DB::transaction(function () use ($datosUsuario, $datosCliente, $versionPolitica) {
            $usuario = Usuario::create([
                'correo'                   => $datosUsuario['correo'],
                'password_hash'            => $datosUsuario['password'],
                'id_rol'                   => Rol::idDe(Rol::CLIENTE),
                'acepta_tratamiento_datos' => true,
                'fecha_aceptacion_datos'   => now(),
                'version_politica'         => $versionPolitica,
            ]);

            return static::create([
                ...$datosCliente,
                'id_usuario' => $usuario->id_usuario,
            ]);
        });
    }
}
