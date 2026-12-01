<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CuentaController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarPasswordController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Cliente;
use App\Http\Controllers\Entidad;
use App\Http\Controllers\Obra;
use App\Http\Controllers\Trabajador;
use App\Http\Controllers\SeccionController;
use App\Models\Rol;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de Obra Control
|--------------------------------------------------------------------------
| Capas de seguridad de cada ruta:
|   auth               → tener la sesión iniciada
|   cuenta.completa    → haber cambiado la contraseña generada y aceptado la política
|   rol:...            → tener el rol del panel
|   entidad.verificada → (solo entidad) estar verificada por el super admin
| Y dentro del controlador, la Policy revisa que el registro sea de quien lo pide.
|
| Para ver todas las rutas: php artisan route:list
*/

// Página pública: quiénes somos, cómo funciona y accesos a login/registro
Route::get('/', \App\Http\Controllers\InicioPublicoController::class)->name('inicio');

// Páginas legales públicas (las pide Google para el "Iniciar sesión con Google")
Route::view('/privacidad', 'publico.legal', ['tipo' => 'privacidad'])->name('privacidad');
Route::view('/terminos', 'publico.legal', ['tipo' => 'terminos'])->name('terminos');

/* ---------- Sin sesión: login y registro ---------- */

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro/cliente', [RegistroController::class, 'storeCliente'])->name('registro.cliente');
    Route::post('/registro/entidad', [RegistroController::class, 'storeEntidad'])->name('registro.entidad');

    // Continuar con Google (solo funciona si GOOGLE_CLIENT_ID está en el .env)
    Route::middleware('throttle:20,1')->group(function () {
        Route::get('/auth/google', [GoogleController::class, 'redirigir'])->name('google.redirigir');
        Route::get('/auth/google/callback', [GoogleController::class, 'volver'])->name('google.callback');
        Route::get('/registro/google', [GoogleController::class, 'create'])->name('registro.google');
        Route::post('/registro/google', [GoogleController::class, 'store'])->name('registro.google.store');
    });

    // ¿Olvidaste tu contraseña? (los nombres password.* son los que usa Laravel)
    Route::get('/olvide-password', [RecuperarPasswordController::class, 'create'])->name('password.request');
    Route::post('/olvide-password', [RecuperarPasswordController::class, 'enviarEnlace'])
        ->middleware('throttle:6,1')->name('password.email');
    Route::get('/restablecer-password/{token}', [RecuperarPasswordController::class, 'edit'])->name('password.reset');
    // Sin throttle propio: el token (64 caracteres, vence en 60 min, un solo uso) ya lo protege,
    // y el throttle se comparte entre rutas: bloquearía a quien pidió el enlace varias veces.
    Route::post('/restablecer-password', [RecuperarPasswordController::class, 'update'])->name('password.update');
});

/* ---------- Con sesión: cerrar sesión y completar la cuenta ---------- */

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/cuenta/password', [CuentaController::class, 'editPassword'])->name('cuenta.password');
    Route::put('/cuenta/password', [CuentaController::class, 'updatePassword'])->name('cuenta.password.update');
    Route::get('/cuenta/politica', [CuentaController::class, 'editPolitica'])->name('cuenta.politica');
    Route::post('/cuenta/politica', [CuentaController::class, 'aceptarPolitica'])->name('cuenta.politica.aceptar');
});

