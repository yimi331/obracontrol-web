@extends('layouts.app')
@section('titulo', 'Mis solicitudes')

@section('contenido')
  <x-encabezado titulo="Mis solicitudes" subtitulo="Describe tu obra y envíala a una o varias entidades para recibir cotizaciones.">
    <a href="{{ route('cliente.solicitudes.create') }}" class="boton boton--principal"><x-icono nombre="mas" /> Nueva solicitud</a>
  </x-encabezado>

  <div class="tarjeta tabla-contenedor">
    @if ($solicitudes->isEmpty())
      <x-vacio icono="solicitud" titulo="Todavía no tienes solicitudes" texto="Crea la primera para empezar a recibir cotizaciones.">
        <a href="{{ route('cliente.solicitudes.create') }}" class="boton boton--principal" style="margin-top:8px">Crear solicitud</a>
      </x-vacio>
    @else
      <table class="tabla">
        <thead><tr><th>Código</th><th>Tipo de obra</th><th>Presupuesto</th><th>Enviada a</th><th>Fecha</th><th>Estado</th></tr></thead>
        <tbody>
          @foreach ($solicitudes as $solicitud)
            <tr>
              <td class="codigo">SOL-{{ $solicitud->id_solicitud }}</td>
              <td><a class="fuerte" href="{{ route('cliente.solicitudes.show', $solicitud) }}">{{ $solicitud->tipo_obra }}</a></td>
              <td class="monto">$ {{ number_format($solicitud->presupuesto_estimado, 0, ',', '.') }}</td>
              <td class="texto-suave">{{ $solicitud->envios_count }} entidad(es)</td>
              <td class="texto-suave">{{ $solicitud->fecha_creacion->translatedFormat('j M Y') }}</td>
              <td><x-estado tipo="solicitud" :valor="$solicitud->estado_actual" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
