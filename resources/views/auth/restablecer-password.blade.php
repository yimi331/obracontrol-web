@extends('layouts.acceso')

@section('titulo', 'Crear contraseña nueva')

@section('formulario')
  <p class="eyebrow">OBRA CONTROL / RECUPERAR ACCESO</p>
  <h2>Crea una contraseña nueva.</h2>
  <p class="login-subtitle">Mínimo 8 caracteres, con letras y números.</p>

  <x-alerta />

  <form class="login-form" action="{{ route('password.update') }}" method="POST" novalidate>
    @csrf
    {{-- El token viene en el enlace del correo; Laravel lo compara con el guardado --}}
    <input type="hidden" name="token" value="{{ $token }}">

    <label for="correo">Correo electrónico</label>
    <input id="correo" name="correo" type="email" placeholder="nombre@empresa.com"
           autocomplete="username" value="{{ old('correo', $correo) }}" required>

    <label for="password">Contraseña nueva</label>
    <div class="password-wrap">
      <input id="password" name="password" type="password" placeholder="Contraseña nueva"
             autocomplete="new-password" required autofocus>
      <button class="toggle-password" type="button" aria-label="Mostrar contraseña" title="Mostrar contraseña">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
      </button>
    </div>

    <label for="password_confirmation">Repite la contraseña</label>
    <div class="password-wrap">
      <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Repite la contraseña"
             autocomplete="new-password" required>
      <button class="toggle-password" type="button" aria-label="Mostrar contraseña" title="Mostrar contraseña">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
      </button>
    </div>

    <button class="submit-button" type="submit">
      <span>Guardar contraseña</span>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7"/></svg>
    </button>

    @if ($errors->any())
      <p class="mensaje-login mensaje-login--error" role="alert">{{ $errors->first() }}</p>
    @endif
  </form>
@endsection
