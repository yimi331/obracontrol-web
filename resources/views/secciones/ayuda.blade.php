@extends('layouts.app')
@section('titulo', 'Ayuda')

@section('contenido')
  <x-encabezado titulo="Ayuda" subtitulo="Respuestas a las dudas más comunes." />

  @foreach ($preguntas as [$pregunta, $respuesta])
    <details class="tarjeta tarjeta--relleno" style="margin-bottom:10px" @if ($loop->first) open @endif>
      <summary class="fuerte" style="cursor:pointer">{{ $pregunta }}</summary>
      <p class="texto-suave" style="margin:10px 0 0">{{ $respuesta }}</p>
    </details>
  @endforeach
@endsection
