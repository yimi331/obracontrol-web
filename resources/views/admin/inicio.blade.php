@extends('layouts.app')
@section('titulo', 'Panel del super admin')

@section('contenido')
  @php
    $totalUsuarios = $usuariosPorRol->sum('usuarios_count');
    $maxObras = max(1, $obrasPorEstado->max() ?? 1);
    $maxUsuarios = max(1, $usuariosPorRol->max('usuarios_count') ?? 1);
    $nombresObra = ['EN_EJECUCION' => 'En ejecución', 'FINALIZADA_LIDER' => 'Terminada por el líder', 'APROBADA_ENTIDAD' => 'Aprobada por la entidad', 'APROBADA_CLIENTE' => 'Recibida por el cliente', 'CERRADA' => 'Cerrada'];
  @endphp

  <x-encabezado sobretitulo="Administración" titulo="Panel del super admin" subtitulo="Estado general de la plataforma: entidades, usuarios, obras y procesos automáticos." />

  @if ($entidadesPendientes)
    <div class="nota nota--amarilla" style="margin-bottom:22px">
      <x-icono nombre="escudo" />
      <div style="flex:1" class="lista__fila">
        <span><strong>{{ $entidadesPendientes }} entidad(es) esperando verificación.</strong> No pueden recibir solicitudes hasta que las revises.</span>
        <a href="{{ route('admin.entidades.index') }}" class="boton boton--oscuro boton--pequeno">Revisar</a>
      </div>
    </div>
  @endif

  <section class="indicadores">
    <article class="indicador indicador--destacado">
      <p class="indicador__titulo"><x-icono nombre="entidad" /> Por verificar</p>
      <p class="indicador__numero">{{ $entidadesPendientes }}</p>
      <p class="indicador__detalle">Entidades en revisión</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="usuarios" /> Usuarios</p>
      <p class="indicador__numero">{{ $totalUsuarios }}</p>
      <p class="indicador__detalle">En {{ $usuariosPorRol->count() }} roles</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="obra" /> Obras</p>
      <p class="indicador__numero">{{ $obrasPorEstado->sum() }}</p>
      <p class="indicador__detalle">{{ $obrasPorEstado['EN_EJECUCION'] ?? 0 }} en ejecución</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="reloj" /> Procesos con error</p>
      <p class="indicador__numero">{{ $procesos->where('resultado', 'ERROR')->count() }}</p>
      <p class="indicador__detalle">En la última ejecución</p>
    </article>
  </section>

  <div class="grilla-2 seccion">
    <section class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Usuarios por rol</h3><a href="{{ route('admin.usuarios.index') }}" class="enlace-flecha">Ver usuarios →</a></div>
      <div class="tarjeta__cuerpo barras">
        @foreach ($usuariosPorRol as $rol)
          <div class="barra__fila">
            <span>{{ ucwords(strtolower(str_replace('_', ' ', $rol->nombre_rol))) }}</span>
            <div class="barra__pista"><div class="barra__relleno" style="width:{{ $rol->usuarios_count / $maxUsuarios * 100 }}%"></div></div>
            <strong class="num">{{ $rol->usuarios_count }}</strong>
          </div>
        @endforeach
      </div>
    </section>
    <section class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Obras por estado</h3></div>
      <div class="tarjeta__cuerpo barras">
        @forelse ($obrasPorEstado as $estado => $total)
          <div class="barra__fila">
            <span>{{ $nombresObra[$estado] ?? $estado }}</span>
            <div class="barra__pista"><div class="barra__relleno barra__relleno--amarillo" style="width:{{ $total / $maxObras * 100 }}%"></div></div>
            <strong class="num">{{ $total }}</strong>
          </div>
        @empty
          <x-vacio icono="obra" titulo="Sin obras todavía" />
        @endforelse
      </div>
    </section>
  </div>

  <section class="tarjeta tabla-contenedor">
    <div class="tarjeta__cabecera"><h3>Procesos nocturnos · última ejecución</h3><a href="{{ route('admin.bitacora.index') }}" class="enlace-flecha">Ir a procesos →</a></div>
    @if ($procesos->isEmpty())
      <x-vacio icono="reloj" titulo="Todavía no ha corrido ningún proceso" texto="Corren solos cada noche. También puedes ejecutarlos a mano.">
        <a href="{{ route('admin.bitacora.index') }}" class="boton boton--secundario boton--pequeno">Ejecutar a mano</a>
      </x-vacio>
    @else
      <table class="tabla">
        <thead><tr><th>Proceso</th><th>Resultado</th><th>Fecha</th><th>Mensaje</th></tr></thead>
        <tbody>
          @foreach ($procesos as $proceso)
            <tr>
              <td><code>{{ $proceso->proceso }}</code></td>
              <td><x-estado tipo="proceso" :valor="$proceso->resultado" /></td>
              <td class="texto-suave">{{ $proceso->fecha_inicio->translatedFormat('j M Y, g:i a') }}</td>
              <td class="texto-pequeno">{{ $proceso->mensaje }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </section>
@endsection
