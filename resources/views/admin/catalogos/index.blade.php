{{-- Listado GENÉRICO de los catálogos (lo usa CrudController). Las columnas salen de $campos. --}}
@extends('layouts.app')
@section('titulo', $titulo)

@section('contenido')
  <x-encabezado sobretitulo="Catálogos" :titulo="$titulo" subtitulo="Si un registro ya se usa en otras partes no se puede eliminar: desactívalo.">
    @if (in_array('create', $acciones))
      <a href="{{ route("$ruta.create") }}" class="boton boton--principal"><x-icono nombre="mas" /> Agregar</a>
    @endif
  </x-encabezado>

  <div class="tarjeta tabla-contenedor">
    @if ($registros->isEmpty())
      <x-vacio icono="etiqueta" titulo="Este catálogo está vacío" />
    @else
      <table class="tabla">
        <thead><tr>
          @foreach ($campos as $campo) <th @class(['num' => ($campo['tipo'] ?? 'text') === 'number'])>{{ $campo['etiqueta'] }}</th> @endforeach
          <th></th>
        </tr></thead>
        <tbody>
          @foreach ($registros as $registro)
            <tr>
              @foreach ($campos as $nombre => $campo)
                @php $tipo = $campo['tipo'] ?? 'text'; @endphp
                <td @class(['num' => $tipo === 'number', 'fuerte' => $loop->first])>
                  @if ($tipo === 'checkbox')
                    @if ($registro->$nombre) <span class="insignia insignia--verde">Sí</span> @else <span class="insignia insignia--gris">No</span> @endif
                  @elseif ($tipo === 'select')
                    @if (in_array($registro->$nombre, ['ACTIVO', 'INACTIVO'])) <x-estado tipo="material" :valor="$registro->$nombre" />
                    @else {{ $campo['opciones'][$registro->$nombre] ?? $registro->$nombre }} @endif
                  @else
                    {{ $registro->$nombre }}
                  @endif
                </td>
              @endforeach
              <td class="acciones">
                <a href="{{ route("$ruta.edit", $registro->getKey()) }}" class="boton boton--secundario boton--pequeno"><x-icono nombre="lapiz" /> Editar</a>
                @if (in_array('delete', $acciones))
                  <form action="{{ route("$ruta.destroy", $registro->getKey()) }}" method="POST" class="en-linea" onsubmit="return confirm('¿Eliminar este registro?')">
                    @csrf @method('DELETE') <button class="boton boton--texto boton--pequeno" title="Eliminar"><x-icono nombre="basura" /></button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
