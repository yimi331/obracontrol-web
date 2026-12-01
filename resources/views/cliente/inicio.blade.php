@extends('layouts.app')
@section('titulo', 'Inicio')

@section('contenido')
  <x-encabezado :sobretitulo="now()->translatedFormat('l, j \\d\\e F \\d\\e Y')"
                :titulo="'Hola, ' . \Illuminate\Support\Str::before($cliente->nombre_razon_social, ' ') . '.'"
                subtitulo="Tus proyectos, de la primera idea al último detalle.">
    <a href="{{ route('cliente.solicitudes.create') }}" class="boton boton--principal boton--grande">
      <x-icono nombre="mas" /> Nueva solicitud de obra
    </a>
  </x-encabezado>

  {{-- Indicadores --}}
  <section class="indicadores">
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="solicitud" /> Solicitudes</p>
      <p class="indicador__numero">{{ $totalSolicitudes }}</p>
      <p class="indicador__detalle">Creadas en total</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="cotizacion" /> Cotizaciones por revisar</p>
      <p class="indicador__numero">{{ $cotizaciones->count() }}</p>
      <p class="indicador__detalle">Esperan tu respuesta</p>
    </article>
    <article class="indicador indicador--destacado">
      <p class="indicador__titulo"><x-icono nombre="obra" /> Obras en ejecución</p>
      <p class="indicador__numero">{{ $obras->where('estado', 'EN_EJECUCION')->count() }}</p>
      <p class="indicador__detalle">{{ $decisiones->count() }} extensión(es) por aprobar</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="check" /> Obras cerradas</p>
      <p class="indicador__numero">{{ $obras->where('estado', 'CERRADA')->count() }}</p>
      <p class="indicador__detalle">Terminadas y entregadas</p>
    </article>
  </section>

  {{-- Extensiones que esperan su decisión --}}
  @if ($decisiones->isNotEmpty())
    <section class="seccion">
      <div class="nota nota--amarilla">
        <x-icono nombre="campana" />
        <div>
          <strong>Tienes {{ $decisiones->count() }} extensión(es) de plazo por revisar.</strong>
          @foreach ($decisiones as $novedad)
            <div>
              {{ $novedad->tipo->descripcion }}: +{{ $novedad->dias_solicitados }} días —
              <a class="enlace-flecha" href="{{ route('obras.show', $novedad->id_obra) }}#novedades">Revisar →</a>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- Cotizaciones por revisar --}}
  @if ($cotizaciones->isNotEmpty())
    <section class="seccion">
      <div class="seccion__cabecera">
        <div>
          <h2>Cotizaciones por revisar</h2>
          <p class="texto-suave texto-pequeno">Solo puedes aceptar una cotización por solicitud; las demás se cancelan.</p>
        </div>
      </div>
      <div class="grilla-2">
        @foreach ($cotizaciones as $cotizacion)
          <article class="tarjeta tarjeta--relleno">
            <div class="lista__fila">
              <span class="codigo">COT-{{ $cotizacion->id_cotizacion }} · SOL-{{ $cotizacion->solicitudEntidad->id_solicitud }}</span>
              <span class="insignia insignia--gris">Versión {{ $cotizacion->version }}</span>
            </div>
            <h3 style="margin-top:14px">{{ $cotizacion->solicitudEntidad->entidad->razon_social }}</h3>
            <p class="texto-suave texto-pequeno">{{ $cotizacion->solicitudEntidad->solicitud->tipo_obra }}</p>
            <p class="monto monto--grande" style="margin:14px 0">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</p>
            <p class="texto-suave texto-pequeno">Plazo: {{ $cotizacion->plazo_estimado }} días {{ $cotizacion->tipo_plazo === 'HABILES' ? 'hábiles' : 'calendario' }}</p>
            <hr class="linea">
            <a href="{{ route('cliente.cotizaciones.show', $cotizacion) }}" class="boton boton--principal">Revisar y responder</a>
          </article>
        @endforeach
      </div>
    </section>
  @endif

  {{-- Mis obras --}}
  <section class="seccion" id="obras">
    <div class="seccion__cabecera">
      <div>
        <h2>Mis obras</h2>
        <p class="texto-suave texto-pequeno">{{ $obras->where('estado', '!=', 'CERRADA')->count() }} activa(s) · {{ $obras->where('estado', 'CERRADA')->count() }} cerrada(s)</p>
      </div>
    </div>

    @if ($obras->isEmpty())
      <div class="tarjeta">
        <x-vacio icono="obra" titulo="Todavía no tienes obras"
                 texto="Cuando aceptes una cotización, la entidad crea la obra y aquí verás su avance.">
          <a href="{{ route('cliente.solicitudes.create') }}" class="boton boton--secundario" style="margin-top:8px">Crear una solicitud</a>
        </x-vacio>
      </div>
    @else
      <div class="grilla-2 grilla--arriba">
        @foreach ($obras as $obra)
          <article class="tarjeta tarjeta--relleno">
            <div class="lista__fila">
              <span class="codigo">OBR-{{ $obra->id_obra }}</span>
              <x-estado tipo="obra" :valor="$obra->estado" />
            </div>
            <h3 style="margin:12px 0 4px">{{ $obra->tipo_obra }}</h3>
            <p class="texto-suave texto-pequeno">{{ $obra->direccion_obra }}</p>
            <p style="margin-top:14px;font-weight:600">{{ $obra->entidad }}</p>
            <p class="texto-suave texto-pequeno">Líder: {{ $obra->lider }}</p>
            <x-avance :porcentaje="$obra->porcentaje_avance" style="margin:16px 0 10px" />
            <p class="texto-pequeno">Fin estimado: {{ $obra->fecha_fin_estimada->translatedFormat('j M Y') }}</p>
            @if ($obra->novedades_abiertas)
              <p class="texto-mini" style="margin-top:6px">{{ $obra->novedades_abiertas }} novedad(es) abierta(s)</p>
            @endif
            <a href="{{ route('obras.show', $obra->id_obra) }}" class="boton boton--secundario boton--ancho" style="margin-top:16px">Ver obra y evidencias</a>
          </article>
        @endforeach
      </div>
    @endif
  </section>

  {{-- Solicitudes recientes --}}
  <section class="seccion">
    <div class="seccion__cabecera">
      <div>
        <h2>Solicitudes recientes</h2>
        <p class="texto-suave texto-pequeno">Una solicitud puede llegar a varias entidades.</p>
      </div>
      <a href="{{ route('cliente.solicitudes.index') }}" class="enlace-flecha">Ver todas →</a>
    </div>
    <div class="tarjeta tabla-contenedor">
      @if ($solicitudes->isEmpty())
        <x-vacio icono="solicitud" titulo="No tienes solicitudes" texto="Describe tu obra y envíala a las entidades que prefieras." />
      @else
        <table class="tabla">
          <thead><tr><th>Código</th><th>Obra</th><th>Enviada a</th><th>Estado</th></tr></thead>
          <tbody>
            @foreach ($solicitudes as $solicitud)
              <tr>
                <td class="codigo">SOL-{{ $solicitud->id_solicitud }}</td>
                <td><a class="fuerte" href="{{ route('cliente.solicitudes.show', $solicitud) }}">{{ $solicitud->tipo_obra }}</a></td>
                <td class="texto-suave">{{ $solicitud->envios_count }} entidad(es)</td>
                <td><x-estado tipo="solicitud" :valor="$solicitud->estado_actual" /></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </section>
@endsection
