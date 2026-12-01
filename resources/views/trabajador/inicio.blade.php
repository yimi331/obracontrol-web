@extends('layouts.app')
@section('titulo', 'Mis actividades')

@section('contenido')
  <x-encabezado :sobretitulo="$trabajador->entidad->razon_social" :titulo="'Hola, ' . \Illuminate\Support\Str::before($trabajador->nombre, ' ') . '.'"
                subtitulo="Tus actividades en las obras de la entidad." />

  <section class="indicadores">
    <article class="indicador indicador--destacado">
      <p class="indicador__titulo"><x-icono nombre="cronograma" /> Mis actividades</p>
      <p class="indicador__numero">{{ $actividades->where('estado', '!=', 'COMPLETADA')->count() }}</p>
      <p class="indicador__detalle">Por hacer o en curso</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="check" /> Completadas</p>
      <p class="indicador__numero">{{ $actividades->where('estado', 'COMPLETADA')->count() }}</p>
      <p class="indicador__detalle">En cronogramas vigentes</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="obra" /> Obras que lidero</p>
      <p class="indicador__numero">{{ $obrasLideradas->count() }}</p>
      <p class="indicador__detalle">{{ $trabajador->es_lider ? 'Puedes ser líder de obra' : 'Rol de apoyo' }}</p>
    </article>
    <article class="indicador">
      <p class="indicador__titulo"><x-icono nombre="escudo" /> Responsable de</p>
      <p class="indicador__numero">{{ $actividades->where('rol_en_actividad', 'RESPONSABLE')->count() }}</p>
      <p class="indicador__detalle">actividad(es)</p>
    </article>
  </section>

  @if ($obrasLideradas->isNotEmpty())
    <section class="seccion">
      <div class="seccion__cabecera"><div><h2>Obras que lideras</h2><p class="texto-suave texto-pequeno">Registra los avances con fotos y las novedades desde cada obra.</p></div></div>
      <div class="grilla-2">
        @foreach ($obrasLideradas as $obra)
          <article class="tarjeta tarjeta--relleno">
            <div class="lista__fila">
              <span class="codigo">OBR-{{ $obra->id_obra }}</span>
              <x-estado tipo="obra" :valor="$obra->estado" />
            </div>
            <h3 style="margin:10px 0 4px">{{ $obra->tipo_obra }}</h3>
            <p class="texto-suave texto-pequeno">{{ $obra->direccion_obra }} · {{ $obra->cliente }}</p>
            <x-avance :porcentaje="$obra->porcentaje_avance" style="margin:14px 0" />
            <a href="{{ route('obras.show', $obra->id_obra) }}" class="boton boton--principal boton--ancho">Abrir obra</a>
          </article>
        @endforeach
      </div>
    </section>
  @endif

  <section class="seccion">
    <div class="seccion__cabecera"><h2>Mis actividades</h2></div>
    <div class="tarjeta tabla-contenedor">
      @if ($actividades->isEmpty())
        <x-vacio icono="cronograma" titulo="No tienes actividades asignadas" texto="Cuando te asignen en el cronograma de una obra, aparecerán aquí." />
      @else
        <table class="tabla">
          <thead><tr><th>Actividad</th><th>Mi rol</th><th>Fechas</th><th>Estado</th><th></th></tr></thead>
          <tbody>
            @foreach ($actividades as $actividad)
              <tr>
                <td><strong>{{ $actividad->nombre }}</strong><br><span class="texto-mini">OBR-{{ $actividad->id_obra }}</span></td>
                <td>@if ($actividad->rol_en_actividad === 'RESPONSABLE') <span class="insignia insignia--oscuro">Responsable</span> @else <span class="insignia insignia--gris">Apoyo</span> @endif</td>
                <td class="texto-suave">{{ $actividad->fecha_inicio->translatedFormat('j M') }} – {{ $actividad->fecha_fin->translatedFormat('j M Y') }}</td>
                <td><x-estado tipo="actividad" :valor="$actividad->estado" /></td>
                <td class="acciones"><a href="{{ route('obras.show', $actividad->id_obra) }}" class="enlace-flecha">Ver obra →</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </section>
@endsection
