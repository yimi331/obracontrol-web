{{-- Crear y editar solicitud. $solicitud->exists es false al crear. --}}
@extends('layouts.app')
@section('titulo', $solicitud->exists ? 'Editar solicitud' : 'Nueva solicitud')

@section('contenido')
  <x-encabezado :titulo="$solicitud->exists ? 'Editar solicitud' : 'Nueva solicitud de obra'"
                subtitulo="Entre más clara la descripción, más precisas serán las cotizaciones."
                :volver="['texto' => 'Mis solicitudes', 'url' => route('cliente.solicitudes.index')]" />

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cuerpo">
        <form method="POST" enctype="multipart/form-data" class="formulario"
              action="{{ $solicitud->exists ? route('cliente.solicitudes.update', $solicitud) : route('cliente.solicitudes.store') }}">
          @csrf
          @if ($solicitud->exists) @method('PUT') @endif

          <div @class(['campo', 'con-error' => $errors->has('tipo_obra')])>
            <label for="tipo_obra">Tipo de obra</label>
            <input type="text" id="tipo_obra" name="tipo_obra" value="{{ old('tipo_obra', $solicitud->tipo_obra) }}" placeholder="Ej. Remodelación de cocina">
            @error('tipo_obra') <span class="error">{{ $message }}</span> @enderror
          </div>

          <div @class(['campo', 'con-error' => $errors->has('descripcion')])>
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" placeholder="¿Qué necesitas? Medidas, materiales que prefieres, fechas...">{{ old('descripcion', $solicitud->descripcion) }}</textarea>
            @error('descripcion') <span class="error">{{ $message }}</span> @enderror
          </div>

          <div class="filas-campos">
            <div @class(['campo', 'con-error' => $errors->has('presupuesto_estimado')])>
              <label for="presupuesto_estimado">Presupuesto estimado (COP)</label>
              <input type="number" step="1000" min="0" id="presupuesto_estimado" name="presupuesto_estimado" value="{{ old('presupuesto_estimado', $solicitud->presupuesto_estimado ? (int) $solicitud->presupuesto_estimado : null) }}" placeholder="15000000">
              @error('presupuesto_estimado') <span class="error">{{ $message }}</span> @enderror
            </div>
            <div @class(['campo', 'con-error' => $errors->has('direccion_obra')])>
              <label for="direccion_obra">Dirección de la obra</label>
              <input type="text" id="direccion_obra" name="direccion_obra" value="{{ old('direccion_obra', $solicitud->direccion_obra) }}" placeholder="Cra. 13 # 58-24, Chapinero">
              @error('direccion_obra') <span class="error">{{ $message }}</span> @enderror
            </div>
          </div>

          <div class="campo">
            <label for="archivos">Adjuntos <span class="texto-suave">(opcional)</span></label>
            <div class="archivo">
              <x-icono nombre="subir" />
              <input type="file" id="archivos" name="archivos[]" multiple accept="image/*,video/*,.pdf,.doc,.docx">
            </div>
            <span class="ayuda">Planos o fotos del sitio. Fotos hasta 10 MB, documentos hasta 20 MB, videos hasta 100 MB.</span>
            @error('archivos.*') <span class="error">{{ $message }}</span> @enderror
          </div>

          <div class="grupo-botones">
            <button type="submit" class="boton boton--principal boton--grande">{{ $solicitud->exists ? 'Guardar cambios' : 'Crear solicitud' }}</button>
            <a href="{{ route('cliente.solicitudes.index') }}" class="boton boton--texto">Cancelar</a>
          </div>
        </form>
      </div>
    </section>

    <aside class="tarjeta tarjeta--relleno pila">
      <h3>¿Qué sigue?</h3>
      <div class="nota"><x-icono nombre="solicitud" /> <span><strong>1.</strong> Creas la solicitud. Mientras no la envíes, puedes editarla.</span></div>
      <div class="nota"><x-icono nombre="entidad" /> <span><strong>2.</strong> La envías a las entidades verificadas que elijas.</span></div>
      <div class="nota"><x-icono nombre="cotizacion" /> <span><strong>3.</strong> Cada entidad te responde con una cotización. Puedes pedir ajustes.</span></div>
      <div class="nota"><x-icono nombre="obra" /> <span><strong>4.</strong> Aceptas una y la entidad programa el inicio de la obra.</span></div>
    </aside>
  </div>
@endsection
