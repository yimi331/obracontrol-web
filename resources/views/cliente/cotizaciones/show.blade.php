@extends('layouts.app')
@section('titulo', 'Cotización versión ' . $cotizacion->version)

@section('contenido')
  @php $envio = $cotizacion->solicitudEntidad; @endphp

  <x-encabezado :titulo="'Cotización de ' . $envio->entidad->razon_social"
                :sobretitulo="'COT-' . $cotizacion->id_cotizacion . ' · Versión ' . $cotizacion->version . ' · ' . $envio->solicitud->tipo_obra"
                :volver="['texto' => 'Volver a la solicitud', 'url' => route('cliente.solicitudes.show', $envio->id_solicitud)]">
    <x-estado tipo="cotizacion" :valor="$cotizacion->estado" style="font-size:12px;padding:6px 12px" />
  </x-encabezado>

  <div class="grilla-principal">
    <section class="tarjeta tabla-contenedor">
      <table class="tabla">
        <thead><tr><th>Material o servicio</th><th>Detalle</th><th class="num">Cantidad</th><th class="num">Valor unitario</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
          @foreach ($cotizacion->items as $item)
            <tr>
              @if ($item->material->nombre === 'Otro' && $item->detalle)
                <td><strong>{{ $item->detalle }}</strong><br><span class="texto-mini">{{ $item->material->unidad_medida }}</span></td>
                <td class="texto-suave">Otro</td>
              @else
                <td><strong>{{ $item->material->nombre }}</strong><br><span class="texto-mini">{{ $item->material->unidad_medida }}</span></td>
                <td class="texto-suave">{{ $item->detalle }}</td>
              @endif
              <td class="num">{{ rtrim(rtrim(number_format($item->cantidad, 2, ',', '.'), '0'), ',') }}</td>
              <td class="num">$ {{ number_format($item->valor_unitario, 0, ',', '.') }}</td>
              <td class="num monto">$ {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
          @endforeach
          <tr class="total"><td colspan="4">Total</td><td class="num">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</td></tr>
        </tbody>
      </table>
    </section>

    <aside class="pila">
      <section class="tarjeta tarjeta--relleno">
        <p class="dato__etiqueta">Valor total</p>
        <p class="monto monto--grande">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</p>
        <p class="texto-suave texto-pequeno" style="margin-top:6px">Plazo: {{ $cotizacion->plazo_estimado }} días {{ $cotizacion->tipo_plazo === 'HABILES' ? 'hábiles' : 'calendario' }}</p>
        <p class="texto-pequeno" style="display:flex;gap:6px;align-items:center;margin-top:12px"><x-icono nombre="telefono" style="width:15px;height:15px" /> {{ $envio->entidad->telefono_contacto }}</p>
        @if ($cotizacion->motivo_rechazo)
          <div class="nota" style="margin-top:14px"><x-icono nombre="info" /> <span>Pediste: {{ $cotizacion->motivo_rechazo }}</span></div>
        @endif
      </section>

      @can('responder', $cotizacion)
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Responder</h3></div>
          <div class="tarjeta__cuerpo formulario">
            <form action="{{ route('cliente.cotizaciones.aceptar', $cotizacion) }}" method="POST"
                  onsubmit="return confirm('Al aceptar, se cancelan las cotizaciones de las demás entidades. ¿Continuar?')">
              @csrf
              <button type="submit" class="boton boton--principal boton--ancho boton--grande"><x-icono nombre="check" /> Aceptar cotización</button>
            </form>

            <hr class="linea" style="margin:4px 0">

            <form action="{{ route('cliente.cotizaciones.rechazar', $cotizacion) }}" method="POST" class="formulario">
              @csrf
              @if ($cotizacion->esUltimaVersionPosible())
                <div class="nota nota--amarilla"><x-icono nombre="alerta" /> Es la última versión permitida: si la rechazas, termina la negociación con esta entidad.</div>
              @endif
              <div class="campo">
                <label for="motivo">¿Qué ajustes necesitas?</label>
                <textarea id="motivo" name="motivo" placeholder="Ej. bajar el valor de la mano de obra, cambiar la referencia del enchape...">{{ old('motivo') }}</textarea>
              </div>
              <button type="submit" class="boton boton--secundario boton--ancho">Rechazar y pedir ajustes</button>
            </form>
          </div>
        </section>
      @endcan
    </aside>
  </div>
@endsection
