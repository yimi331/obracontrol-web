@extends('layouts.app')
@section('titulo', 'Entidades')

@section('contenido')
  <x-encabezado titulo="Entidades verificadas" subtitulo="Empresas revisadas por ObraControl para tu próxima obra en Bogotá." />

  <form method="GET" class="filtros">
    <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Buscar por nombre" class="control">
    <button type="submit" class="boton boton--secundario"><x-icono nombre="buscar" /> Buscar</button>
    @if ($buscar) <a href="{{ route('cliente.entidades.index') }}" class="boton boton--texto">Limpiar</a> @endif
  </form>

  @if ($entidades->isEmpty())
    <div class="tarjeta"><x-vacio icono="entidad" titulo="No encontramos entidades" texto="Prueba con otro nombre." /></div>
  @else
    <div class="grilla-2">
      @foreach ($entidades as $entidad)
        <article class="tarjeta tarjeta--relleno">
          <div class="lista__fila">
            <div class="persona">
              <span class="persona__inicial" style="width:42px;height:42px;border-radius:6px"><x-icono nombre="entidad" /></span>
              <h3>{{ $entidad->razon_social }}</h3>
            </div>
            <span class="insignia insignia--verde">Verificada</span>
          </div>
          <p class="texto-suave texto-pequeno" style="margin:14px 0">{{ \Illuminate\Support\Str::limit($entidad->descripcion, 140) }}</p>
          <p class="texto-pequeno">
            @if ($entidad->calificacion_promedio)
              <span class="estrellas">{{ str_repeat('★', (int) round($entidad->calificacion_promedio)) }}{{ str_repeat('☆', 5 - (int) round($entidad->calificacion_promedio)) }}</span>
              <strong>{{ number_format($entidad->calificacion_promedio, 1, ',', '') }}/5</strong>
            @else
              <span class="texto-suave">Sin calificaciones todavía</span>
            @endif
            · {{ $entidad->trabajadores_activos }} trabajador(es)
          </p>
          <p class="texto-pequeno" style="display:flex;gap:6px;align-items:center;margin:10px 0 16px"><x-icono nombre="telefono" style="width:15px;height:15px" /> {{ $entidad->telefono_contacto }}</p>
          <a href="{{ route('cliente.entidades.show', $entidad->id_entidad) }}" class="boton boton--secundario">Ver perfil</a>
        </article>
      @endforeach
    </div>
  @endif
@endsection
