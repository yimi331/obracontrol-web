@extends('layouts.app')
@section('titulo', $envio->solicitud->tipo_obra)

@section('contenido')
  @php $solicitud = $envio->solicitud; @endphp

  <x-encabezado :titulo="$solicitud->tipo_obra" :sobretitulo="'SOL-' . $solicitud->id_solicitud . ' · recibida el ' . $envio->fecha_envio->translatedFormat('j M Y')"
                :volver="['texto' => 'Solicitudes', 'url' => route('entidad.solicitudes.index')]">
    <x-estado tipo="envio" :valor="$envio->estado" style="font-size:12px;padding:6px 12px" />
    @can('cotizar', $envio)
      <a href="{{ route('entidad.cotizaciones.create', $envio) }}" class="boton boton--principal"><x-icono nombre="cotizacion" /> Preparar cotización</a>
    @endcan
  </x-encabezado>

  @if (in_array($envio->estado, ['PENDIENTE', 'APROBADA']) && $envio->fecha_limite_respuesta)
    <div class="nota nota--amarilla" style="margin-bottom:20px">
      <x-icono nombre="reloj" /> Tienes hasta el <strong>&nbsp;{{ $envio->fecha_limite_respuesta->translatedFormat('j \\d\\e F, g:i a') }}&nbsp;</strong> para responder; si no, la solicitud expira.
    </div>
  @endif

  <div class="grilla-principal">
    <div class="pila">
      <section class="tarjeta tarjeta--relleno">
        <p>{{ $solicitud->descripcion }}</p>
        <hr class="linea">
        <div class="datos">
          <div><p class="dato__etiqueta">Presupuesto del cliente</p><p class="dato__valor monto">$ {{ number_format($solicitud->presupuesto_estimado, 0, ',', '.') }}</p></div>
          <div><p class="dato__etiqueta">Dirección</p><p class="dato__valor">{{ $solicitud->direccion_obra }}</p></div>
          <div><p class="dato__etiqueta">Cliente</p><p class="dato__valor">{{ $solicitud->cliente->nombre_razon_social }}</p></div>
          <div><p class="dato__etiqueta">Teléfono</p><p class="dato__valor">{{ $solicitud->cliente->telefono }}</p></div>
        </div>
        @if ($solicitud->adjuntos->isNotEmpty())
          <hr class="linea">
          <p class="dato__etiqueta">Adjuntos del cliente</p>
          <div class="adjuntos">
            @foreach ($solicitud->adjuntos as $adjunto)
              <a href="{{ $adjunto->url() }}" target="_blank" class="chip">
                <x-icono :nombre="$adjunto->tipo_archivo === 'FOTO' ? 'foto' : ($adjunto->tipo_archivo === 'VIDEO' ? 'video' : 'archivo')" />
                {{ ucfirst(strtolower($adjunto->tipo_archivo)) }} · {{ $adjunto->tamano_mb }} MB
              </a>
            @endforeach
          </div>
        @endif
      </section>

      <section class="tarjeta">
        <div class="tarjeta__cabecera"><h3>Cotizaciones enviadas</h3><span class="texto-mini">Máximo {{ \App\Models\Parametro::valor('MAX_VERSIONES_COTIZACION') }} versiones</span></div>
        @forelse ($envio->cotizaciones->sortByDesc('version') as $cotizacion)
          <div class="lista__item">
            <div class="lista__fila">
              <div>
                <p class="lista__titulo" style="text-decoration:none">Versión {{ $cotizacion->version }}</p>
                <p class="texto-mini">{{ $cotizacion->plazo_estimado }} días {{ $cotizacion->tipo_plazo === 'HABILES' ? 'hábiles' : 'calendario' }} · enviada el {{ $cotizacion->fecha_envio->translatedFormat('j M Y') }}</p>
              </div>
              <div style="text-align:right">
                <p class="monto">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</p>
                <x-estado tipo="cotizacion" :valor="$cotizacion->estado" />
              </div>
            </div>
            @if ($cotizacion->motivo_rechazo)
              <div class="nota" style="margin-top:10px"><x-icono nombre="info" /> <span>El cliente pidió: {{ $cotizacion->motivo_rechazo }}</span></div>
            @endif
            <details class="desplegable">
              <summary><x-icono nombre="cotizacion" /> Ver {{ $cotizacion->items->count() }} ítem(s)</summary>
              <div class="desplegable__cuerpo">
                <table class="tabla">
                  @foreach ($cotizacion->items as $item)
                    <tr>
                      <td>{{ $item->material->nombre === 'Otro' && $item->detalle ? $item->detalle : $item->material->nombre }}</td>
                      <td class="num">{{ rtrim(rtrim(number_format($item->cantidad, 2, ',', '.'), '0'), ',') }} × $ {{ number_format($item->valor_unitario, 0, ',', '.') }}</td>
                      <td class="num monto">$ {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                  @endforeach
                </table>
              </div>
            </details>
            @can('crearObra', $cotizacion)
              <a href="{{ route('entidad.obras.create', $cotizacion) }}" class="boton boton--oscuro" style="margin-top:12px"><x-icono nombre="obra" /> Crear la obra</a>
            @endcan
          </div>
        @empty
          <x-vacio icono="cotizacion" titulo="Todavía no has enviado cotizaciones" />
        @endforelse
      </section>
    </div>

    <aside class="pila">
      @can('responder', $envio)
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Responder la solicitud</h3></div>
          <div class="tarjeta__cuerpo formulario">
            <form action="{{ route('entidad.solicitudes.aprobar', $envio) }}" method="POST">
              @csrf
              <button type="submit" class="boton boton--principal boton--ancho boton--grande"><x-icono nombre="check" /> Aceptar y cotizar</button>
            </form>
            <hr class="linea" style="margin:4px 0">
            <form action="{{ route('entidad.solicitudes.rechazar', $envio) }}" method="POST" class="formulario">
              @csrf
              <div class="campo">
                <label for="motivo">¿Por qué no la tomas?</label>
                <textarea id="motivo" name="motivo" placeholder="Ej. no trabajamos en esa zona, agenda completa...">{{ old('motivo') }}</textarea>
              </div>
              <button type="submit" class="boton boton--peligro boton--ancho">Rechazar solicitud</button>
            </form>
          </div>
        </section>
      @endcan

      @if ($envio->motivo_rechazo)
        <section class="tarjeta tarjeta--relleno">
          <p class="dato__etiqueta">Motivo del rechazo</p>
          <p>{{ $envio->motivo_rechazo }}</p>
        </section>
      @endif
    </aside>
  </div>
@endsection
