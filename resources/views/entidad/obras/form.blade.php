@extends('layouts.app')
@section('titulo', 'Crear obra')

@section('contenido')
  @php $solicitud = $cotizacion->solicitudEntidad->solicitud; @endphp

  <x-encabezado :titulo="'Crear obra: ' . $solicitud->tipo_obra" subtitulo="El cliente aceptó la cotización. Elige el líder y las fechas para empezar."
                :volver="['texto' => 'Volver a la solicitud', 'url' => route('entidad.solicitudes.show', $cotizacion->id_solicitud_entidad)]" />

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cuerpo">
        @if ($lideres->isEmpty())
          <div class="alerta alerta-aviso">
            <x-icono nombre="alerta" />
            <span>No tienes trabajadores activos que puedan ser líderes.
              <a class="enlace-flecha" href="{{ route('entidad.trabajadores.index') }}">Marca a uno como líder →</a></span>
          </div>
        @endif

        <form action="{{ route('entidad.obras.store', $cotizacion) }}" method="POST" class="formulario">
          @csrf
          <div @class(['campo', 'con-error' => $errors->has('id_lider')])>
            <label for="id_lider">Líder de la obra</label>
            <select id="id_lider" name="id_lider">
              @foreach ($lideres as $lider)
                <option value="{{ $lider->id_trabajador }}" @selected(old('id_lider') == $lider->id_trabajador)>{{ $lider->nombre }}</option>
              @endforeach
            </select>
            <span class="ayuda">Registra los avances y las novedades de la obra.</span>
            @error('id_lider') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div class="filas-campos">
            <div @class(['campo', 'con-error' => $errors->has('fecha_inicio')])>
              <label for="fecha_inicio">Fecha de inicio</label>
              <input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio', now()->toDateString()) }}">
              @error('fecha_inicio') <span class="error">{{ $message }}</span> @enderror
            </div>
            <div @class(['campo', 'con-error' => $errors->has('fecha_fin_estimada')])>
              <label for="fecha_fin_estimada">Fecha de fin estimada</label>
              <input type="date" id="fecha_fin_estimada" name="fecha_fin_estimada"
                     value="{{ old('fecha_fin_estimada', now()->addDays($cotizacion->plazo_estimado)->toDateString()) }}">
              @error('fecha_fin_estimada') <span class="error">{{ $message }}</span> @enderror
            </div>
          </div>
          <div><button type="submit" class="boton boton--principal boton--grande" @disabled($lideres->isEmpty())><x-icono nombre="obra" /> Crear obra</button></div>
        </form>
      </div>
    </section>

    <aside class="tarjeta tarjeta--relleno pila">
      <div><p class="dato__etiqueta">Cotización aceptada</p><p class="monto monto--grande">$ {{ number_format($cotizacion->monto_total, 0, ',', '.') }}</p></div>
      <div><p class="dato__etiqueta">Plazo cotizado</p><p class="dato__valor">{{ $cotizacion->plazo_estimado }} días {{ $cotizacion->tipo_plazo === 'HABILES' ? 'hábiles' : 'calendario' }}</p></div>
      <div><p class="dato__etiqueta">Dirección</p><p class="dato__valor">{{ $solicitud->direccion_obra }}</p></div>
      <div class="nota"><x-icono nombre="cronograma" /> <span>Después de crearla, arma el cronograma con sus actividades y publícalo.</span></div>
    </aside>
  </div>
@endsection