/*
|--------------------------------------------------------------------------
| Panel del CLIENTE  (/cliente)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'cuenta.completa', 'rol:' . Rol::CLIENTE])
    ->prefix('cliente')->name('cliente.')
    ->group(function () {
        Route::get('/', Cliente\InicioController::class)->name('inicio');
        Route::get('/obras', [SeccionController::class, 'obras'])->name('obras');
        Route::get('/cotizaciones', [SeccionController::class, 'cotizaciones'])->name('mis-cotizaciones');
        Route::get('/novedades', [SeccionController::class, 'novedades'])->name('novedades');
        Route::get('/resenas', [SeccionController::class, 'resenas'])->name('resenas');
        Route::get('/ayuda', [SeccionController::class, 'ayuda'])->name('ayuda');

        Route::get('/perfil', [Cliente\PerfilController::class, 'edit'])->name('perfil.edit');
        Route::put('/perfil', [Cliente\PerfilController::class, 'update'])->name('perfil.update');

        Route::get('/entidades', [Cliente\EntidadController::class, 'index'])->name('entidades.index');
        Route::get('/entidades/{id}', [Cliente\EntidadController::class, 'show'])->whereNumber('id')->name('entidades.show');

        Route::resource('solicitudes', Cliente\SolicitudController::class)->parameters(['solicitudes' => 'solicitud']);
        Route::post('/solicitudes/{solicitud}/enviar', [Cliente\SolicitudController::class, 'enviar'])->name('solicitudes.enviar');
        Route::post('/solicitudes/{solicitud}/adjuntos', [Cliente\AdjuntoSolicitudController::class, 'store'])->name('adjuntos.store');
        Route::delete('/adjuntos/{adjunto}', [Cliente\AdjuntoSolicitudController::class, 'destroy'])->name('adjuntos.destroy');

        Route::get('/cotizaciones/{cotizacion}', [Cliente\CotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::post('/cotizaciones/{cotizacion}/aceptar', [Cliente\CotizacionController::class, 'aceptar'])->name('cotizaciones.aceptar');
        Route::post('/cotizaciones/{cotizacion}/rechazar', [Cliente\CotizacionController::class, 'rechazar'])->name('cotizaciones.rechazar');
    });

/*
|--------------------------------------------------------------------------
| Panel de la ENTIDAD  (/entidad)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'cuenta.completa', 'rol:' . Rol::ADMIN_ENTIDAD])
    ->prefix('entidad')->name('entidad.')
    ->group(function () {
        Route::get('/', Entidad\InicioController::class)->name('inicio');

        // El perfil se puede usar aunque la entidad no esté verificada
        Route::get('/perfil', [Entidad\PerfilController::class, 'edit'])->name('perfil.edit');
        Route::put('/perfil', [Entidad\PerfilController::class, 'update'])->name('perfil.update');
        Route::post('/perfil/verificacion', [Entidad\PerfilController::class, 'enviarVerificacion'])->name('perfil.verificacion');

        Route::get('/ayuda', [SeccionController::class, 'ayuda'])->name('ayuda');

        // Lo demás exige estar verificada
        Route::middleware('entidad.verificada')->group(function () {
            Route::get('/mis-cotizaciones', [SeccionController::class, 'cotizaciones'])->name('mis-cotizaciones');
            Route::get('/novedades', [SeccionController::class, 'novedades'])->name('novedades');
            Route::get('/resenas', [SeccionController::class, 'resenas'])->name('resenas');
            Route::get('/reportes', [SeccionController::class, 'reportes'])->name('reportes');
            Route::resource('trabajadores', Entidad\TrabajadorController::class)
                ->except(['show', 'destroy'])->parameters(['trabajadores' => 'trabajador']);
            Route::post('/trabajadores/{trabajador}/retirar', [Entidad\TrabajadorController::class, 'retirar'])->name('trabajadores.retirar');

            Route::get('/solicitudes', [Entidad\SolicitudRecibidaController::class, 'index'])->name('solicitudes.index');
            Route::get('/solicitudes/{envio}', [Entidad\SolicitudRecibidaController::class, 'show'])->name('solicitudes.show');
            Route::post('/solicitudes/{envio}/aprobar', [Entidad\SolicitudRecibidaController::class, 'aprobar'])->name('solicitudes.aprobar');
            Route::post('/solicitudes/{envio}/rechazar', [Entidad\SolicitudRecibidaController::class, 'rechazar'])->name('solicitudes.rechazar');

            Route::get('/solicitudes/{envio}/cotizacion', [Entidad\CotizacionController::class, 'create'])->name('cotizaciones.create');
            Route::post('/solicitudes/{envio}/cotizacion', [Entidad\CotizacionController::class, 'store'])->name('cotizaciones.store');

            Route::get('/obras', [Entidad\ObraController::class, 'index'])->name('obras.index');
            Route::get('/cotizaciones/{cotizacion}/obra', [Entidad\ObraController::class, 'create'])->name('obras.create');
            Route::post('/cotizaciones/{cotizacion}/obra', [Entidad\ObraController::class, 'store'])->name('obras.store');
        });
    });

/*
|--------------------------------------------------------------------------
| Panel del TRABAJADOR  (/trabajador)
|--------------------------------------------------------------------------
| Todos los trabajadores entran con el rol TRABAJADOR. El cargo de líder
| depende de cada obra (t_obra.id_lider) y lo revisa la ObraPolicy.
*/
Route::middleware(['auth', 'cuenta.completa', 'rol:' . Rol::TRABAJADOR . ',' . Rol::LIDER_OBRA])
    ->prefix('trabajador')->name('trabajador.')
    ->group(function () {
        Route::get('/', Trabajador\InicioController::class)->name('inicio');
        Route::get('/obras', [SeccionController::class, 'obras'])->name('obras');
        Route::get('/novedades', [SeccionController::class, 'novedades'])->name('novedades');
        Route::get('/resenas', [SeccionController::class, 'resenas'])->name('resenas');
        Route::get('/perfil', [SeccionController::class, 'perfilTrabajador'])->name('perfil');
        Route::get('/ayuda', [SeccionController::class, 'ayuda'])->name('ayuda');
    });

