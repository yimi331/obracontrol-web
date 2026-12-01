{{--
  Layout de todos los paneles (cliente, entidad, trabajador y super admin).
  Diseño basado en cliente.html: barra superior antracita, menú lateral y contenido.

  Cada vista lo usa así:
    @extends('layouts.app')
    @section('titulo', 'Título de la pestaña')
    @section('contenido') ... @endsection
--}}
@php
  use App\Models\Rol;

  $usuario = auth()->user();
  $rol = $usuario?->rol?->nombre_rol;

  // Nombre que se muestra arriba a la derecha
  $nombre = match ($rol) {
      Rol::CLIENTE       => $usuario->cliente?->nombre_razon_social,
      Rol::ADMIN_ENTIDAD => $usuario->entidad?->razon_social,
      Rol::SUPER_ADMIN   => 'Administrador',
      default            => $usuario?->trabajador?->nombre,
  } ?? $usuario?->correo;

  $iniciales = collect(preg_split('/\s+/', trim((string) $nombre)))->filter()->take(2)
      ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

  $nombreRol = match ($rol) {
      Rol::CLIENTE       => 'Cliente',
      Rol::ADMIN_ENTIDAD => 'Entidad',
      Rol::SUPER_ADMIN   => 'Super admin',
      default            => 'Trabajador',
  };

  // Menú de cada rol: [ruta, texto, ícono, patrón para marcar activo, contador opcional]
  $menu = match ($rol) {
      Rol::CLIENTE => [
          'Espacio cliente' => [
              ['cliente.inicio', 'Inicio', 'inicio', 'cliente.inicio'],
              ['cliente.solicitudes.index', 'Mis solicitudes', 'solicitud', 'cliente.solicitudes.*|cliente.cotizaciones.*'],
              ['cliente.entidades.index', 'Entidades', 'entidad', 'cliente.entidades.*'],
              ['cliente.perfil.edit', 'Mi perfil', 'perfil', 'cliente.perfil.*'],
          ],
          'Seguimiento' => [
              ['cliente.obras', 'Mis obras', 'obra', 'cliente.obras'],
              ['cliente.mis-cotizaciones', 'Cotizaciones', 'cotizacion', 'cliente.mis-cotizaciones'],
              ['cliente.novedades', 'Novedades', 'campana', 'cliente.novedades'],
              ['cliente.resenas', 'Mis reseñas', 'estrella', 'cliente.resenas'],
          ],
          'Soporte' => [
              ['cliente.ayuda', 'Ayuda', 'info', 'cliente.ayuda'],
          ],
      ],
      Rol::ADMIN_ENTIDAD => [
          'Espacio entidad' => [
              ['entidad.inicio', 'Inicio', 'inicio', 'entidad.inicio'],
              ['entidad.solicitudes.index', 'Solicitudes', 'solicitud', 'entidad.solicitudes.*|entidad.cotizaciones.*',
                  $usuario->entidad?->solicitudesRecibidas()->pendientes()->count()],
              ['entidad.obras.index', 'Obras', 'obra', 'entidad.obras.*|obras.*|cronogramas.*'],
              ['entidad.trabajadores.index', 'Trabajadores', 'equipo', 'entidad.trabajadores.*'],
              ['entidad.perfil.edit', 'Perfil de la entidad', 'escudo', 'entidad.perfil.*'],
          ],
          'Seguimiento' => [
              ['entidad.mis-cotizaciones', 'Cotizaciones', 'cotizacion', 'entidad.mis-cotizaciones'],
              ['entidad.novedades', 'Novedades', 'campana', 'entidad.novedades'],
              ['entidad.resenas', 'Reseñas', 'estrella', 'entidad.resenas'],
              ['entidad.reportes', 'Reportes', 'carpeta', 'entidad.reportes'],
          ],
          'Soporte' => [
              ['entidad.ayuda', 'Ayuda', 'info', 'entidad.ayuda'],
          ],
      ],
      Rol::SUPER_ADMIN => [
          'Administración' => [
              ['admin.inicio', 'Inicio', 'inicio', 'admin.inicio'],
              ['admin.entidades.index', 'Entidades', 'entidad', 'admin.entidades.*',
                  \App\Models\Entidad::pendientes()->count()],
              ['admin.usuarios.index', 'Usuarios', 'usuarios', 'admin.usuarios.*'],
          ],
          'Actividad' => [
              ['admin.solicitudes', 'Solicitudes', 'solicitud', 'admin.solicitudes'],
              ['admin.obras', 'Obras', 'obra', 'admin.obras'],
              ['admin.resenas', 'Reseñas', 'estrella', 'admin.resenas'],
              ['admin.reportes', 'Reportes', 'carpeta', 'admin.reportes'],
          ],
          'Catálogos' => [
              ['admin.materiales.index', 'Materiales', 'caja', 'admin.materiales.*'],
              ['admin.tipos-novedad.index', 'Tipos de novedad', 'etiqueta', 'admin.tipos-novedad.*'],
              ['admin.tipos-evidencia.index', 'Tipos de archivo', 'archivo', 'admin.tipos-evidencia.*'],
              ['admin.parametros.index', 'Parámetros', 'ajustes', 'admin.parametros.*'],
          ],
          'Sistema' => [
              ['admin.bitacora.index', 'Procesos nocturnos', 'reloj', 'admin.bitacora.*'],
          ],
          'Soporte' => [
              ['admin.ayuda', 'Ayuda', 'info', 'admin.ayuda'],
          ],
      ],
      default => [
          'Espacio trabajador' => [
              ['trabajador.inicio', 'Mis actividades', 'inicio', 'trabajador.inicio|obras.*|cronogramas.*'],
              ['trabajador.obras', 'Mis obras', 'obra', 'trabajador.obras'],
              ['trabajador.novedades', 'Novedades', 'campana', 'trabajador.novedades'],
              ['trabajador.resenas', 'Reseñas de mi empresa', 'estrella', 'trabajador.resenas'],
              ['trabajador.perfil', 'Mi perfil', 'perfil', 'trabajador.perfil'],
          ],
          'Soporte' => [
              ['trabajador.ayuda', 'Ayuda', 'info', 'trabajador.ayuda'],
          ],
      ],
  };
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('titulo') | ObraControl</title>
  <link rel="icon" href="{{ asset('img/logo-obra-control.png') . '?v=3' }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>

  <header class="cabecera">
    <a href="{{ $usuario ? route($usuario->rutaInicio()) : route('login') }}" class="cabecera__logo">
      <img src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="ObraControl">
      <span class="cabecera__marca">ObraControl</span>
    </a>

    @if ($usuario)
      <div class="cabecera__acciones">
        <div class="perfil">
          <span class="perfil__avatar">{{ $iniciales ?: 'OC' }}</span>
          <span class="perfil__texto">
            <span class="perfil__nombre">{{ $nombre }}</span>
            <span class="perfil__rol">{{ $nombreRol }} · {{ $usuario->correo }}</span>
          </span>
        </div>
        <a href="{{ route('cuenta.password') }}" class="cabecera__enlace" title="Cambiar contraseña">
          <x-icono nombre="llave" /><span>Contraseña</span>
        </a>
        <form action="{{ route('logout') }}" method="POST" class="en-linea">
          @csrf
          <button type="submit" class="cabecera__enlace" title="Cerrar sesión">
            <x-icono nombre="salir" /><span>Cerrar sesión</span>
          </button>
        </form>
      </div>
    @endif
  </header>

  <div class="estructura">
    <aside class="lateral">
      @foreach ($menu as $grupo => $enlaces)
        <p class="{{ $loop->first ? 'lateral__titulo' : 'lateral__grupo' }}">{{ $grupo }}</p>
        <nav class="lateral__menu" @if (! $loop->last) style="border-bottom:0;padding-bottom:4px" @endif>
          @foreach ($enlaces as $enlace)
            @php [$ruta, $texto, $icono, $patron] = $enlace; $contador = $enlace[4] ?? 0; @endphp
            <a href="{{ route($ruta) }}" @class(['lateral__enlace', 'activo' => request()->routeIs(...explode('|', $patron))])>
              <x-icono :nombre="$icono" />
              {{ $texto }}
              @if ($contador) <span class="lateral__contador">{{ $contador }}</span> @endif
            </a>
          @endforeach
        </nav>
      @endforeach

      <div class="lateral__pie">
        Bogotá, Colombia<br>
        Todos los valores en COP
      </div>
    </aside>

    <main class="contenido">
      <x-alerta />

      @if ($errors->any())
        <div class="alerta alerta-error" role="alert">
          <x-icono nombre="alerta" />
          <div>
            <strong>Revisa estos datos:</strong>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @yield('contenido')

      <footer class="pie">
        © {{ date('Y') }} ObraControl · Bogotá, Colombia
      </footer>
    </main>
  </div>

</body>
</html>
