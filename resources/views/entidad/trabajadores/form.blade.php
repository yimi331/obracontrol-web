{{-- Crear y editar. Al editar no se cambia el correo (es la cuenta de acceso). --}}
@extends('layouts.app')
@section('titulo', $trabajador->exists ? 'Editar trabajador' : 'Registrar trabajador')

@section('contenido')
  <x-encabezado :titulo="$trabajador->exists ? 'Editar trabajador' : 'Registrar trabajador'"
                :subtitulo="$trabajador->exists ? $trabajador->nombre : 'Se crea su cuenta con una contraseña temporal que verás una sola vez.'"
                :volver="['texto' => 'Trabajadores', 'url' => route('entidad.trabajadores.index')]" />

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cuerpo">
        <form method="POST" enctype="multipart/form-data" class="formulario"
              action="{{ $trabajador->exists ? route('entidad.trabajadores.update', $trabajador) : route('entidad.trabajadores.store') }}">
          @csrf
          @if ($trabajador->exists) @method('PUT') @endif

          <div @class(['campo', 'con-error' => $errors->has('nombre')])>
            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $trabajador->nombre) }}" placeholder="Nombre y apellido">
            @error('nombre') <span class="error">{{ $message }}</span> @enderror
          </div>

          @unless ($trabajador->exists)
            <div @class(['campo', 'con-error' => $errors->has('correo')])>
              <label for="correo">Correo electrónico</label>
              <input type="email" id="correo" name="correo" value="{{ old('correo') }}" placeholder="nombre@empresa.com">
              <span class="ayuda">Con este correo inicia sesión.</span>
              @error('correo') <span class="error">{{ $message }}</span> @enderror
            </div>
          @endunless

          <div @class(['campo', 'con-error' => $errors->has('foto')])>
            <label for="foto">Foto {{ $trabajador->exists ? '(solo si la quieres cambiar)' : '' }}</label>
            @if ($trabajador->exists)
              <img class="persona__foto" style="width:64px;height:64px;margin-bottom:10px" src="{{ Storage::disk(config('filesystems.archivos', 'public'))->url($trabajador->foto_url) }}" alt="">
            @endif
            <div class="archivo"><x-icono nombre="foto" /><input type="file" id="foto" name="foto" accept="image/*"></div>
            <span class="ayuda">Obligatoria: el cliente ve quién llega a su obra. Máximo 10 MB.</span>
            @error('foto') <span class="error">{{ $message }}</span> @enderror
          </div>

          <label class="casilla">
            <input type="checkbox" name="es_lider" value="1" @checked(old('es_lider', $trabajador->es_lider))>
            <span><strong>Puede ser líder de obra</strong><br><span class="texto-mini">Podrás asignarlo como responsable de una obra completa.</span></span>
          </label>

          <div class="grupo-botones">
            <button type="submit" class="boton boton--principal">{{ $trabajador->exists ? 'Guardar cambios' : 'Registrar y generar contraseña' }}</button>
            <a href="{{ route('entidad.trabajadores.index') }}" class="boton boton--texto">Cancelar</a>
          </div>
        </form>
      </div>
    </section>

    <aside class="tarjeta tarjeta--relleno pila">
      <h3>Cómo entra el trabajador</h3>
      <div class="nota"><x-icono nombre="llave" /> <span>Le entregas el correo y la contraseña temporal.</span></div>
      <div class="nota"><x-icono nombre="escudo" /> <span>Al entrar por primera vez, cambia la contraseña y acepta la política de datos.</span></div>
      <div class="nota"><x-icono nombre="cronograma" /> <span>Ve las actividades que le asignes y, si es líder, registra los avances de la obra.</span></div>
    </aside>
  </div>
@endsection
