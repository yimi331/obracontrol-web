{{--
  Páginas públicas legales: Política de privacidad (/privacidad) y
  Términos de uso (/terminos). Google las pide para publicar el
  "Iniciar sesión con Google". $tipo = 'privacidad' | 'terminos'.
--}}
@php
  $esPrivacidad = $tipo === 'privacidad';
  $titulo = $esPrivacidad ? 'Política de privacidad y tratamiento de datos' : 'Términos de uso';
  $contacto = 'soporte@obrasl.com';
  $actualizado = '30 de noviembre de 2026';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#202220">
  <title>{{ $titulo }} | ObraControl</title>
  <link rel="icon" href="{{ asset('img/logo-obra-control.png') . '?v=3' }}">
  <style>
    :root { --tinta: #292d2a; --suave: #5f645e; --linea: #d6d9d2; --fondo: #f0f1ed; --antracita: #202220; --amarillo: #ffd21f; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--tinta); background: var(--fondo); line-height: 1.6; }
    header { background: var(--antracita); }
    .barra { max-width: 860px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .marca { display: flex; align-items: center; gap: 10px; color: #fff; font-weight: 800; font-size: 18px; text-decoration: none; }
    .barra nav a { color: #d9dbd4; font-size: 14px; text-decoration: none; margin-left: 16px; }
    .barra nav a:hover { color: var(--amarillo); }
    main { max-width: 860px; margin: 0 auto; padding: 32px 20px 56px; }
    .tarjeta { background: #fff; border: 1px solid var(--linea); border-radius: 10px; padding: 28px clamp(18px, 4vw, 40px); }
    h1 { margin: 0 0 6px; font-size: clamp(24px, 4vw, 32px); line-height: 1.2; }
    .fecha { margin: 0 0 24px; color: var(--suave); font-size: 14px; }
    h2 { margin: 28px 0 8px; font-size: 18px; }
    p, li { font-size: 15px; }
    ul { padding-left: 22px; }
    a { color: #6b5a00; }
    footer { text-align: center; color: var(--suave); font-size: 13px; padding: 0 20px 32px; }
  </style>
</head>
<body>
  <header>
    <div class="barra">
      <a class="marca" href="{{ route('inicio') }}">
        <img src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="" width="36" height="36">
        <span>ObraControl</span>
      </a>
      <nav>
        <a href="{{ route('privacidad') }}">Privacidad</a>
        <a href="{{ route('terminos') }}">Términos</a>
        <a href="{{ route('login') }}">Iniciar sesión</a>
      </nav>
    </div>
  </header>

  <main>
    <article class="tarjeta">
      <h1>{{ $titulo }}</h1>
      <p class="fecha">Última actualización: {{ $actualizado }}</p>

      @if ($esPrivacidad)
        <p>
          ObraControl es una plataforma que conecta a clientes con empresas de construcción verificadas en
          Bogotá, Colombia, para gestionar solicitudes, cotizaciones y el seguimiento de cada obra.
          Esta política explica qué datos personales recogemos, para qué los usamos y cuáles son tus derechos,
          de acuerdo con la Ley 1581 de 2012 y el Decreto 1377 de 2013.
        </p>

        <h2>1. Datos que recogemos</h2>
        <ul>
          <li><strong>Datos de la cuenta:</strong> correo electrónico, contraseña (guardada cifrada, nunca en texto plano) y rol.</li>
          <li><strong>Datos de perfil:</strong> nombre o razón social, tipo de persona, número de documento o NIT y teléfono.</li>
          <li><strong>Si entras con Google:</strong> solo tu nombre y tu dirección de correo, con tu autorización.
            No accedemos a tus contactos, archivos, calendario ni a ningún otro dato de tu cuenta de Google.</li>
          <li><strong>Datos de las obras:</strong> solicitudes, cotizaciones, avances, fotos, documentos, novedades y reseñas que tú o tu equipo registren.</li>
        </ul>

        <h2>2. Para qué los usamos</h2>
        <ul>
          <li>Crear tu cuenta, permitirte iniciar sesión y mantenerla segura.</li>
          <li>Conectar tus solicitudes con las empresas y mostrar el avance de las obras a las personas que participan en ellas.</li>
          <li>Enviarte correos del servicio, como el enlace para recuperar la contraseña o avisos sobre tus obras.</li>
        </ul>
        <p>No vendemos ni alquilamos tus datos, y no los usamos para publicidad.</p>

        <h2>3. Uso de los datos de Google</h2>
        <p>
          El uso y la transferencia de la información recibida de las API de Google se ajustan a la
          <a href="https://developers.google.com/terms/api-services-user-data-policy" rel="noopener" target="_blank">Política de datos de usuario de los servicios de API de Google</a>,
          incluidos los requisitos de uso limitado. El nombre y el correo de Google se usan únicamente para
          identificarte e iniciar sesión en ObraControl.
        </p>

        <h2>4. Con quién se comparten</h2>
        <p>
          Solo con los participantes de cada obra (el cliente, la empresa y sus trabajadores asignados), en la medida
          necesaria para prestar el servicio, y con las autoridades cuando la ley lo exija.
        </p>

        <h2>5. Cuánto tiempo los guardamos</h2>
        <p>Mientras tu cuenta esté activa y el tiempo que exijan las obligaciones legales. Puedes pedir que borremos tu cuenta en cualquier momento.</p>

        <h2>6. Tus derechos</h2>
        <p>
          Puedes conocer, actualizar, rectificar y pedir la supresión de tus datos, revocar la autorización y presentar quejas
          ante la Superintendencia de Industria y Comercio. Para ejercerlos, escríbenos a
          <a href="mailto:{{ $contacto }}">{{ $contacto }}</a>. Si entraste con Google, también puedes quitar el acceso
          de ObraControl desde <a href="https://myaccount.google.com/permissions" rel="noopener" target="_blank">tu cuenta de Google</a>.
        </p>

        <h2>7. Seguridad</h2>
        <p>Las contraseñas se guardan cifradas, el acceso se controla por roles y cada persona solo ve la información de las obras en las que participa.</p>

        <h2>8. Contacto</h2>
        <p>ObraControl · Bogotá, Colombia · <a href="mailto:{{ $contacto }}">{{ $contacto }}</a></p>
      @else
        <p>
          Al crear una cuenta o usar ObraControl (la página web o la app móvil) aceptas estos términos.
          Si no estás de acuerdo, no uses el servicio.
        </p>

        <h2>1. El servicio</h2>
        <p>
          ObraControl permite a los clientes solicitar y hacer seguimiento a obras de construcción, y a las empresas
          verificadas cotizar, asignar trabajadores y registrar avances. ObraControl facilita la comunicación entre
          las partes, pero no es parte de los contratos de obra que ellas acuerden.
        </p>

        <h2>2. Tu cuenta</h2>
        <ul>
          <li>Debes dar información verdadera y mantenerla actualizada.</li>
          <li>Eres responsable de lo que se haga con tu cuenta; no compartas tu contraseña.</li>
          <li>Puedes entrar con tu correo y contraseña o con tu cuenta de Google.</li>
          <li>Las empresas deben enviar su NIT y certificado, y no pueden operar hasta que el administrador las verifique.</li>
        </ul>

        <h2>3. Uso aceptable</h2>
        <p>
          No está permitido publicar información falsa, suplantar a otras personas o empresas, subir contenido ilegal
          u ofensivo, ni intentar acceder a información de obras en las que no participas.
          Podemos suspender las cuentas que incumplan estas reglas.
        </p>

        <h2>4. Contenido</h2>
        <p>
          Los avances, fotos, documentos y reseñas que subas siguen siendo tuyos. Nos autorizas a guardarlos y mostrarlos
          a los participantes de la obra para prestar el servicio.
        </p>

        <h2>5. Responsabilidad</h2>
        <p>
          ObraControl se ofrece "tal como está". Hacemos lo posible para que funcione sin interrupciones, pero no
          respondemos por la calidad de las obras ni por los acuerdos entre clientes y empresas.
        </p>

        <h2>6. Datos personales</h2>
        <p>El tratamiento de tus datos se rige por nuestra <a href="{{ route('privacidad') }}">Política de privacidad</a>.</p>

        <h2>7. Cambios</h2>
        <p>Podemos actualizar estos términos; te avisaremos en la plataforma cuando el cambio sea importante.</p>

        <h2>8. Contacto</h2>
        <p>ObraControl · Bogotá, Colombia · <a href="mailto:{{ $contacto }}">{{ $contacto }}</a></p>
      @endif
    </article>
  </main>

  <footer>© 2026 · ObraControl</footer>
</body>
</html>
