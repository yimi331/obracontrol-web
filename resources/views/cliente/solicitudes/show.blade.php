@extends('layouts.app')
@section('titulo', $solicitud->tipo_obra)

@section('contenido')
  <x-encabezado :titulo="$solicitud->tipo_obra" :sobretitulo="'SOL-' . $solicitud->id_solicitud . ' · creada el ' . $solicitud->fecha_creacion->translatedFormat('j M Y')"
                :volver="['texto' => 'Mis solicitudes', 'url' => route('cliente.solicitudes.index')]">
    <x-estado tipo="solicitud" :valor="$solicitud->estado_actual" style="font-size:12px;padding:6px 12px" />
    @can('update', $solicitud)
      <a href="{{ route('cliente.solicitudes.edit', $solicitud) }}" class="boton boton--secundario"><x-icono nombre="lapiz" /> Editar</a>
      <form action="{{ route('cliente.solicitudes.destroy', $solicitud) }}" method="POST" class="en-linea"
            onsubmit="return confirm('¿Eliminar esta solicitud? No se puede deshacer.')">
        @csrf @method('DELETE')
        <button type="submit" class="boton boton--peligro"><x-icono nombre="basura" /> Eliminar</button>
      </form>
    @endcan
  </x-encabezado>

  <div class="grilla-principal">
    <div class="pila">
      {{-- Detalle --}}
      <section class="tarjeta tarjeta--relleno">
        <p>{{ $solicitud->descripcion }}</p>
        <hr class="linea">
        <div class="datos">
          <div><p class="dato__etiqueta">Presupuesto estimado</p><p class="dato__valor monto">$ {{ number_format($solicitud->presupuesto_estimado, 0, ',', '.') }}</p></div>
          <div><p class="dato__etiqueta">Dirección</p><p class="dato__valor">{{ $solicitud->direccion_obra }}</p></div>
        </div>
      </section>

      {{-- Envíos y cotizaciones --}}
      <section class="tarjeta">
        <div class="tarjeta__cabecera">
          <div><h3>Entidades y cotizaciones</h3><p class="texto-mini">Cada entidad tiene un plazo para responder.</p></div>
        </div>
        @forelse ($solicitud->envios as $envio)
          <div class="lista__item">
            <div class="lista__fila">
              <div>
                <p class="lista__titulo" style="text-decoration:none">{{ $envio->entidad->razon_social }}</p>
                <p class="texto-mini">
                  @if (in_array($envio->estado, ['PENDIENTE', 'APROBADA']) && $envio->fecha_limite_respuesta)
                    Responder antes del {{ $envio->fecha_limite_respuesta->translatedFormat('j M Y, g:i a') }}
                  @else
                    Enviada el {{ $envio->fecha_envio->translatedFormat('j M Y') }}
                  @endif
                </p>
              </div>
              <x-estado tipo="envio" :valor="$envio->estado" />
            </div>
            @if ($envio->motivo_rechazo)
              <p class="texto-mini" style="margin-top:6px">Motivo: {{ $envio->motivo_rechazo }}</p>
            @endif

            @foreach ($envio->cotizaciones as $cotizacion)
              <div class="lista__fila tarjeta" style="padding:12px 14px;margin-top:10px;box-shadow:none;background:#fff">
                <div>
                  <a href="{{ route('cliente.cotizaciones.show', $cotizacion) }}" class="lista__titulo">Cotización versión {{ $cotizacion->version }}</a>
                  <p class="texto-mini">{{ $cotizacion->plazo_estimado }} días {{ $cotizacion->tipo_plazo === 'HABILES' ? 'hábiles' : 'calendario' }}</p>
                </div>
                <div style="text-align:right">
                  <p class="monto">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</p>
                  <x-estado tipo="cotizacion" :valor="$cotizacion->estado" />
                </div>
              </div>
            @endforeach
          </div>
        @empty
          <x-vacio icono="entidad" titulo="Todavía no la has enviado" texto="Elige a qué entidades enviarla en el panel de la derecha." />
        @endforelse
      </section>
    </div>

    <aside class="pila">
      {{-- Enviar --}}
      @can('enviar', $solicitud)
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Enviar a entidades</h3></div>
          <div class="tarjeta__cuerpo">
            @if ($entidadesDisponibles->isEmpty())
              <p class="texto-suave texto-pequeno">No hay más entidades verificadas disponibles.</p>
            @else
              <form action="{{ route('cliente.solicitudes.enviar', $solicitud) }}" method="POST" class="formulario">
                @csrf
                <div class="opciones">
                  @foreach ($entidadesDisponibles as $entidad)
                    <label class="opcion">
                      <input type="checkbox" name="entidades[]" value="{{ $entidad->id_entidad }}">
                      <span class="opcion__texto">
                        <strong>{{ $entidad->razon_social }}</strong><br>
                        <span class="texto-mini">
                          {{ $entidad->calificacion_promedio ? number_format($entidad->calificacion_promedio, 1, ',', '') . ' ★' : 'Sin calificar' }}
                          · {{ $entidad->trabajadores_activos }} trabajador(es)
                        </span>
                      </span>
                    </label>
                  @endforeach
                </div>
                <button type="submit" class="boton boton--principal boton--ancho"><x-icono nombre="flecha" /> Enviar solicitud</button>
              </form>
            @endif
          </div>
        </section>
      @endcan

      {{-- Adjuntos --}}
      <section class="tarjeta">
        <div class="tarjeta__cabecera"><h3>Adjuntos</h3></div>
        <div class="tarjeta__cuerpo">
          @if ($solicitud->adjuntos->isEmpty())
            <p class="texto-suave texto-pequeno">Sin adjuntos.</p>
          @else
            <div class="pila pila--sm">
              @foreach ($solicitud->adjuntos as $adjunto)
                <div class="lista__fila">
                  <a href="{{ $adjunto->url() }}" target="_blank" class="chip">
                    <x-icono :nombre="$adjunto->tipo_archivo === 'FOTO' ? 'foto' : ($adjunto->tipo_archivo === 'VIDEO' ? 'video' : 'archivo')" />
                    {{ ucfirst(strtolower($adjunto->tipo_archivo)) }} · {{ $adjunto->tamano_mb }} MB
                  </a>
                  @can('adjuntar', $solicitud)
                    <form action="{{ route('cliente.adjuntos.destroy', $adjunto) }}" method="POST" class="en-linea">
                      @csrf @method('DELETE')
                      <button type="submit" class="boton boton--texto texto-mini">Quitar</button>
                    </form>
                  @endcan
                </div>
              @endforeach
            </div>
          @endif

          @can('adjuntar', $solicitud)
            <form action="{{ route('cliente.adjuntos.store', $solicitud) }}" method="POST" enctype="multipart/form-data" class="formulario" style="margin-top:14px">
              @csrf
              <div class="archivo"><x-icono nombre="subir" /><input type="file" name="archivos[]" multiple></div>
              <button type="submit" class="boton boton--secundario">Subir archivos</button>
            </form>
          @endcan
        </div>
      </section>
    </aside>
  </div>
@endsection
