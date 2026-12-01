{{-- Edición del cronograma en BORRADOR: actividades, fechas y trabajadores asignados. --}}
@extends('layouts.app')
@section('titulo', 'Cronograma (borrador)')

@section('contenido')
  @php $sinResponsable = $cronograma->actividades->filter(fn ($a) => ! $a->trabajadores->contains(fn ($t) => $t->pivot->rol_en_actividad === 'RESPONSABLE'))->count(); @endphp

  <x-encabezado :titulo="'Cronograma versión ' . $cronograma->version" :sobretitulo="'Borrador · ' . $obra->resumen->tipo_obra"
                :volver="['texto' => 'Volver a la obra', 'url' => route('obras.show', $obra)]">
    <form action="{{ route('cronogramas.destroy', $cronograma) }}" method="POST" class="en-linea" onsubmit="return confirm('¿Descartar este borrador y sus actividades?')">
      @csrf @method('DELETE') <button class="boton boton--peligro"><x-icono nombre="basura" /> Descartar borrador</button>
    </form>
    <form action="{{ route('cronogramas.publicar', $cronograma) }}" method="POST" class="en-linea">
      @csrf <button class="boton boton--principal"><x-icono nombre="check" /> Publicar cronograma</button>
    </form>
  </x-encabezado>

  <div class="nota" style="margin-bottom:20px">
    <x-icono nombre="info" />
    <span>Las actividades deben quedar entre el <strong>{{ $obra->fecha_inicio->translatedFormat('j M Y') }}</strong> y el <strong>{{ $obra->fecha_fin_estimada->translatedFormat('j M Y') }}</strong>.
      Para publicar, cada actividad necesita un trabajador <strong>RESPONSABLE</strong>.
      @if ($sinResponsable) Faltan {{ $sinResponsable }}. @endif</span>
  </div>

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Actividades</h3><span class="texto-mini">{{ $cronograma->actividades->count() }} en total</span></div>

      @forelse ($cronograma->actividades as $actividad)
        <div class="actividad">
          <form action="{{ route('actividades.update', $actividad) }}" method="POST" class="formulario">
            @csrf @method('PUT')
            <div class="filas-campos" style="grid-template-columns:2fr 1fr 1fr">
              <div class="campo"><label>{{ $loop->iteration }}. Actividad</label><input type="text" name="nombre" value="{{ $actividad->nombre }}"></div>
              <div class="campo"><label>Inicio</label><input type="date" name="fecha_inicio" value="{{ $actividad->fecha_inicio->format('Y-m-d') }}"></div>
              <div class="campo"><label>Fin</label><input type="date" name="fecha_fin" value="{{ $actividad->fecha_fin->format('Y-m-d') }}"></div>
            </div>
            <div class="campo"><input type="text" name="descripcion" value="{{ $actividad->descripcion }}" placeholder="Descripción (opcional)"></div>
            <div class="grupo-botones">
              <button class="boton boton--secundario boton--pequeno">Guardar cambios</button>
            </div>
          </form>
          <form action="{{ route('actividades.destroy', $actividad) }}" method="POST" style="margin-top:6px">
            @csrf @method('DELETE') <button class="boton boton--texto texto-mini">Eliminar actividad</button>
          </form>

          <p class="dato__etiqueta" style="margin-top:14px">Trabajadores</p>
          <div class="actividad__equipo">
            @forelse ($actividad->trabajadores as $trabajador)
              <span class="chip">
                {{ $trabajador->nombre }}
                @if ($trabajador->pivot->rol_en_actividad === 'RESPONSABLE') <strong style="font-size:10px">· RESPONSABLE</strong> @else <span class="texto-mini">· apoyo</span> @endif
                <form action="{{ route('actividades.quitar', [$actividad, $trabajador]) }}" method="POST" class="en-linea">
                  @csrf @method('DELETE')
                  <button class="boton boton--texto" style="padding:0" title="Quitar"><x-icono nombre="equis" style="width:12px;height:12px" /></button>
                </form>
              </span>
            @empty
              <span class="insignia insignia--rojo">Sin responsable</span>
            @endforelse
          </div>
          <form action="{{ route('actividades.asignar', $actividad) }}" method="POST" class="filas-campos" style="margin-top:10px;grid-template-columns:1fr 150px auto;align-items:end">
            @csrf
            <select name="id_trabajador" class="control control--pequeno">
              @foreach ($trabajadores as $trabajador)
                <option value="{{ $trabajador->id_trabajador }}">{{ $trabajador->nombre }}{{ $trabajador->es_lider ? ' (líder)' : '' }}</option>
              @endforeach
            </select>
            <select name="rol_en_actividad" class="control control--pequeno">
              <option value="RESPONSABLE">Responsable</option>
              <option value="APOYO">Apoyo</option>
            </select>
            <button class="boton boton--oscuro boton--pequeno">Asignar</button>
          </form>
        </div>
      @empty
        <x-vacio icono="cronograma" titulo="El cronograma no tiene actividades" texto="Agrega la primera con el formulario de la derecha." />
      @endforelse
    </section>

    <aside class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Agregar actividad</h3></div>
      <div class="tarjeta__cuerpo">
        <form action="{{ route('actividades.store', $cronograma) }}" method="POST" class="formulario">
          @csrf
          <div class="campo"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" placeholder="Ej. Instalación de enchape"></div>
          <div class="campo"><label for="descripcion">Descripción <span class="texto-suave">(opcional)</span></label><textarea id="descripcion" name="descripcion" style="min-height:70px">{{ old('descripcion') }}</textarea></div>
          <div class="filas-campos" style="grid-template-columns:1fr 1fr">
            <div class="campo"><label for="fecha_inicio">Inicio</label><input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio', $obra->fecha_inicio->format('Y-m-d')) }}"></div>
            <div class="campo"><label for="fecha_fin">Fin</label><input type="date" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin') }}"></div>
          </div>
          <button class="boton boton--principal boton--ancho"><x-icono nombre="mas" /> Agregar</button>
        </form>
      </div>
    </aside>
  </div>
@endsection
