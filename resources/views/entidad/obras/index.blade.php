@extends('layouts.app')
@section('titulo', 'Obras')

@section('contenido')
  <x-encabezado titulo="Obras" subtitulo="Todas las obras de la entidad. Entra a cada una para gestionar el cronograma, las novedades y el cierre." />

  <div class="tarjeta tabla-contenedor">
    @if ($obras->isEmpty())
      <x-vacio icono="obra" titulo="Aún no hay obras" texto="Cuando un cliente acepte una cotización, crea la obra desde el inicio o desde la solicitud." />
    @else
      <table class="tabla">
        <thead><tr><th>Obra</th><th>Cliente</th><th>Líder</th><th style="width:170px">Avance</th><th>Fin estimado</th><th>Estado</th></tr></thead>
        <tbody>
          @foreach ($obras as $obra)
            <tr>
              <td>
                <a class="fuerte" href="{{ route('obras.show', $obra->id_obra) }}">{{ $obra->tipo_obra }}</a><br>
                <span class="texto-mini">OBR-{{ $obra->id_obra }} · {{ $obra->direccion_obra }}</span>
              </td>
              <td>{{ $obra->cliente }}</td>
              <td>{{ $obra->lider }}</td>
              <td><x-avance :porcentaje="$obra->porcentaje_avance" etiqueta="" /></td>
              <td class="texto-suave">{{ $obra->fecha_fin_estimada->translatedFormat('j M Y') }}</td>
              <td>
                <x-estado tipo="obra" :valor="$obra->estado" />
                @if ($obra->novedades_abiertas) <br><span class="texto-mini">{{ $obra->novedades_abiertas }} novedad(es)</span> @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
