@extends('layouts.app')
@section('titulo', 'Cambiar contraseña')

@section('contenido')
  <x-encabezado titulo="Cambiar contraseña"
                :subtitulo="$obligatorio ? 'Te asignaron una contraseña temporal. Crea una nueva para empezar a usar ObraControl.' : 'Usa una contraseña que no uses en otros sitios.'" />

  <div class="grilla-principal">
    <section class="tarjeta">
      <div class="tarjeta__cuerpo">
        <form action="{{ route('cuenta.password.update') }}" method="POST" class="formulario formulario--angosto">
          @csrf @method('PUT')
          <div @class(['campo', 'con-error' => $errors->has('password_actual')])>
            <label for="password_actual">{{ $obligatorio ? 'Contraseña temporal' : 'Contraseña actual' }}</label>
            <input type="password" id="password_actual" name="password_actual" autocomplete="current-password">
            @error('password_actual') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div @class(['campo', 'con-error' => $errors->has('password')])>
            <label for="password">Nueva contraseña</label>
            <input type="password" id="password" name="password" autocomplete="new-password">
            <span class="ayuda">Mínimo 8 caracteres, con letras y números.</span>
            @error('password') <span class="error">{{ $message }}</span> @enderror
          </div>
          <div class="campo">
            <label for="password_confirmation">Repite la nueva contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
          </div>
          <div><button type="submit" class="boton boton--principal">Guardar contraseña</button></div>
        </form>
      </div>
    </section>
    <aside class="tarjeta tarjeta--relleno pila">
      <h3>Consejos</h3>
      <div class="nota"><x-icono nombre="llave" /> <span>Combina palabras, números y mayúsculas. Entre más larga, mejor.</span></div>
      <div class="nota"><x-icono nombre="escudo" /> <span>Nadie de ObraControl te pedirá tu contraseña.</span></div>
    </aside>
  </div>
@endsection
