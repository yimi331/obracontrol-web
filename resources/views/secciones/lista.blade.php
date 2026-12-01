{{-- Tabla genérica de las secciones del menú (SeccionController). --}}
@extends('layouts.app')
@section('titulo', $titulo)

@section('contenido')
  <x-encabezado :titulo="$titulo" :subtitulo="$subtitulo" />

  @isset($indicadores)
    <div class="indicadores">
      @foreach ($indicadores as [$nombre, $numero, $icono])
        <div class="indicador">
          <div class="indicador__titulo"><x-icono :nombre="$icono" /> {{ $nombre }}</div>
          <div class="indicador__numero">{{ $numero }}</div>
        </div>
      @endforeach
    </div>
  @endisset

  @isset($tituloTabla) <h2 style="margin:0 0 12px;font-size:17px">{{ $tituloTabla }}</h2> @endisset

  <div class="tarjeta tabla-contenedor">
    @if (collect($filas)->isEmpty())
      <x-vacio :icono="$vacio[0]" :titulo="$vacio[1]" :texto="$vacio[2] ?? null" />
    @else
      <table class="tabla">
        <thead><tr>@foreach ($columnas as $columna) <th>{{ $columna }}</th> @endforeach</tr></thead>
        <tbody>
          @foreach ($filas as $fila)
            <tr>
              @foreach ($fila as $celda)
                <td>
                  @if (! is_array($celda))
                    {{ $celda }}
                  @elseif (isset($celda['estado']))
                    <x-estado :tipo="$celda['estado'][0]" :valor="$celda['estado'][1]" />
                  @else
                    @isset($celda['url'])
                      <a class="fuerte" href="{{ $celda['url'] }}">{{ $celda['texto'] }}</a>
                    @else
                      <span class="fuerte">{{ $celda['texto'] }}</span>
                    @endisset
                    @isset($celda['detalle']) <br><span class="texto-mini">{{ $celda['detalle'] }}</span> @endisset
                  @endif
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
