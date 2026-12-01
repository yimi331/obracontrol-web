<?php

namespace App\Console\Commands;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Crea una cuenta de SUPER_ADMIN.
 *
 * Nadie puede registrarse como super admin desde la página (a propósito),
 * así que la primera cuenta se crea desde la terminal:
 *
 *     php artisan obracontrol:crear-super-admin
 *
 * También se pueden pasar los datos sin que pregunte:
 *
 *     php artisan obracontrol:crear-super-admin --correo=admin@obracontrol.com --password=Clave12345
 */
class CrearSuperAdmin extends Command
{
    // Nombre del comando y sus opciones
    protected $signature = 'obracontrol:crear-super-admin
                            {--correo= : Correo del super admin}
                            {--password= : Contraseña (mínimo 8 caracteres)}';

    // Descripción que sale en "php artisan list"
    protected $description = 'Crea una cuenta con el rol SUPER_ADMIN';

    public function handle(): int
    {
        // Si no vinieron como opción, los pregunta. secret() no muestra lo que se escribe.
        $correo   = $this->option('correo')   ?? $this->ask('Correo del super admin');
        $password = $this->option('password') ?? $this->secret('Contraseña (mínimo 8 caracteres)');

        if (! $this->option('password')) {
            $confirmacion = $this->secret('Repita la contraseña');
            if ($confirmacion !== $password) {
                $this->error('Las contraseñas no coinciden.');
                return self::FAILURE;
            }
        }

        // Minúsculas y sin espacios, igual que lo guarda el trigger de t_usuario
        $correo = strtolower(trim((string) $correo));

        $validador = Validator::make(
            ['correo' => $correo, 'password' => $password],
            [
                'correo'   => ['required', 'email', 'max:100'],
                'password' => ['required', 'string', 'min:8'],
            ],
            [
                'correo.required'   => 'El correo es obligatorio.',
                'correo.email'      => 'El correo no tiene un formato válido.',
                'correo.max'        => 'El correo no puede tener más de 100 caracteres.',
                'password.required' => 'La contraseña es obligatoria.',
                'password.min'      => 'La contraseña debe tener al menos 8 caracteres.',
            ],
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        if (Usuario::where('correo', $correo)->exists()) {
            $this->error("Ya existe un usuario con el correo {$correo}.");
            return self::FAILURE;
        }

        $usuario = Usuario::create([
            'correo'                   => $correo,
            'password_hash'            => $password,   // el cast 'hashed' la encripta
            'id_rol'                   => Rol::idDe(Rol::SUPER_ADMIN),
            'acepta_tratamiento_datos' => true,
            'fecha_aceptacion_datos'   => now(),
            'version_politica'         => '1.0',
        ]);

        $this->info("Super admin creado: {$usuario->correo} (id {$usuario->id_usuario})");

        return self::SUCCESS;
    }
}
