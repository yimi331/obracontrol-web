<?php

namespace App\Providers;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // "php artisan serve" arranca el servidor sin las variables TEMP/TMP. En Windows,
        // sin ellas PHP no tiene carpeta temporal y TODA subida de archivos falla
        // ("unable to create a temporary file"): certificados, fotos de avance, adjuntos.
        ServeCommand::$passthroughVariables = array_values(array_unique([
            ...ServeCommand::$passthroughVariables, 'TEMP', 'TMP', 'TMPDIR',
        ]));
    }

    public function boot(): void
    {
        // Mientras se desarrolla, avisa si se intenta guardar un campo que no
        // está en $fillable (en vez de ignorarlo sin decir nada).
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Fechas en español: "martes, 27 de noviembre", "27 nov 2026"
        \Illuminate\Support\Carbon::setLocale(config('app.locale'));

        // Las URL de fotos y archivos (Storage::url) usan la misma dirección por la
        // que llegó la petición, no la fija de APP_URL. Así el celular, que entra por
        // la IP del PC (http://192.168.x.x:8000), recibe enlaces que sí puede abrir;
        // con 127.0.0.1 o localhost el celular se buscaría a sí mismo.
        if (! $this->app->runningInConsole()) {
            $raiz = $this->app['request']->getSchemeAndHttpHost();
            config(['filesystems.disks.public.url' => $raiz . '/storage']);
        }

        // El super admin puede VER cualquier registro (para soporte y auditoría),
        // pero no actuar en nombre de nadie: las demás acciones siguen la Policy.
        Gate::before(function (Usuario $usuario, string $accion) {
            if ($accion === 'view' && $usuario->tieneRol(Rol::SUPER_ADMIN)) {
                return true;
            }

            return null;   // null = "que decida la Policy"
        });
    }
}
