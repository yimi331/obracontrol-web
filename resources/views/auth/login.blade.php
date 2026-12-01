<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#f0f1ed">
  <title>Iniciar sesión | Obra Control</title>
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
      <a class="help-link" href="mailto:soporte@obrasl.com">
        <span class="help-icon">?</span>
        ¿Necesitas ayuda?
      </a>
    </header>

    <main class="main-content">
      <section class="intro-column" aria-label="Información de Obra Control">
        <div class="hero-card">
          <img class="hero-image" src="{{ asset('img/fotos/login.jpg') }}" alt="Estructura de una obra de construcción en progreso">
          <div class="hero-shade"></div>
          <span class="eyebrow hero-eyebrow">GESTIÓN DE CONSTRUCCIÓN</span>
          <div class="hero-copy">
            <h1>Cada obra,<br>bajo control.</h1>
            <p>Conecta el trabajo en campo con las decisiones de tu equipo. Una visión compartida de cada proyecto.</p>
          </div>
        </div>

        <div class="field-note">
          <div class="team-photo" role="img" aria-label="Equipo de profesionales revisando planos"></div>
          <div>
            <h2>Del terreno a la oficina.</h2>
            <p>Avances, documentos y equipos conectados en un mismo espacio de trabajo.</p>
          </div>
        </div>
      </section>

      <section class="login-column" aria-labelledby="welcome-title">
        <div class="login-inner">
          <p class="eyebrow">OBRA CONTROL / ACCESO</p>
          <h2 id="welcome-title">Bienvenido de nuevo.</h2>
          <p class="login-subtitle">Inicia sesión para continuar con tus proyectos.</p>

          {{-- Mensajes de la sesión: "Cerraste sesión", errores de la base de datos... --}}
          <x-alerta />

          <form class="login-form" action="{{ route('login.store') }}" method="POST" novalidate>
            {{-- Token de seguridad: Laravel rechaza cualquier POST que no lo tenga --}}
            @csrf

            <label for="correo">Correo electrónico</label>
            <input id="correo" name="correo" type="email" placeholder="nombre@empresa.com"
                   autocomplete="username" value="{{ old('correo', $correoRecordado) }}" required {{ $correoRecordado ? '' : 'autofocus' }}>

            <label for="password">Contraseña</label>
            <div class="password-wrap">
              <input id="password" name="password" type="password" placeholder="Introduce tu contraseña"
                     autocomplete="current-password" required {{ $correoRecordado ? 'autofocus' : '' }}>
              <button class="toggle-password" type="button" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg>
              </button>
            </div>

            <div class="form-options">
              <a href="{{ route('password.request') }}" class="forgot-link" id="enlace-olvide">¿Olvidaste tu contraseña?</a>
            </div>

            <button class="submit-button" type="submit">
              <span>Iniciar sesión</span>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 5l7 7-7 7"/></svg>
            </button>

            {{-- Errores del formulario (correo vacío, contraseña incorrecta, demasiados intentos...) --}}
            @if ($errors->any())
              <p class="mensaje-login mensaje-login--error" role="alert">{{ $errors->first() }}</p>
            @endif
          </form>

          @if ($conGoogle)
            <div class="separador-o"><span>o</span></div>
            <a class="boton-google" href="{{ route('google.redirigir') }}">
              <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.6 13.3l7.9 6.2C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.4c-.5 2.9-2.2 5.3-4.6 7l7.2 5.6c4.2-3.9 7.1-9.6 7.1-17.1z"/><path fill="#FBBC05" d="M10.5 28.5c-.5-1.4-.8-2.9-.8-4.5s.3-3.1.8-4.5l-7.9-6.2C.9 16.6 0 20.2 0 24s.9 7.4 2.6 10.7l7.9-6.2z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.2-5.6c-2 1.4-4.7 2.3-8.7 2.3-6.3 0-11.6-4.1-13.5-9.9l-7.9 6.2C6.6 42.6 14.6 48 24 48z"/></svg>
              <span>Continuar con Google</span>
            </a>
          @endif

          <p class="signup-note">¿Aún no tienes cuenta? <a href="{{ route('registro') }}">Crear cuenta</a></p>
        </div>
      </section>
    </main>

    <section class="benefits" aria-label="Ventajas de Obra Control">
      <div class="benefits-lead">
        <p class="eyebrow">CLIENTES Y EQUIPOS</p>
        <h2>La confianza se construye<br>con claridad.</h2>
      </div>
      <article class="benefit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M8 12l2.5 2.5L16 9"/></svg>
        <h3>Seguimiento transparente</h3>
        <p>Avances y acuerdos visibles para mantener a todos al tanto.</p>
      </article>
      <article class="benefit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
        <h3>Acceso bajo control</h3>
        <p>Un espacio de trabajo con permisos para cada responsabilidad.</p>
      </article>
      <article class="benefit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-5l-5 3v-3H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"/><path d="M18 9h2a2 2 0 0 1 2 2v8h-4"/></svg>
        <h3>Comunicación cercana</h3>
        <p>Clientes y equipos alineados en cada etapa del proyecto.</p>
      </article>
    </section>

    <footer class="footer">
      <p>© 2026 · Obra Control</p>
      <nav aria-label="Enlaces legales">
        <a href="#">Privacidad</a>
        <a href="#">Términos de uso</a>
        <a href="#">Español · ES</a>
      </nav>
    </footer>
  </div>

  <script src="{{ asset('js/mostrar-password.js') }}"></script>
  <script>
    // "¿Olvidaste tu contraseña?" lleva el correo que esté escrito en ese momento
    document.getElementById('enlace-olvide').addEventListener('click', (e) => {
      const correo = document.getElementById('correo').value.trim();
      if (correo) e.currentTarget.href = '{{ route('password.request') }}?correo=' + encodeURIComponent(correo);
    });
  </script>
</body>
</html>
