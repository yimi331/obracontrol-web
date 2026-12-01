@extends('layouts.app')
@section('titulo', $entidad->razon_social)

@section('contenido')
  <x-encabezado sobretitulo="Entidad" :titulo="$entidad->razon_social" :volver="['texto' => 'Entidades', 'url' => route('admin.entidades.index')]">
    <x-estado tipo="entidad" :valor="$entidad->estado_verificacion" style="font-size:12px;padding:6px 12px" />
  </x-encabezado>

  <div class="grilla-principal">
    <section class="tarjeta tarjeta--relleno pila">
      <div class="datos">
        <div><p class="dato__etiqueta">NIT</p><p class="dato__valor">{{ $entidad->nit ?? '—' }}</p></div>
        <div><p class="dato__etiqueta">Teléfono</p><p class="dato__valor">{{ $entidad->telefono_contacto ?? '—' }}</p></div>
        <div><p class="dato__etiqueta">Administrador</p><p class="dato__valor">{{ $entidad->administrador->correo }}</p></div>
        <div><p class="dato__etiqueta">Trabajadores</p><p class="dato__valor">{{ $entidad->trabajadores_count }}</p></div>
        <div><p class="dato__etiqueta">Calificación</p><p class="dato__valor">{{ $entidad->calificacion_promedio ? number_format($entidad->calificacion_promedio, 1, ',', '') . ' ★' : 'Sin calificar' }}</p></div>
      </div>
      <hr class="linea" style="margin:0">
      <div>
        <p class="dato__etiqueta">Descripción</p>
        <p>{{ $entidad->descripcion ?: 'Sin descripción.' }}</p>
      </div>
      <div>
        <p class="dato__etiqueta">Certificado de idoneidad</p>
        @if ($entidad->certificado_url)
          <a class="chip" href="{{ Storage::disk(config('filesystems.archivos', 'public'))->url($entidad->certificado_url) }}" target="_blank"><x-icono nombre="archivo" /> Abrir certificado (PDF)</a>
        @else
          <p class="texto-suave">No ha subido el certificado.</p>
        @endif
      </div>
      @if ($entidad->motivo_rechazo)
        <div class="alerta alerta-error" style="margin:0"><x-icono nombre="alerta" /> <span>Motivo del rechazo: {{ $entidad->motivo_rechazo }}</span></div>
      @endif
    </section>

    <aside>
      @if ($entidad->estado_verificacion === 'PENDIENTE')
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Decisión</h3></div>
          <div class="tarjeta__cuerpo formulario">
            <form action="{{ route('admin.entidades.verificar', $entidad) }}" method="POST">
              @csrf <button class="boton boton--principal boton--ancho boton--grande"><x-icono nombre="escudo" /> Verificar entidad</button>
            </form>
            <hr class="linea" style="margin:4px 0">
            <form action="{{ route('admin.entidades.rechazar', $entidad) }}" method="POST" class="formulario">
              @csrf
              <div class="campo">
                <label for="motivo">Motivo del rechazo</label>
                <textarea id="motivo" name="motivo" placeholder="La entidad lo verá para corregir">{{ old('motivo') }}</textarea>
              </div>
              <button class="boton boton--peligro boton--ancho">Rechazar</button>
            </form>
          </div>
        </section>
      @else
        <section class="tarjeta tarjeta--relleno">
          <div class="nota"><x-icono nombre="info" /> <span>Solo las entidades <strong>en revisión</strong> se pueden verificar o rechazar.</span></div>
        </section>
      @endif
    </aside>
  </div>
@endsection
