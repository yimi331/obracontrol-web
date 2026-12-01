{{--
  Layout de las páginas de acceso sin sesión que no son el login ni el registro
  (por ahora: "¿Olvidaste tu contraseña?" y "Crear contraseña nueva").
  Mismo diseño que auth/login.blade.php: foto a la izquierda y formulario a la derecha.

  Uso:
    @extends('layouts.acceso')
    @section('titulo', 'Título de la pestaña')
    @section('formulario') ... @endsection
--}}
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#f0f1ed">
  <title>@yield('titulo') | Obra Control</title>
  <link rel="icon" href="{{ asset('img/logo-obra-control.png') . '?v=3' }}">
  <link rel="stylesheet" href="{{ asset('css/index.css') }}">
  <link rel="stylesheet" href="{{ asset('css/formularios.css') }}">
</head>
<body>
  <div class="page-shell">
    <header class="topbar">
      <a class="brand" href="{{ route('inicio') }}" aria-label="ObraControl, inicio">
        <img class="brand-logo" src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="Logo Obra Control">
        <span class="brand-name">ObraControl</span>
      </a>
      <a class="help-link" href="{{ route('login') }}">← Volver a iniciar sesión</a>
    </header>

    <main class="main-content">
      <section class="intro-column" aria-label="Información de Obra Control">
        <div class="hero-card">
          <img class="hero-image" src="{{ asset('img/fotos/acceso.jpg') }}" alt="Casa moderna terminada">
          <div class="hero-shade"></div>
          <span class="eyebrow hero-eyebrow">GESTIÓN DE CONSTRUCCIÓN</span>
          <div class="hero-copy">
            <h1>Cada obra,<br>bajo control.</h1>
            <p>Conecta el trabajo en campo con las decisiones de tu equipo. Una visión compartida de cada proyecto.</p>
          </div>
        </div>
      </section>

      <section class="login-column">
        <div class="login-inner">
          @yield('formulario')
        </div>
      </section>
    </main>

    <footer class="footer">
      <p>© {{ date('Y') }} · Obra Control</p>
    </footer>
  </div>

  <script src="{{ asset('js/mostrar-password.js') }}"></script>
</body>
</html>
