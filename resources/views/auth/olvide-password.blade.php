@extends('layouts.acceso')

@section('titulo', 'Recuperar contraseña')

@section('formulario')
  <p class="eyebrow">OBRA CONTROL / RECUPERAR ACCESO</p>
  <h2>¿Olvidaste tu contraseña?</h2>
  <p class="login-subtitle">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva.</p>

  <x-alerta />

  <form class="login-form" action="{{ route('password.email') }}" method="POST" novalidate>
    @csrf

    <label for="correo">Correo electrónico</label>
    <input id="correo" name="correo" type="email" placeholder="nombre@empresa.com"
           autocomplete="username" value="{{ old('correo', $correo) }}" required autofocus>

    <button class="submit-button" type="submit" style="margin-top: 8px">
      <span>Enviar enlace</span>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7"/></svg>
    </button>

    @if ($errors->any())
      <p class="mensaje-login mensaje-login--error" role="alert">{{ $errors->first() }}</p>
    @endif
  </form>

  <p class="signup-note">¿La recordaste? <a href="{{ route('login') }}">Iniciar sesión</a></p>
@endsection
