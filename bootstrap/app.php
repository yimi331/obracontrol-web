<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Túnel (Cloudflare): confía en sus encabezados para saber que se entró por https
        $middleware->trustProxies(at: '*');

        // Nombre corto para usar en las rutas: ->middleware('rol:CLIENTE')
        $middleware->alias([
            'rol'                => \App\Http\Middleware\VerificarRol::class,
            'cuenta.completa'    => \App\Http\Middleware\CuentaCompleta::class,
            'entidad.verificada' => \App\Http\Middleware\EntidadVerificada::class,
            // App móvil: igual que cuenta.completa, pero responde JSON
            'cuenta.completa.api' => \App\Http\Middleware\CuentaCompletaApi::class,
        ]);

        // Quien no ha iniciado sesión y entra a una página protegida → al login
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Quien ya inició sesión y entra al login → a su panel según el rol
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->rutaInicio()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Errores de la base de datos → mensaje entendible para el usuario.
        // Se ejecuta solo cada vez que una consulta falla, en cualquier controlador.
        $exceptions->render(function (QueryException $e, Request $request) {
            $sqlState = $e->errorInfo[0] ?? null;   // código estándar SQL
            $codigo   = $e->errorInfo[1] ?? null;   // código propio de MySQL

            $mensaje = match (true) {
                // Reglas de negocio de los triggers y procedimientos (SIGNAL SQLSTATE '45000').
                // errorInfo[2] trae el texto exacto que escribieron en el SIGNAL.
                $sqlState === '45000' => $e->errorInfo[2],

                // Errores comunes de MySQL, traducidos
                $codigo === 1062 => 'Ese registro ya existe: hay un dato repetido.',
                $codigo === 1451 => 'No se puede eliminar porque otros registros dependen de este.',
                $codigo === 1452 => 'El registro relacionado no existe.',
                $codigo === 1048 => 'Falta un dato obligatorio.',
                $codigo === 1406 => 'Uno de los textos es demasiado largo.',
                $codigo === 3819 => 'Uno de los datos no cumple el formato o las reglas permitidas.',

                // Cualquier otro error: no se muestra al usuario (podría revelar
                // tablas o columnas). Laravel lo guarda en storage/logs/laravel.log.
                default => null,
            };

            if ($mensaje === null) {
                return null;   // null = "Laravel, manéjalo tú como siempre"
            }

            // Peticiones que esperan JSON (fetch, API): responde JSON con código 422
            if ($request->expectsJson()) {
                return response()->json(['error' => $mensaje], 422);
            }

            // Formularios normales: vuelve a la página anterior, con lo que el
            // usuario había escrito (withInput) y el mensaje en la sesión.
            return back()->withInput()->with('error', $mensaje);
        });

    })->create();
