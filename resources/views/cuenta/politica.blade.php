@extends('layouts.app')
@section('titulo', 'Política de tratamiento de datos')

@section('contenido')
  <x-encabezado titulo="Política de tratamiento de datos" :sobretitulo="'Versión ' . $version"
                subtitulo="Antes de continuar, lee y acepta cómo tratamos tus datos personales (Ley 1581 de 2012)." />

  <div class="grilla-principal">
    <section class="tarjeta tarjeta--relleno pila">
      <p>ObraControl trata tus datos personales (nombre, correo, teléfono, foto, documentos y evidencias de obra) con el fin de gestionar las solicitudes, cotizaciones y obras en las que participas.</p>
      <p>Como titular puedes consultar, actualizar, rectificar y pedir la supresión de tus datos en cualquier momento. Las fotos de los trabajadores y los documentos de identidad se tratan como datos privados.</p>
      <p class="texto-mini">Texto provisional: reemplazar por la política oficial del proyecto.</p>
    </section>

    <aside class="tarjeta">
      <div class="tarjeta__cuerpo">
        <form action="{{ route('cuenta.politica.aceptar') }}" method="POST" class="formulario">
          @csrf
          <label class="casilla">
            <input type="checkbox" name="acepta_politica" value="1">
            <span>Acepto la política y autorizo el tratamiento de mis datos personales.</span>
          </label>
          @error('acepta_politica') <span class="error" style="color:var(--rojo-texto);font-size:12px">{{ $message }}</span> @enderror
          <button type="submit" class="boton boton--principal boton--ancho">Continuar</button>
        </form>
      </div>
    </aside>
  </div>
@endsection
