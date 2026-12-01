@extends('layouts.app')
@section('titulo', 'Solicitudes recibidas')

@section('contenido')
  <x-encabezado titulo="Solicitudes recibidas" subtitulo="Acepta las que quieras cotizar antes de la fecha límite; si no, expiran solas." />

  <nav class="pestanas">
    @foreach (['' => 'Todas', 'PENDIENTE' => 'Por responder', 'APROBADA' => 'En cotización', 'RECHAZADA' => 'Rechazadas', 'EXPIRADA' => 'Expiradas', 'CANCELADA' => 'Canceladas'] as $valor => $texto)
      <a href="{{ route('entidad.solicitudes.index', $valor ? ['estado' => $valor] : []) }}" @class(['pestana', 'activa' => (string) $estado === $valor])>{{ $texto }}</a>
    @endforeach
  </nav>

  <div class="tarjeta tabla-contenedor">
    @if ($envios->isEmpty())
      <x-vacio icono="solicitud" titulo="No hay solicitudes aquí" texto="Cuando un cliente te envíe una solicitud aparecerá en esta lista." />
    @else
      <table class="tabla">
        <thead><tr><th>Solicitud</th><th>Presupuesto del cliente</th><th>Recibida</th><th>Responder antes de</th><th>Última cotización</th><th>Estado</th></tr></thead>
        <tbody>
          @foreach ($envios as $envio)
            <tr>
              <td>
                <a class="fuerte" href="{{ route('entidad.solicitudes.show', $envio) }}">{{ $envio->solicitud->tipo_obra }}</a><br>
                <span class="texto-mini">SOL-{{ $envio->id_solicitud }} · {{ $envio->solicitud->direccion_obra }}</span>
              </td>
              <td class="monto">$ {{ number_format($envio->solicitud->presupuesto_estimado, 0, ',', '.') }}</td>
              <td class="texto-suave">{{ $envio->fecha_envio->translatedFormat('j M Y') }}</td>
              <td class="texto-suave">{{ in_array($envio->estado, ['PENDIENTE', 'APROBADA']) ? $envio->fecha_limite_respuesta?->translatedFormat('j M, g:i a') : '—' }}</td>
              <td>
                @if ($envio->ultimaCotizacion)
                  <span class="texto-pequeno">v{{ $envio->ultimaCotizacion->version }}</span>
                  <x-estado tipo="cotizacion" :valor="$envio->ultimaCotizacion->estado" />
                @else <span class="texto-suave">—</span> @endif
              </td>
              <td><x-estado tipo="envio" :valor="$envio->estado" /></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
