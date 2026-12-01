@extends('layouts.app')
@section('titulo', 'Mi perfil')

@section('contenido')
  <x-encabezado titulo="Mi perfil" subtitulo="Tus datos de contacto para las entidades con las que trabajes." />

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cabecera"><h3>Datos de contacto</h3></div>
      <div class="tarjeta__cuerpo">
        <form action="{{ route('cliente.perfil.update') }}" method="POST" class="formulario">
          @csrf @method('PUT')
          <div @class(['campo', 'con-error' => $errors->has('nombre_razon_social')])>
            <label for="nombre_razon_social">Nombre o razón social</label>
            <input type="text" id="nombre_razon_social" name="nombre_razon_social" value="{{ old('nombre_razon_social', $cliente->nombre_razon_social) }}">
            @error('nombre_razon_social') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div @class(['campo', 'con-error' => $errors->has('telefono')])>
            <label for="telefono">Teléfono o celular</label>
            <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono) }}">
            @error('telefono') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div><button type="submit" class="boton boton--principal">Guardar cambios</button></div>
        </form>
      </div>
    </section>

    <aside class="tarjeta tarjeta--relleno">
      <div class="pila">
        <div><p class="dato__etiqueta">Tipo de persona</p><p class="dato__valor">{{ $cliente->tipo_persona === 'JURIDICA' ? 'Persona jurídica' : 'Persona natural' }}</p></div>
        <div><p class="dato__etiqueta">Documento</p><p class="dato__valor">{{ $cliente->documento }}</p></div>
        <div><p class="dato__etiqueta">Correo de acceso</p><p class="dato__valor">{{ auth()->user()->correo }}</p></div>
        <div class="nota"><x-icono nombre="info" /> El documento y el tipo de persona te identifican; si hay un error, pide la corrección al administrador.</div>
      </div>
    </aside>
  </div>
@endsection
