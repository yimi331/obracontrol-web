{{--
  Página pública de ObraControl (la primera que se ve al entrar a "/").
  Presenta qué es ObraControl, quiénes somos y cómo funciona, y lleva al
  login o al registro. No necesita sesión; si ya hay sesión, el botón
  principal lleva al panel del usuario.

  Los textos de "Quiénes somos" son un punto de partida: el equipo puede
  cambiarlos aquí mismo.
--}}
@php
  $usuario = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#202220">
  <meta name="description" content="ObraControl conecta a clientes con empresas de construcción verificadas en Bogotá: solicitudes, cotizaciones y seguimiento de la obra en un solo lugar.">
  <title>ObraControl | Cada obra, bajo control</title>
  <link rel="icon" href="{{ asset('img/logo-obra-control.png') . '?v=3' }}">
  <link rel="stylesheet" href="{{ asset('css/inicio.css') }}">
</head>
<body>

  <!-- ================= MENÚ ================= -->
  <header class="menu">
    <div class="contenedor menu__contenido">
      <a class="marca" href="{{ route('inicio') }}" aria-label="ObraControl, inicio">
        <img src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="" width="44" height="44">
        <span>ObraControl</span>
      </a>

      <nav class="menu__enlaces" aria-label="Secciones">
        <a href="#quienes-somos">Quiénes somos</a>
        <a href="#servicios">Servicios</a>
        <a href="#como-funciona">Cómo funciona</a>
        <a href="#empresas">Empresas</a>
        <a href="#app">App</a>
        <a href="#preguntas">Preguntas</a>
      </nav>

      <div class="menu__acciones">
        @if ($usuario)
          <a class="boton boton--amarillo" href="{{ route($usuario->rutaInicio()) }}">Ir a mi panel</a>
        @else
          <a class="boton boton--borde" href="{{ route('login') }}">Iniciar sesión</a>
          <a class="boton boton--amarillo" href="{{ route('registro') }}">Crear cuenta</a>
        @endif
      </div>
    </div>
  </header>

  <main>
    <!-- ================= PORTADA ================= -->
    <section class="portada">
      <img class="portada__foto" src="{{ asset('img/fotos/portada-inicio.jpg') }}" alt="" fetchpriority="high">
      <div class="portada__sombra"></div>
      <div class="contenedor portada__contenido">
        <p class="etiqueta etiqueta--clara">GESTIÓN DE OBRAS · BOGOTÁ</p>
        <h1>Cada obra,<br>bajo control.</h1>
        <p class="portada__texto">
          ObraControl conecta a quienes necesitan una obra con empresas de construcción verificadas.
          Pide cotizaciones, compáralas y sigue el avance de tu obra con fotos, sin llamadas ni papeles perdidos.
        </p>
        <div class="portada__botones">
          @if ($usuario)
            <a class="boton boton--amarillo boton--grande" href="{{ route($usuario->rutaInicio()) }}">Ir a mi panel →</a>
          @else
            <a class="boton boton--amarillo boton--grande" href="{{ route('registro') }}">Crear mi cuenta →</a>
            <a class="boton boton--claro boton--grande" href="{{ route('login') }}">Ya tengo cuenta</a>
          @endif
        </div>
      </div>
    </section>

    <!-- ================= QUIÉNES SOMOS ================= -->
    <section class="seccion" id="quienes-somos">
      <div class="contenedor dos-columnas">
        <div>
          <p class="etiqueta">QUIÉNES SOMOS</p>
          <h2>Hacemos que construir o remodelar sea claro para todos.</h2>
          <p>
            ObraControl nació de una idea sencilla: cuando alguien contrata una obra, debería saber
            con quién está tratando, cuánto le va a costar y cómo va el trabajo, sin depender de una llamada.
          </p>
          <p>
            Por eso reunimos en un mismo lugar a clientes y empresas contratistas: el cliente publica lo que necesita,
            las empresas verificadas le envían cotizaciones detalladas y, una vez acuerdan, todo el equipo de la obra
            reporta su avance con fotos y fechas.
          </p>

          <div class="tarjetas-mini">
            <article class="tarjeta-mini">
              <h3>Misión</h3>
              <p>Dar transparencia a cada obra, conectando clientes y empresas con información clara en cada etapa.</p>
            </article>
            <article class="tarjeta-mini">
              <h3>Visión</h3>
              <p>Ser la plataforma de confianza para contratar y seguir obras de construcción en Colombia.</p>
            </article>
          </div>
        </div>

        <figure class="foto-marco">
          <img src="{{ asset('img/fotos/quienes-somos.jpg') }}" alt="Arquitecto dibujando los planos de una obra" loading="lazy" width="1000" height="1250">
        </figure>
      </div>
    </section>

    <!-- ================= SERVICIOS ================= -->
    <section class="seccion seccion--clara" id="servicios">
      <div class="contenedor">
        <p class="etiqueta">SERVICIOS</p>
        <h2>Construcción y remodelación, en un solo lugar.</h2>
        <p class="seccion__intro">Las empresas de ObraControl se dedican a dos tipos de trabajo: construir obra nueva y remodelar lo que ya existe.</p>
        @php
          $servicios = [
            ['servicio-estructura', 'Construcción', 'Obra nueva, ampliaciones, estructura y mampostería: desde los cimientos hasta la entrega.'],
            ['servicio-cocinas', 'Remodelación', 'Cocinas, baños, pisos, pintura, drywall y redes: renueva tu casa, apartamento o local.'],
          ];
        @endphp
        <div class="servicios">
          @foreach ($servicios as [$foto, $titulo, $texto])
            <article class="servicio">
              <img src="{{ asset("img/fotos/{$foto}.jpg") }}" alt="" loading="lazy" width="800" height="600">
              <div class="servicio__texto">
                <h3>{{ $titulo }}</h3>
                <p>{{ $texto }}</p>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ================= VALORES ================= -->
    <section class="seccion seccion--oscura">
      <div class="contenedor">
        <p class="etiqueta etiqueta--clara">EN QUÉ CREEMOS</p>
        <h2>La confianza se construye con claridad.</h2>
        <div class="valores">
          <article class="valor">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
            <h3>Empresas verificadas</h3>
            <p>Cada empresa pasa una revisión de su NIT y su certificado de Cámara de Comercio antes de poder recibir solicitudes.</p>
          </article>
          <article class="valor">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M8 12l2.5 2.5L16 9"/></svg>
            <h3>Precios claros</h3>
            <p>Las cotizaciones llegan detalladas por materiales y mano de obra, para comparar sin sorpresas.</p>
          </article>
          <article class="valor">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 16-5-5-8 8"/></svg>
            <h3>Avance con evidencias</h3>
            <p>El equipo de la obra reporta cada avance con fotos; el cliente lo ve desde la web o el celular.</p>
          </article>
          <article class="valor">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <h3>Tus datos protegidos</h3>
            <p>Tratamos la información personal según la Ley 1581 de 2012 de protección de datos.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- ================= CÓMO FUNCIONA ================= -->
    <section class="seccion" id="como-funciona">
      <div class="contenedor">
        <p class="etiqueta">CÓMO FUNCIONA</p>
        <h2>De la idea a la entrega, en cuatro pasos.</h2>
        <ol class="pasos">
          <li class="paso">
            <span class="paso__numero">1</span>
            <h3>Describe tu obra</h3>
            <p>Cuenta qué necesitas, dónde y tu presupuesto estimado. Puedes adjuntar fotos o planos.</p>
          </li>
          <li class="paso">
            <span class="paso__numero">2</span>
            <h3>Recibe cotizaciones</h3>
            <p>Envía la solicitud a las empresas verificadas que elijas y compara sus propuestas.</p>
          </li>
          <li class="paso">
            <span class="paso__numero">3</span>
            <h3>Sigue el avance</h3>
            <p>Al aceptar una cotización, la empresa publica el cronograma y reporta cada avance con fotos.</p>
          </li>
          <li class="paso">
            <span class="paso__numero">4</span>
            <h3>Recibe y califica</h3>
            <p>Cuando la obra termina, calificas a la empresa para ayudar a otros clientes a elegir.</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- ================= EMPRESAS VERIFICADAS (de la base de datos) ================= -->
    @if ($empresas->isNotEmpty())
      <section class="seccion seccion--clara" id="empresas">
        <div class="contenedor">
          <div class="seccion__cabecera">
            <div>
              <p class="etiqueta">EMPRESAS VERIFICADAS</p>
              <h2>Contratistas que ya pasaron la revisión.</h2>
            </div>
            @guest
              <a class="boton boton--borde" href="{{ route('registro') }}">Ver todas al crear tu cuenta →</a>
            @endguest
          </div>
          <div class="empresas">
            @foreach ($empresas as $empresa)
              <article class="empresa">
                <div class="empresa__cabecera">
                  <span class="empresa__avatar" aria-hidden="true">
                    {{-- Iniciales de las dos primeras palabras ("Hábitat Obras S.A.S." → HO) --}}
                    {{ collect(preg_split('/\s+/u', $empresa->razon_social))->filter(fn ($p) => preg_match('/^\p{L}/u', $p) && ! str_contains($p, '.'))->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') }}
                  </span>
                  <div>
                    <h3>{{ $empresa->razon_social }}</h3>
                    <span class="sello">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                      Verificada
                    </span>
                  </div>
                </div>
                <p>{{ \Illuminate\Support\Str::limit($empresa->descripcion, 130) }}</p>
                <p class="empresa__calificacion">
                  @if ($empresa->calificacion_promedio)
                    <span class="estrellas" aria-hidden="true">★</span> {{ number_format($empresa->calificacion_promedio, 1, ',', '') }} / 5
                  @else
                    <span class="texto-suave">Aún sin calificaciones</span>
                  @endif
                </p>
              </article>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= APP MÓVIL ================= -->
    <section class="seccion seccion--oscura" id="app">
      <div class="contenedor dos-columnas dos-columnas--app">
        <div>
          <p class="etiqueta etiqueta--clara">APP MÓVIL</p>
          <h2>Tu obra, también en el celular.</h2>
          <p class="texto-claro">Con la app de ObraControl el seguimiento va contigo: las mismas cuentas de la web, con la información siempre al día.</p>
          <ul class="lista-app">
            <li><strong>Clientes:</strong> mira el avance con fotos, revisa cotizaciones y reporta novedades.</li>
            <li><strong>Trabajadores:</strong> consulta tus actividades del día y sube el avance desde la obra.</li>
            <li><strong>Líderes de obra:</strong> registra novedades y marca actividades como completadas.</li>
          </ul>
        </div>

        {{-- Celular dibujado con CSS (no es una captura) --}}
        <div class="telefono" aria-hidden="true">
          <div class="telefono__pantalla">
            <div class="telefono__barra">ObraControl</div>
            <div class="telefono__tarjeta">
              <small>OBRA EN EJECUCIÓN</small>
              <strong>Remodelación de baño</strong>
              <div class="telefono__progreso"><span style="width: 45%"></span></div>
              <small>45 % de avance</small>
            </div>
            <img class="telefono__foto" src="{{ asset('img/fotos/servicio-banos.jpg') }}" alt="" loading="lazy">
            <div class="telefono__item"><span class="punto punto--ok"></span> Retiro de enchape · Completada</div>
            <div class="telefono__item"><span class="punto"></span> Instalación de enchape · En curso</div>
            <div class="telefono__item"><span class="punto punto--gris"></span> Aparatos sanitarios · Pendiente</div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= PARA QUIÉN ================= -->
    <section class="seccion seccion--clara" id="para-quien">
      <div class="contenedor">
        <p class="etiqueta">PARA QUIÉN ES</p>
        <h2>Un espacio para cada parte de la obra.</h2>
        <div class="perfiles">
          <article class="perfil">
            <img class="perfil__foto" src="{{ asset('img/fotos/clientes.jpg') }}" alt="Cocina remodelada" loading="lazy" width="1000" height="599">
            <p class="perfil__tipo">Clientes</p>
            <h3>¿Vas a construir o remodelar?</h3>
            <ul>
              <li>Publica tu solicitud en pocos minutos.</li>
              <li>Compara cotizaciones de empresas verificadas.</li>
              <li>Mira el avance de tu obra con fotos y fechas.</li>
              <li>Reporta novedades y recibe respuesta en la plataforma.</li>
            </ul>
            @guest
              <a class="boton boton--amarillo" href="{{ route('registro') }}">Crear cuenta de cliente</a>
            @endguest
          </article>

          <article class="perfil perfil--oscuro">
            <img class="perfil__foto" src="{{ asset('img/fotos/empresas.jpg') }}" alt="Maquinaria trabajando en una obra" loading="lazy" width="1000" height="749">
            <p class="perfil__tipo">Empresas</p>
            <h3>¿Tienes una empresa de construcción?</h3>
            <ul>
              <li>Recibe solicitudes de clientes reales.</li>
              <li>Envía cotizaciones detalladas por ítem.</li>
              <li>Organiza a tu equipo con cronogramas y actividades.</li>
              <li>Construye tu reputación con las calificaciones.</li>
            </ul>
            <p class="perfil__nota">
              Las cuentas corporativas se validan: al registrarte adjuntas tu certificado de Cámara de Comercio
              y el equipo de ObraControl lo revisa antes de activar la cuenta.
            </p>
            @guest
              <a class="boton boton--amarillo" href="{{ route('registro') }}">Registrar mi empresa</a>
            @endguest
          </article>
        </div>
      </div>
    </section>

    <!-- ================= PREGUNTAS FRECUENTES ================= -->
    <section class="seccion" id="preguntas">
      <div class="contenedor contenedor--angosto">
        <p class="etiqueta">PREGUNTAS FRECUENTES</p>
        <h2>Lo que más nos preguntan.</h2>
        @php
          $preguntas = [
            ['¿Cómo sé que una empresa es confiable?',
             'Antes de recibir solicitudes, cada empresa envía su NIT y su certificado de existencia y representación legal, y el equipo de ObraControl lo revisa. Además, los clientes califican a la empresa al terminar cada obra.'],
            ['¿Puedo pedir cotizaciones a varias empresas a la vez?',
             'Sí. Creas una sola solicitud y la envías a las empresas verificadas que elijas. Cada una responde con su cotización y tú decides cuál aceptar.'],
            ['¿Qué pasa si la obra se retrasa?',
             'El equipo registra la novedad (lluvia, falta de material, etc.) y puede pedir días extra. Tú ves el motivo y apruebas o rechazas la extensión desde la plataforma.'],
            ['¿Cómo veo el avance de mi obra?',
             'Cada vez que el equipo completa una parte del trabajo, sube fotos y una descripción. Lo ves en tu panel web o en la app del celular.'],
            ['Tengo una empresa, ¿cómo me registro?',
             'Elige "Corporativo" al crear tu cuenta, completa los datos de la empresa y adjunta el certificado de Cámara de Comercio en PDF. Cuando la verifiquemos podrás iniciar sesión y recibir solicitudes.'],
            ['¿Qué hacen con mis datos personales?',
             'Los usamos solo para prestar el servicio y los tratamos según la Ley 1581 de 2012. Al registrarte aceptas la política de tratamiento de datos.'],
          ];
        @endphp
        <div class="preguntas">
          @foreach ($preguntas as [$pregunta, $respuesta])
            <details class="pregunta" @if ($loop->first) open @endif>
              <summary>{{ $pregunta }}</summary>
              <p>{{ $respuesta }}</p>
            </details>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ================= LLAMADO FINAL ================= -->
    <section class="llamado">
      <div class="contenedor llamado__contenido">
        <div>
          <h2>¿Listo para empezar tu obra?</h2>
          <p>Crea tu cuenta en minutos y recibe tus primeras cotizaciones.</p>
        </div>
        <div class="llamado__botones">
          @if ($usuario)
            <a class="boton boton--oscuro boton--grande" href="{{ route($usuario->rutaInicio()) }}">Ir a mi panel →</a>
          @else
            <a class="boton boton--oscuro boton--grande" href="{{ route('registro') }}">Crear cuenta →</a>
            <a class="boton boton--borde-oscuro boton--grande" href="{{ route('login') }}">Iniciar sesión</a>
          @endif
        </div>
      </div>
    </section>
  </main>

  <!-- ================= PIE / CONTACTO ================= -->
  <footer class="pie" id="contacto">
    <div class="contenedor pie__contenido">
      <div class="pie__marca">
        <a class="marca marca--clara" href="{{ route('inicio') }}">
          <img src="{{ asset('img/logo-obra-control.png') . '?v=3' }}" alt="" width="40" height="40">
          <span>ObraControl</span>
        </a>
        <p>Cada obra, bajo control.</p>
      </div>
      <div>
        <h3>Contacto</h3>
        <p>Bogotá, Colombia</p>
        <p>soporte@obrasl.com</p>
      </div>
      <div>
        <h3>Accesos</h3>
        <p><a href="{{ route('login') }}">Iniciar sesión</a></p>
        <p><a href="{{ route('registro') }}">Crear cuenta</a></p>
        <p><a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></p>
      </div>
      <div>
        <h3>Legal</h3>
        <p><a href="{{ route('privacidad') }}">Política de privacidad</a></p>
        <p><a href="{{ route('terminos') }}">Términos de uso</a></p>
      </div>
    </div>
    <div class="contenedor pie__legal">
      <p>© {{ date('Y') }} ObraControl · Todos los valores en COP</p>
    </div>
  </footer>

</body>
</html>
