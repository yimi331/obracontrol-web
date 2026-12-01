@extends('layouts.app')
@section('titulo', 'Perfil de la entidad')

@section('contenido')
  <x-encabezado titulo="Perfil de la entidad" subtitulo="Así te presentas a los clientes. Con estos datos el administrador verifica tu entidad.">
    <x-estado tipo="entidad" :valor="$entidad->estado_verificacion" style="font-size:12px;padding:6px 12px" />
  </x-encabezado>

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Datos de la empresa</h3></div>
      <div class="tarjeta__cuerpo">
        <form action="{{ route('entidad.perfil.update') }}" method="POST" enctype="multipart/form-data" class="formulario">
          @csrf @method('PUT')
          <div @class(['campo', 'con-error' => $errors->has('razon_social')])>
            <label for="razon_social">Razón social</label>
            <input type="text" id="razon_social" name="razon_social" value="{{ old('razon_social', $entidad->razon_social) }}">
            @error('razon_social') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div class="filas-campos">
            <div @class(['campo', 'con-error' => $errors->has('nit')])>
              <label for="nit">NIT con dígito de verificación</label>
              <input type="text" id="nit" name="nit" value="{{ old('nit', $entidad->nit) }}" placeholder="900.123.456-7">
              @error('nit') <span class="error">{{ $message }}</span> @enderror
            </div>
            <div @class(['campo', 'con-error' => $errors->has('telefono_contacto')])>
              <label for="telefono_contacto">Teléfono de contacto público</label>
              <input type="text" id="telefono_contacto" name="telefono_contacto" value="{{ old('telefono_contacto', $entidad->telefono_contacto) }}" placeholder="+57 601 000 0000">
              @error('telefono_contacto') <span class="error">{{ $message }}</span> @enderror
            </div>
          </div>
          <div @class(['campo', 'con-error' => $errors->has('descripcion')])>
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" maxlength="500" placeholder="¿Qué tipo de obras hacen? ¿En qué zonas de Bogotá trabajan?">{{ old('descripcion', $entidad->descripcion) }}</textarea>
            <span class="ayuda">Máximo 500 caracteres. Es lo primero que leen los clientes.</span>
            @error('descripcion') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div @class(['campo', 'con-error' => $errors->has('certificado')])>
            <label for="certificado">Certificado de idoneidad (PDF)</label>
            @if ($entidad->certificado_url)
              <p style="margin-bottom:8px"><a class="chip" href="{{ Storage::disk(config('filesystems.archivos', 'public'))->url($entidad->certificado_url) }}" target="_blank"><x-icono nombre="archivo" /> Ver certificado actual</a></p>
            @endif
            <div class="archivo"><x-icono nombre="subir" /><input type="file" id="certificado" name="certificado" accept="application/pdf"></div>
            <span class="ayuda">Máximo 20 MB. Solo si lo quieres reemplazar.</span>
            @error('certificado') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div><button type="submit" class="boton boton--principal">Guardar cambios</button></div>
        </form>
      </div>
    </section>

    <aside class="pila">
      <section class="tarjeta tarjeta--relleno pila">
        <h3>Verificación</h3>
        @switch($entidad->estado_verificacion)
          @case('VERIFICADA')
            <div class="nota"><x-icono nombre="escudo" /> Tu entidad está verificada: puedes recibir solicitudes y vincular trabajadores.</div>
            @break
          @case('PENDIENTE')
            <div class="nota nota--amarilla"><x-icono nombre="reloj" /> En revisión. El administrador revisará tus datos y el certificado.</div>
            @break
          @default
            @if ($entidad->motivo_rechazo)
              <div class="alerta alerta-error" style="margin:0"><x-icono nombre="alerta" /> <span>Motivo del rechazo: {{ $entidad->motivo_rechazo }}</span></div>
            @endif
            <p class="texto-pequeno texto-suave">Para solicitarla necesitas:</p>
            <ul class="texto-pequeno" style="list-style:none;display:grid;gap:6px">
              @foreach (['nit' => 'NIT', 'certificado_url' => 'Certificado de idoneidad', 'descripcion' => 'Descripción', 'telefono_contacto' => 'Teléfono de contacto'] as $campo => $texto)
                <li style="display:flex;gap:8px;align-items:center">
                  <x-icono :nombre="filled($entidad->$campo) ? 'check' : 'equis'" style="width:15px;height:15px;color:{{ filled($entidad->$campo) ? 'var(--verde-texto)' : 'var(--rojo-texto)' }}" />
                  {{ $texto }}
                </li>
              @endforeach
            </ul>
            <form action="{{ route('entidad.perfil.verificacion') }}" method="POST">
              @csrf
              <button type="submit" class="boton boton--principal boton--ancho" @disabled(! $entidad->estaCompleta())>Solicitar verificación</button>
            </form>
        @endswitch
      </section>
      <section class="tarjeta tarjeta--relleno">
        <p class="dato__etiqueta">Cuenta del administrador</p>
        <p class="dato__valor">{{ auth()->user()->correo }}</p>
      </section>
    </aside>
  </div>
@endsection