/*
|--------------------------------------------------------------------------
| OBRAS: rutas compartidas  (/obras/...)
|--------------------------------------------------------------------------
| Las usan el cliente, la entidad, el líder y los trabajadores. No se limitan
| por rol: la ObraPolicy decide según el cargo de cada uno en ESA obra.
*/
Route::middleware(['auth', 'cuenta.completa'])->group(function () {
    Route::get('/obras/{obra}', [Obra\ObraController::class, 'show'])->name('obras.show');

    Route::post('/obras/{obra}/finalizar', [Obra\EstadoObraController::class, 'finalizar'])->name('obras.finalizar');
    Route::post('/obras/{obra}/aprobar-entidad', [Obra\EstadoObraController::class, 'aprobarComoEntidad'])->name('obras.aprobar-entidad');
    Route::post('/obras/{obra}/aprobar-cliente', [Obra\EstadoObraController::class, 'aprobarComoCliente'])->name('obras.aprobar-cliente');
    Route::post('/obras/{obra}/cerrar', [Obra\EstadoObraController::class, 'cerrar'])->name('obras.cerrar');

    Route::post('/obras/{obra}/cronogramas', [Obra\CronogramaController::class, 'store'])->name('cronogramas.store');
    Route::get('/cronogramas/{cronograma}/editar', [Obra\CronogramaController::class, 'edit'])->name('cronogramas.edit');
    Route::post('/cronogramas/{cronograma}/publicar', [Obra\CronogramaController::class, 'publicar'])->name('cronogramas.publicar');
    Route::delete('/cronogramas/{cronograma}', [Obra\CronogramaController::class, 'destroy'])->name('cronogramas.destroy');

    Route::post('/cronogramas/{cronograma}/actividades', [Obra\ActividadController::class, 'store'])->name('actividades.store');
    Route::put('/actividades/{actividad}', [Obra\ActividadController::class, 'update'])->name('actividades.update');
    Route::delete('/actividades/{actividad}', [Obra\ActividadController::class, 'destroy'])->name('actividades.destroy');
    Route::post('/actividades/{actividad}/trabajadores', [Obra\ActividadController::class, 'asignar'])->name('actividades.asignar');
    Route::delete('/actividades/{actividad}/trabajadores/{trabajador}', [Obra\ActividadController::class, 'quitar'])->name('actividades.quitar');
    Route::post('/actividades/{actividad}/completar', [Obra\ActividadController::class, 'completar'])->name('actividades.completar');

    Route::post('/actividades/{actividad}/avances', [Obra\AvanceController::class, 'store'])->name('avances.store');

    Route::post('/obras/{obra}/novedades', [Obra\NovedadController::class, 'store'])->name('novedades.store');
    Route::post('/novedades/{novedad}/decision-entidad', [Obra\NovedadController::class, 'decidirComoEntidad'])->name('novedades.decision-entidad');
    Route::post('/novedades/{novedad}/decision-cliente', [Obra\NovedadController::class, 'decidirComoCliente'])->name('novedades.decision-cliente');
    Route::post('/novedades/{novedad}/cerrar', [Obra\NovedadController::class, 'cerrar'])->name('novedades.cerrar');

    Route::post('/obras/{obra}/resena', [Obra\ResenaController::class, 'store'])->name('resenas.store');
});

/*
|--------------------------------------------------------------------------
| Panel del SUPER ADMIN  (/admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'cuenta.completa', 'rol:' . Rol::SUPER_ADMIN])
    ->prefix('admin')->name('admin.')
    ->group(function () {
        Route::get('/', Admin\InicioController::class)->name('inicio');
        Route::get('/obras', [SeccionController::class, 'obras'])->name('obras');
        Route::get('/solicitudes', [SeccionController::class, 'solicitudes'])->name('solicitudes');
        Route::get('/resenas', [SeccionController::class, 'resenas'])->name('resenas');
        Route::get('/reportes', [SeccionController::class, 'reportes'])->name('reportes');
        Route::get('/ayuda', [SeccionController::class, 'ayuda'])->name('ayuda');

        Route::get('/entidades', [Admin\EntidadController::class, 'index'])->name('entidades.index');
        Route::get('/entidades/{entidad}', [Admin\EntidadController::class, 'show'])->name('entidades.show');
        Route::post('/entidades/{entidad}/verificar', [Admin\EntidadController::class, 'verificar'])->name('entidades.verificar');
        Route::post('/entidades/{entidad}/rechazar', [Admin\EntidadController::class, 'rechazar'])->name('entidades.rechazar');

        Route::get('/usuarios', [Admin\UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios/{usuario}/suspender', [Admin\UsuarioController::class, 'suspender'])->name('usuarios.suspender');
        Route::post('/usuarios/{usuario}/activar', [Admin\UsuarioController::class, 'activar'])->name('usuarios.activar');

        // Catálogos (CRUD genérico). {id} porque algunos tienen llave de texto.
        Route::resource('materiales', Admin\MaterialController::class)->except('show')->parameters(['materiales' => 'id']);
        Route::resource('tipos-novedad', Admin\TipoNovedadController::class)->except('show')->parameters(['tipos-novedad' => 'id']);
        Route::resource('tipos-evidencia', Admin\TipoEvidenciaController::class)->only(['index', 'edit', 'update'])->parameters(['tipos-evidencia' => 'id']);
        Route::resource('parametros', Admin\ParametroController::class)->only(['index', 'edit', 'update'])->parameters(['parametros' => 'id']);

        Route::get('/bitacora', [Admin\BitacoraController::class, 'index'])->name('bitacora.index');
        Route::post('/bitacora/ejecutar', [Admin\BitacoraController::class, 'ejecutar'])->name('bitacora.ejecutar');
    });
