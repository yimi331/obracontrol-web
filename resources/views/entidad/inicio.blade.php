@extends('layouts.app')
@section('titulo', 'Inicio')

@section('contenido')
  <x-encabezado :sobretitulo="now()->translatedFormat('l, j \\d\\e F \\d\\e Y')" :titulo="$entidad->razon_social"
                subtitulo="Solicitudes, cotizaciones y obras de tu equipo en un solo lugar.">
    <x-estado tipo="entidad" :valor="$entidad->estado_verificacion" style="font-size:12px;padding:6px 12px" />
  </x-encabezado>

  {{-- Aviso de verificación --}}
  @unless ($entidad->estaVerificada())
    <div class="alerta alerta-aviso">
      <x-icono nombre="escudo" />
      <div>
        @if ($entidad->estado_verificacion === 'PENDIENTE')
          <strong>Tu entidad está en revisión.</strong> Te avisaremos cuando el administrador la verifique; mientras tanto no puedes recibir solicitudes.
        @else
          <strong>Tu entidad todavía no está verificada.</strong> Completa el perfil (NIT, certificado, descripción y teléfono) y solicita la verificación.
          @if ($entidad->motivo_rechazo) <br>Motivo del último rechazo: {{ $entidad->motivo_rechazo }} @endif
          <br><a class="enlace-flecha" href="{{ route('entidad.perfil.edit') }}">Ir al perfil de la entidad →</a>
        @endif
      </div>
    </div>
  @endunless

  {{-- Indicadores --}}
  <section class="indicadores">
    <article class="indicador indicador--destacado">
      <p class="indicador__titulo"><x-icono nombre="solicitud" /> Solicitudes por responder</p>
      <p class="indicador__numero">{{ $solicitudesPendientes->count() }}</p>
      <p class="indicador__detalle">Cada una tiene fecha límite</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="obra" /> Obras en ejecución</p>
      <p class="indicador__numero">{{ $obras->where('estado', 'EN_EJECUCION')->count() }}</p>
      <p class="indicador__detalle">{{ $obras->count() }} obra(s) en total</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="reloj" /> Actividades vencidas</p>
      <p class="indicador__numero">{{ $actividadesVencidas->count() }}</p>
      <p class="indicador__detalle">En cronogramas vigentes</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="estrella" /> Calificación</p>
      <p class="indicador__numero">{{ $entidad->calificacion_promedio ? number_format($entidad->calificacion_promedio, 1, ',', '') : '—' }}</p>
      <p class="indicador__detalle">{{ $trabajadoresActivos }} trabajador(es) activo(s)</p>
    </article>
  </section>

  {{-- Cotizaciones aceptadas sin obra --}}
  @if ($cotizacionesSinObra->isNotEmpty())
    <section class="seccion">
      <div class="nota nota--amarilla">
        <x-icono nombre="campana" />
        <div style="flex:1">
          <strong>El cliente aceptó {{ $cotizacionesSinObra->count() }} cotización(es). Falta crear la obra.</strong>
          @foreach ($cotizacionesSinObra as $cotizacion)
            <div class="lista__fila" style="margin-top:8px">
              <span>{{ $cotizacion->solicitudEntidad->solicitud->tipo_obra }} · versión {{ $cotizacion->version }} · $ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</span>
              <a href="{{ route('entidad.obras.create', $cotizacion) }}" class="boton boton--oscuro boton--pequeno">Crear la obra</a>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  <div class="grilla-principal">
    {{-- Obras --}}
    <section>
      <div class="seccion__cabecera">
        <h2>Obras</h2>
        <a href="{{ route('entidad.obras.index') }}" class="enlace-flecha">Ver todas →</a>
      </div>
      @if ($obras->isEmpty())
        <div class="tarjeta"><x-vacio icono="obra" titulo="Aún no tienes obras" texto="Cuando un cliente acepte una cotización podrás crear la obra." /></div>
      @else
        <div class="pila">
          @foreach ($obras->take(4) as $obra)
            <article class="tarjeta tarjeta--relleno">
              <div class="lista__fila">
                <div>
                  <span class="codigo">OBR-{{ $obra->id_obra }}</span>
                  <h3 style="margin-top:4px"><a href="{{ route('obras.show', $obra->id_obra) }}">{{ $obra->tipo_obra }}</a></h3>
                  <p class="texto-suave texto-pequeno">{{ $obra->cliente }} · Líder: {{ $obra->lider }}</p>
                </div>
                <x-estado tipo="obra" :valor="$obra->estado" />
              </div>
              <x-avance :porcentaje="$obra->porcentaje_avance" style="margin-top:14px" />
              <p class="texto-mini" style="margin-top:8px">Fin estimado: {{ $obra->fecha_fin_estimada->translatedFormat('j M Y') }}
                @if ($obra->novedades_abiertas) · {{ $obra->novedades_abiertas }} novedad(es) abierta(s) @endif</p>
            </article>
          @endforeach
        </div>
      @endif
    </section>

    <aside class="pila">
      {{-- Solicitudes por responder --}}
      <section class="tarjeta">
        <div class="tarjeta__cabecera"><h3>Solicitudes por responder</h3></div>
        @forelse ($solicitudesPendientes as $envio)
          <div class="lista__item">
            <a href="{{ route('entidad.solicitudes.show', $envio) }}" class="lista__titulo">{{ $envio->solicitud->tipo_obra }}</a>
            <p class="texto-mini">Responder antes del {{ $envio->fecha_limite_respuesta?->translatedFormat('j M, g:i a') }}</p>
          </div>
        @empty
          <x-vacio icono="check" titulo="Estás al día" texto="No hay solicitudes pendientes." />
        @endforelse
      </section>

      {{-- Actividades vencidas --}}
      @if ($actividadesVencidas->isNotEmpty())
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Actividades vencidas</h3></div>
          @foreach ($actividadesVencidas as $actividad)
            <div class="lista__item">
              <a href="{{ route('obras.show', $actividad->id_obra) }}" class="lista__titulo">{{ $actividad->nombre }}</a>
              <p class="texto-mini">{{ $actividad->dias_vencida }} día(s) de retraso · OBR-{{ $actividad->id_obra }}</p>
            </div>
          @endforeach
        </section>
      @endif
    </aside>
  </div>
@endsection
