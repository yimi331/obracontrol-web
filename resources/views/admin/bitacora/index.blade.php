@extends('layouts.app')
@section('titulo', 'Procesos automáticos')

@section('contenido')
  <x-encabezado sobretitulo="Sistema" titulo="Procesos automáticos"
                subtitulo="Corren solos cada noche entre las 00:05 y las 00:15. Puedes ejecutarlos a mano para probar." />

  <section class="grilla-3 seccion">
    @foreach ($procesos as $clave => $descripcion)
      @php
        // En la bitácora los procesos se guardan en mayúsculas: EXPIRAR_SOLICITUDES, ACTUALIZAR_AVANCE, PUBLICAR_AVANCES
        $clave_bitacora = ['expirar' => 'EXPIRAR', 'avance' => 'ACTUALIZAR_AVANCE', 'publicar' => 'PUBLICAR'][$clave] ?? strtoupper($clave);
        $ultimo = $ultimos->first(fn ($f) => str_contains(strtoupper($f->proceso), $clave_bitacora));
      @endphp
      <article class="tarjeta tarjeta--relleno pila pila--sm">
        <div class="lista__fila">
          <x-icono :nombre="['expirar' => 'reloj', 'avance' => 'cronograma', 'publicar' => 'campana'][$clave] ?? 'ajustes'" style="width:22px;height:22px" />
          @if ($ultimo) <x-estado tipo="proceso" :valor="$ultimo->resultado" /> @endif
        </div>
        <h3>{{ $descripcion }}</h3>
        <p class="texto-mini">{{ $ultimo ? 'Última vez: ' . $ultimo->fecha_inicio->translatedFormat('j M, g:i a') : 'Sin ejecuciones' }}</p>
        <form action="{{ route('admin.bitacora.ejecutar') }}" method="POST">
          @csrf <input type="hidden" name="proceso" value="{{ $clave }}">
          <button class="boton boton--secundario boton--pequeno"><x-icono nombre="play" /> Ejecutar ahora</button>
        </form>
      </article>
    @endforeach
  </section>

  <section class="tarjeta tabla-contenedor seccion">
    <div class="tarjeta__cabecera"><h3>Última ejecución de cada proceso</h3></div>
    @if ($ultimos->isEmpty())
      <x-vacio icono="reloj" titulo="Sin ejecuciones" />
    @else
      <table class="tabla">
        <thead><tr><th>Proceso</th><th>Resultado</th><th>Inicio</th><th class="num">Filas</th><th>Mensaje</th></tr></thead>
        <tbody>
          @foreach ($ultimos as $fila)
            <tr><td><code>{{ $fila->proceso }}</code></td><td><x-estado tipo="proceso" :valor="$fila->resultado" /></td><td class="texto-suave">{{ $fila->fecha_inicio->translatedFormat('j M Y, g:i:s a') }}</td><td class="num">{{ $fila->filas_afectadas }}</td><td class="texto-pequeno">{{ $fila->mensaje }}</td></tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </section>

  <section class="tarjeta tabla-contenedor">
    <div class="tarjeta__cabecera"><h3>Historial</h3><span class="texto-mini">Últimas 50 ejecuciones</span></div>
    @if ($historial->isEmpty())
      <x-vacio icono="reloj" titulo="El historial está vacío" />
    @else
      <table class="tabla">
        <thead><tr><th>Proceso</th><th>Resultado</th><th>Inicio</th><th class="num">Filas</th><th>Mensaje</th></tr></thead>
        <tbody>
          @foreach ($historial as $fila)
            <tr><td><code>{{ $fila->proceso }}</code></td><td><x-estado tipo="proceso" :valor="$fila->resultado" /></td><td class="texto-suave">{{ $fila->fecha_inicio->translatedFormat('j M Y, g:i:s a') }}</td><td class="num">{{ $fila->filas_afectadas }}</td><td class="texto-pequeno">{{ $fila->mensaje }}</td></tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </section>
@endsection
