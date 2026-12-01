<?php

use App\Http\Controllers\Api\AdminEntidadController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\ObraController;
use App\Http\Controllers\Api\ResenaController;
use App\Http\Controllers\Api\SolicitudController;
use App\Models\Rol;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de la app móvil  —  prefijo /api/v1
|--------------------------------------------------------------------------
| Usa la misma base de datos, los mismos modelos y las mismas Policies que
| la web. Seguridad, en orden (igual que la web):
|   1. auth:sanctum         token de la app (Authorization: Bearer ...)
|   2. cuenta.completa.api  cambió la contraseña generada y aceptó la política
|   3. rol:...              rol de la cuenta
|   4. Policy               que el registro sea de quien lo pide
|   5. Base de datos        CHECK, triggers y procedimientos
| Ver la lista con: php artisan route:list --path=api
*/

Route::prefix('v1')->group(function () {

    // ---------- Públicas ----------
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::post('auth/registro-cliente', [AuthController::class, 'registroCliente'])->middleware('throttle:10,1');
    Route::post('auth/registro-entidad', [AuthController::class, 'registroEntidad'])->middleware('throttle:10,1');
    Route::post('auth/olvide-password', [AuthController::class, 'olvidePassword'])->middleware('throttle:6,1');
    Route::post('auth/google', [AuthController::class, 'google'])->middleware('throttle:20,1');
    Route::post('auth/google-registro', [AuthController::class, 'googleRegistro'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {

        // ---------- Cuenta (sin exigir cuenta completa) ----------
        Route::get('me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::put('cuenta/password', [AuthController::class, 'cambiarPassword']);
        Route::post('cuenta/politica', [AuthController::class, 'aceptarPolitica']);

        Route::middleware('cuenta.completa.api')->group(function () {

            Route::put('cuenta/perfil', [AuthController::class, 'actualizarPerfil']);
            Route::get('catalogos/tipos-novedad', [CatalogoController::class, 'tiposNovedad']);
            Route::get('notificaciones', [NotificacionController::class, 'index']);
            Route::get('resenas', [ResenaController::class, 'index']);

            // ---------- Obras (cliente, líder y trabajadores) ----------
            Route::get('obras', [ObraController::class, 'index']);
            Route::get('obras/{obra}', [ObraController::class, 'show']);
            Route::post('obras/{obra}/finalizar', [ObraController::class, 'finalizar']);
            Route::post('obras/{obra}/aprobar-cliente', [ObraController::class, 'aprobarCliente']);
            Route::post('obras/{obra}/resena', [ObraController::class, 'resena']);
            Route::post('obras/{obra}/novedades', [ObraController::class, 'registrarNovedad']);
            Route::post('actividades/{actividad}/avances', [ObraController::class, 'registrarAvance']);
            Route::post('actividades/{actividad}/completar', [ObraController::class, 'completarActividad']);
            Route::post('novedades/{novedad}/decision-cliente', [ObraController::class, 'decidirNovedadCliente']);
            Route::post('novedades/{novedad}/cerrar', [ObraController::class, 'cerrarNovedad']);

            // ---------- Trabajador ----------
            Route::get('trabajador/actividades', [ObraController::class, 'misActividades'])
                ->middleware('rol:' . Rol::TRABAJADOR . ',' . Rol::LIDER_OBRA);

            // ---------- Super admin: verificar empresas ----------
            Route::middleware('rol:' . Rol::SUPER_ADMIN)->prefix('admin')->group(function () {
                Route::get('entidades', [AdminEntidadController::class, 'index']);
                Route::post('entidades/{entidad}/verificar', [AdminEntidadController::class, 'verificar']);
                Route::post('entidades/{entidad}/rechazar', [AdminEntidadController::class, 'rechazar']);
            });

            // ---------- Cliente ----------
            Route::middleware('rol:' . Rol::CLIENTE)->group(function () {
                Route::get('entidades', [CatalogoController::class, 'entidades']);
                Route::get('entidades/{id}', [CatalogoController::class, 'entidad'])->whereNumber('id');
                Route::get('solicitudes', [SolicitudController::class, 'index']);
                Route::post('solicitudes', [SolicitudController::class, 'store']);
                Route::get('solicitudes/{solicitud}', [SolicitudController::class, 'show']);
                Route::post('solicitudes/{solicitud}/adjuntos', [SolicitudController::class, 'adjuntar']);
                Route::post('solicitudes/{solicitud}/enviar', [SolicitudController::class, 'enviar']);
                Route::get('cotizaciones/{cotizacion}', [SolicitudController::class, 'cotizacion']);
                Route::post('cotizaciones/{cotizacion}/aceptar', [SolicitudController::class, 'aceptar']);
                Route::post('cotizaciones/{cotizacion}/rechazar', [SolicitudController::class, 'rechazar']);
            });
        });
    });
});
