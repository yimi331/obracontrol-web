@extends('layouts.app')
@section('titulo', $entidad->razon_social)

@section('contenido')
  <x-encabezado :titulo="$entidad->razon_social" sobretitulo="Entidad verificada"
                :volver="['texto' => 'Entidades', 'url' => route('cliente.entidades.index')]">
    <a href="{{ route('cliente.solicitudes.create') }}" class="boton boton--principal"><x-icono nombre="mas" /> Pedir una cotización</a>
  </x-encabezado>

  <div class="grilla-principal">
    <section class="tarjeta tarjeta--relleno">
      <h3 style="margin-bottom:10px">Presentación</h3>
      <p>{{ $entidad->descripcion }}</p>
    </section>
    <aside class="tarjeta tarjeta--relleno pila">
      <div>
        <p class="dato__etiqueta">Calificación</p>
        @if ($entidad->calificacion_promedio)
          <p class="dato__valor"><span class="estrellas">{{ str_repeat('★', (int) round($entidad->calificacion_promedio)) }}</span> {{ number_format($entidad->calificacion_promedio, 1, ',', '') }}/5</p>
        @else
          <p class="dato__valor texto-suave">Sin calificaciones todavía</p>
        @endif
      </div>
      <div><p class="dato__etiqueta">Trabajadores activos</p><p class="dato__valor">{{ $entidad->trabajadores_activos }}</p></div>
      <div><p class="dato__etiqueta">Teléfono</p><p class="dato__valor">{{ $entidad->telefono_contacto }}</p></div>
      <div class="nota"><x-icono nombre="info" /> Para pedirle una cotización, crea una solicitud y envíasela desde la página de la solicitud.</div>
    </aside>
  </div>
@endsection
