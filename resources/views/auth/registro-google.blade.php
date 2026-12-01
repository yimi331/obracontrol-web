{{--
  Correo de Google que todavía no tiene cuenta: se le piden los datos del
  cliente que Google no da. El correo viene de Google y no se puede cambiar.
--}}
@extends('layouts.acceso')

@section('titulo', 'Completa tu registro')

@section('formulario')
  <p class="eyebrow">OBRA CONTROL / CUENTA CON GOOGLE</p>
  <h2>Ya casi terminas.</h2>
  <p class="login-subtitle">
    Vas a crear tu cuenta de cliente con <strong>{{ $correo }}</strong>.
    Completa estos datos una sola vez; después podrás entrar con el botón de Google
    o con tu correo y la contraseña que crees aquí.
  </p>

  <x-alerta />

  <form class="login-form" action="{{ route('registro.google.store') }}" method="POST" novalidate>
    @csrf

    <label for="tipo_persona">Tipo de persona</label>
    <select id="tipo_persona" name="tipo_persona" class="campo-select">
      <option value="NATURAL" @selected(old('tipo_persona', 'NATURAL') === 'NATURAL')>Persona natural</option>
      <option value="JURIDICA" @selected(old('tipo_persona') === 'JURIDICA')>Persona jurídica (empresa)</option>
    </select>
    @error('tipo_persona', 'cliente') <small class="error">{{ $message }}</small> @enderror

    <label for="nombre_razon_social">Nombre completo o razón social</label>
    <input id="nombre_razon_social" name="nombre_razon_social" type="text" placeholder="Nombre y apellido"
           value="{{ old('nombre_razon_social', $nombre) }}" autocomplete="name">
    @error('nombre_razon_social', 'cliente') <small class="error">{{ $message }}</small> @enderror

    <label for="documento">Cédula o NIT</label>
    <input id="documento" name="documento" type="text" placeholder="1020304050" inputmode="numeric"
           value="{{ old('documento') }}" autofocus>
    @error('documento', 'cliente') <small class="error">{{ $message }}</small> @enderror

    <label for="telefono">Celular</label>
    <input id="telefono" name="telefono" type="tel" placeholder="+57 300 000 0000"
           value="{{ old('telefono') }}" autocomplete="tel">
    @error('telefono', 'cliente') <small class="error">{{ $message }}</small> @enderror

    <label for="password">Crea una contraseña</label>
    <div class="password-wrap">
      <input id="password" name="password" type="password" placeholder="Mínimo 8 caracteres, con letras y números"
             autocomplete="new-password">
      <button class="toggle-password" type="button" aria-label="Mostrar contraseña" title="Mostrar contraseña">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
      </button>
    </div>
    @error('password', 'cliente') <small class="error error--clave">{{ $message }}</small> @enderror

    <label class="acepto">
      <input type="checkbox" name="acepta_politica" value="1" @checked(old('acepta_politica'))>
      <span>Acepto los Términos de uso y la Política de privacidad, y autorizo el tratamiento de mis datos personales.</span>
    </label>
    @error('acepta_politica', 'cliente') <small class="error">{{ $message }}</small> @enderror

    <button class="submit-button" type="submit" style="margin-top: 8px">
      <span>Crear mi cuenta</span>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7"/></svg>
    </button>
  </form>

  <script src="{{ asset('js/mostrar-password.js') }}"></script>

  <p class="signup-note">¿Eres una empresa? <a href="{{ route('registro') }}">Regístrala aquí</a></p>
@endsection
