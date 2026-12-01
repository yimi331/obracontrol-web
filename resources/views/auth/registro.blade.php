@php
  // ¿Qué pestaña se muestra? La de cliente por defecto; si el usuario envió el
  // formulario corporativo y tuvo errores, vuelve a abrir esa.
  $tipo = old('tipo', 'cliente');

  // Devuelve lo que el usuario había escrito, pero solo en el formulario que envió
  // (los dos formularios tienen campos con el mismo nombre, como "correo").
  $viejo = fn (string $formulario, string $campo, string $defecto = '') =>
      $tipo === $formulario ? old($campo, $defecto) : $defecto;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear cuenta | ObraControl</title>
  <link rel="stylesheet" href="{{ asset('css/registro.css') }}">
  <link rel="stylesheet" href="{{ asset('css/formularios.css') }}">
</head>
<body>

  <!-- Selector de tipo de cuenta (controla toda la página solo con CSS) -->
  <input type="radio" name="tipo-cuenta" id="tipo-cliente" class="oculto" @checked($tipo === 'cliente')>
  <input type="radio" name="tipo-cuenta" id="tipo-corporativo" class="oculto" @checked($tipo === 'entidad')>

  <div class="pagina">

    <!-- ENCABEZADO -->
    <header class="encabezado">
      <div class="contenedor encabezado__contenido">
        <a href="{{ route('inicio') }}" class="logo">
          <img src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="ObraControl" class="logo__imagen">
        </a>
        <a href="mailto:soporte@obrasl.com" class="ayuda">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>
          ¿Necesitas ayuda?
        </a>
      </div>
    </header>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenedor principal">

      <!-- Columna izquierda: imagen y mensaje -->
      <section class="presentacion">
        <div class="hero">
          <span class="etiqueta">Gestión de construcción</span>
          <div class="hero__texto">
            <div class="solo-cliente">
              <h2>Tu próxima obra empieza aquí.</h2>
              <p>Encuentra empresas verificadas en Bogotá, compara propuestas y sigue cada avance de tu proyecto.</p>
            </div>
            <div class="solo-corporativo">
              <h2>Tu equipo construye. Tú tienes el control.</h2>
              <p>Centraliza solicitudes, cotizaciones y avances. Una visión compartida, del terreno a la oficina.</p>
            </div>
          </div>
        </div>

        <div class="destacado">
          <div class="destacado__imagen" role="img" aria-label="Equipo revisando planos en obra"></div>
          <div>
            <h3>Del terreno a la oficina.</h3>
            <p>Avances, documentos y equipos conectados en un mismo espacio de trabajo.</p>
          </div>
        </div>
      </section>

      <!-- Columna derecha: formulario -->
      <section class="tarjeta">
        <p class="migas">ObraControl / Registro</p>
        <h1>Construyamos el comienzo.</h1>
        <p class="subtitulo">Crea tu cuenta y elige cómo vas a usar ObraControl.</p>

        {{-- Errores que vienen de la base de datos (ej. dato repetido al mismo tiempo) --}}
        <x-alerta />

        <p class="pregunta">¿Qué tipo de cuenta necesitas?</p>
        <div class="selector">
          <label for="tipo-cliente" class="selector__opcion opcion-cliente">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Cliente
            <svg class="check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
          </label>
          <label for="tipo-corporativo" class="selector__opcion opcion-corporativo">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4M10 10h4M10 14h4"/></svg>
            Corporativo
            <svg class="check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
          </label>
        </div>
        <p class="ayuda-tipo solo-cliente">Para personas que solicitan y hacen seguimiento a su obra.</p>
        <p class="ayuda-tipo solo-corporativo">Para empresas que cotizan y gestionan obras.</p>

        <hr class="separador">

        <!-- ================= FORMULARIO CLIENTE ================= -->
        <div class="solo-cliente registro-google">
          <x-boton-google>Crear cuenta con Google</x-boton-google>
          <p class="texto-separador">o con tus datos:</p>
        </div>

        <form class="formulario solo-cliente" action="{{ route('registro.cliente') }}" method="POST" novalidate>
          @csrf
          <input type="hidden" name="tipo" value="cliente">

          <div class="campo">
            <label for="cli-tipo-persona">Tipo de persona</label>
            <select id="cli-tipo-persona" name="tipo_persona">
              <option value="NATURAL" @selected($viejo('cliente', 'tipo_persona', 'NATURAL') === 'NATURAL')>Persona natural</option>
              <option value="JURIDICA" @selected($viejo('cliente', 'tipo_persona') === 'JURIDICA')>Persona jurídica (empresa)</option>
            </select>
            @error('tipo_persona', 'cliente') <small class="error">{{ $message }}</small> @enderror
          </div>

          <div class="campo">
            <label for="cli-nombre">Nombre completo o razón social</label>
            <input type="text" id="cli-nombre" name="nombre_razon_social" placeholder="Nombre y apellido"
                   value="{{ $viejo('cliente', 'nombre_razon_social') }}" autocomplete="name">
            @error('nombre_razon_social', 'cliente') <small class="error">{{ $message }}</small> @enderror
          </div>

          <div class="fila">
            <div class="campo">
              <label for="cli-documento">Cédula o NIT</label>
              <input type="text" id="cli-documento" name="documento" placeholder="1020304050"
                     value="{{ $viejo('cliente', 'documento') }}" inputmode="numeric">
              @error('documento', 'cliente') <small class="error">{{ $message }}</small> @enderror
            </div>
            <div class="campo">
              <label for="cli-celular">Celular</label>
              <input type="tel" id="cli-celular" name="telefono" placeholder="+57 300 000 0000"
                     value="{{ $viejo('cliente', 'telefono') }}" autocomplete="tel">
              @error('telefono', 'cliente') <small class="error">{{ $message }}</small> @enderror
            </div>
          </div>

          <div class="campo">
            <label for="cli-correo">Correo electrónico</label>
            <input type="email" id="cli-correo" name="correo" placeholder="nombre@correo.com"
                   value="{{ $viejo('cliente', 'correo') }}" autocomplete="email">
            @error('correo', 'cliente') <small class="error">{{ $message }}</small> @enderror
          </div>

          <div class="campo">
            <label for="cli-clave">Contraseña</label>
            <div class="campo-clave">
              <input type="password" id="cli-clave" name="password" placeholder="Crea una contraseña" autocomplete="new-password">
              <span class="ojo toggle-password" role="button" tabindex="0" aria-label="Mostrar contraseña" title="Mostrar contraseña" style="cursor: pointer;">
                <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              </span>
            </div>
            @error('password', 'cliente')
              <small class="error">{{ $message }}</small>
            @else
              <small>Mínimo 8 caracteres; incluye letras y números.</small>
            @enderror
          </div>

          <label class="acepto">
            <input type="checkbox" name="acepta_politica" value="1" @checked($viejo('cliente', 'acepta_politica'))>
            <span>Acepto los Términos de uso y la Política de privacidad, y autorizo el tratamiento de mis datos personales.</span>
          </label>
          @error('acepta_politica', 'cliente') <p class="error error--bloque">{{ $message }}</p> @enderror

          <button type="submit" class="boton-principal">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            Crear cuenta
          </button>
        </form>

        <!-- ================= FORMULARIO CORPORATIVO ================= -->
        <form class="formulario solo-corporativo" action="{{ route('registro.entidad') }}" method="POST"
              enctype="multipart/form-data" novalidate>
          @csrf
          <input type="hidden" name="tipo" value="entidad">

          <p class="seccion">Datos de la empresa</p>
          <div class="campo">
            <label for="emp-razon">Razón social</label>
            <input type="text" id="emp-razon" name="razon_social" placeholder="Nombre legal de tu empresa"
                   value="{{ $viejo('entidad', 'razon_social') }}" autocomplete="organization">
            @error('razon_social', 'entidad') <small class="error">{{ $message }}</small> @enderror
          </div>
          <div class="fila">
            <div class="campo">
              <label for="emp-nit">NIT con dígito de verificación</label>
              <input type="text" id="emp-nit" name="nit" placeholder="900.123.456-7"
                     value="{{ $viejo('entidad', 'nit') }}">
              @error('nit', 'entidad') <small class="error">{{ $message }}</small> @enderror
            </div>
            <div class="campo">
              <label for="emp-telefono">Teléfono de contacto</label>
              <input type="tel" id="emp-telefono" name="telefono_contacto" placeholder="+57 601 000 0000"
                     value="{{ $viejo('entidad', 'telefono_contacto') }}">
              @error('telefono_contacto', 'entidad') <small class="error">{{ $message }}</small> @enderror
            </div>
          </div>
          <div class="campo">
            <label for="emp-descripcion">¿A qué se dedica la empresa?</label>
            <textarea id="emp-descripcion" name="descripcion" rows="3" maxlength="500"
                      placeholder="Ej.: Remodelaciones de cocinas y baños en Bogotá. 10 años de experiencia.">{{ $viejo('entidad', 'descripcion') }}</textarea>
            @error('descripcion', 'entidad')
              <small class="error">{{ $message }}</small>
            @else
              <small>Los clientes verán esta descripción al elegir a quién enviar su solicitud.</small>
            @enderror
          </div>
          <div class="campo">
            <label for="emp-certificado">Certificado de Cámara de Comercio (PDF)</label>
            <input type="file" id="emp-certificado" name="certificado" accept="application/pdf,.pdf">
            @error('certificado', 'entidad')
              <small class="error">{{ $message }}</small>
            @else
              <small>Certificado de existencia y representación legal, máximo 20 MB.
                @if ($tipo === 'entidad' && $errors->entidad->any()) Por seguridad, vuelve a adjuntarlo. @endif
              </small>
            @enderror
          </div>

          <hr class="separador">

          <p class="seccion">Administrador de la cuenta</p>
          <div class="campo">
            <label for="adm-correo">Correo electrónico</label>
            <input type="email" id="adm-correo" name="correo" placeholder="nombre@empresa.com"
                   value="{{ $viejo('entidad', 'correo') }}" autocomplete="email">
            @error('correo', 'entidad') <small class="error">{{ $message }}</small> @enderror
          </div>
          <div class="campo">
            <label for="adm-clave">Contraseña</label>
            <div class="campo-clave">
              <input type="password" id="adm-clave" name="password" placeholder="Crea una contraseña" autocomplete="new-password">
              <span class="ojo toggle-password" role="button" tabindex="0" aria-label="Mostrar contraseña" title="Mostrar contraseña" style="cursor: pointer;">
                <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              </span>
            </div>
            @error('password', 'entidad')
              <small class="error">{{ $message }}</small>
            @else
              <small>Mínimo 8 caracteres; incluye letras y números.</small>
            @enderror
          </div>
          <div class="aviso">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="M9 12l2 2 4-4"/></svg>
            <span>Las cuentas corporativas se validan: el administrador revisa el NIT y el certificado antes de activarla. Podrás iniciar sesión cuando tu empresa quede verificada.</span>
          </div>
          <label class="acepto">
            <input type="checkbox" name="acepta_politica" value="1" @checked($viejo('entidad', 'acepta_politica'))>
            <span>Acepto los Términos de uso y la Política de privacidad, y autorizo el tratamiento de mis datos personales.</span>
          </label>
          @error('acepta_politica', 'entidad') <p class="error error--bloque">{{ $message }}</p> @enderror

          <button type="submit" class="boton-principal">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            Crear cuenta
          </button>
        </form>

        <p class="ya-tienes">¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión →</a></p>
      </section>
    </main>

    <!-- FRANJA DE BENEFICIOS -->
    <section class="beneficios">
      <div class="contenedor beneficios__grilla">
        <div>
          <p class="migas">Clientes y equipos</p>
          <h2 class="beneficios__titulo">La confianza se construye con claridad.</h2>
        </div>
        <div class="beneficio">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 2h6v4H9z"/><path d="M9 14l2 2 4-4"/></svg>
          <h3>Seguimiento transparente</h3>
          <p>Avances y acuerdos visibles para mantener a todos al tanto.</p>
        </div>
        <div class="beneficio">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="M9 12l2 2 4-4"/></svg>
          <h3>Acceso bajo control</h3>
          <p>Un espacio de trabajo con permisos para cada responsabilidad.</p>
        </div>
        <div class="beneficio">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
          <h3>Contacto y trazabilidad</h3>
          <p>Solicitudes y cotizaciones claras. Teléfono de contacto de cada entidad.</p>
        </div>
      </div>
    </section>

    <!-- PIE DE PÁGINA -->
    <footer class="pie">
      <div class="contenedor pie__contenido">
        <span>© 2026 ObraControl</span>
        <nav>
          <a href="{{ route('privacidad') }}">Privacidad</a>
          <a href="{{ route('terminos') }}">Términos de uso</a>
          <a href="#">Español · Colombia</a>
        </nav>
      </div>
    </footer>

  </div>
  <script src="{{ asset('js/mostrar-password.js') }}"></script>
</body>
</html>
