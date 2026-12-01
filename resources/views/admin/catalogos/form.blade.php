{{-- Formulario GENÉRICO de los catálogos (lo usa CrudController). Los campos salen de $campos. --}}
@extends('layouts.app')
@section('titulo', ($registro->exists ? 'Editar — ' : 'Agregar — ') . $titulo)

@section('contenido')
  <x-encabezado :sobretitulo="$titulo" :titulo="$registro->exists ? 'Editar registro' : 'Agregar registro'"
                :volver="['texto' => $titulo, 'url' => route($ruta . '.index')]" />

  <section class="tarjeta" style="max-width:640px">
    <div class="tarjeta__cuerpo">
      <form method="POST" class="formulario"
            action="{{ $registro->exists ? route("$ruta.update", $registro->getKey()) : route("$ruta.store") }}">
        @csrf
        @if ($registro->exists) @method('PUT') @endif

        @foreach ($campos as $nombre => $campo)
          @php
            $tipo = $campo['tipo'] ?? 'text';
            $bloqueado = $registro->exists && ($campo['solo_crear'] ?? false);
            $valor = old($nombre, $registro->$nombre);
          @endphp
          @if ($tipo === 'checkbox')
            <label class="casilla"><input type="checkbox" name="{{ $nombre }}" value="1" @checked($valor)> <span>{{ $campo['etiqueta'] }}</span></label>
          @else
            <div @class(['campo', 'con-error' => $errors->has($nombre)])>
              <label for="{{ $nombre }}">{{ $campo['etiqueta'] }}</label>
              @if ($bloqueado)
                <input type="text" value="{{ $registro->$nombre }}" disabled>
                <span class="ayuda">No se puede cambiar después de creado.</span>
              @elseif ($tipo === 'select')
                <select id="{{ $nombre }}" name="{{ $nombre }}">
                  @foreach ($campo['opciones'] as $opcion => $texto)
                    <option value="{{ $opcion }}" @selected($valor == $opcion)>{{ $texto }}</option>
                  @endforeach
                </select>
              @else
                <input type="{{ $tipo === 'number' ? 'number' : 'text' }}" step="any" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ $valor }}">
              @endif
              @error($nombre) <span class="error">{{ $message }}</span> @enderror
            </div>
          @endif
        @endforeach

        <div class="grupo-botones">
          <button class="boton boton--principal">Guardar</button>
          <a href="{{ route("$ruta.index") }}" class="boton boton--texto">Cancelar</a>
        </div>
      </form>
    </div>
  </section>
@endsection
