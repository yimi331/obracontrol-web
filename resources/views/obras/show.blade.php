{{--
  Página de la obra, COMPARTIDA por cliente, entidad, líder y trabajadores.
  Cada bloque de acciones va dentro de @can: cada uno ve solo los botones de su cargo.
--}}
@extends('layouts.app')
@section('titulo', $obra->resumen->tipo_obra)

@section('contenido')
  @php
    $usuario = auth()->user();
    $esLider = $obra->esLider($usuario);
    $vigente = $obra->cronogramaVigente;
    $disco   = config('filesystems.archivos', 'public');
    $iconoArchivo = fn ($tipo) => ['FOTO' => 'foto', 'VIDEO' => 'video'][$tipo] ?? 'archivo';
  @endphp

  <x-encabezado :titulo="$obra->resumen->tipo_obra" :sobretitulo="'OBR-' . $obra->id_obra . ' · ' . $obra->resumen->direccion_obra">
    {{-- Cambios de estado: solo aparece el que le toca a este usuario --}}
    @can('finalizar', $obra)
      <form action="{{ route('obras.finalizar', $obra) }}" method="POST" class="en-linea" onsubmit="return confirm('¿Marcar la obra como terminada? La entidad la revisará.')">
        @csrf <button class="boton boton--principal"><x-icono nombre="check" /> Marcar obra como terminada</button>
      </form>
    @endcan
    @can('aprobarComoEntidad', $obra)
      <form action="{{ route('obras.aprobar-entidad', $obra) }}" method="POST" class="en-linea">
        @csrf <button class="boton boton--principal"><x-icono nombre="check" /> Aprobar el trabajo del líder</button>
      </form>
    @endcan
    @can('aprobarComoCliente', $obra)
      <form action="{{ route('obras.aprobar-cliente', $obra) }}" method="POST" class="en-linea" onsubmit="return confirm('¿Confirmas que recibes la obra a satisfacción?')">
        @csrf <button class="boton boton--principal"><x-icono nombre="check" /> Recibir la obra a satisfacción</button>
      </form>
    @endcan
    @can('cerrar', $obra)
      <form action="{{ route('obras.cerrar', $obra) }}" method="POST" class="en-linea">
        @csrf <button class="boton boton--oscuro"><x-icono nombre="escudo" /> Cerrar la obra</button>
      </form>
    @endcan
  </x-encabezado>

  {{-- Estado general --}}
  <section class="tarjeta tarjeta--relleno seccion">
    <div class="grilla-principal" style="gap:28px">
      <div>
        <div class="lista__fila" style="margin-bottom:14px">
          <x-estado tipo="obra" :valor="$obra->estado" />
          <span class="texto-mini">Del {{ $obra->fecha_inicio->translatedFormat('j M Y') }} al {{ $obra->fecha_fin_estimada->translatedFormat('j M Y') }}</span>
        </div>
        <x-avance :porcentaje="$obra->porcentaje_avance" />
        <p class="texto-mini" style="margin-top:6px">El porcentaje se recalcula cada noche según los días de las actividades completadas.</p>
      </div>
      <div><p class="dato__etiqueta" style="margin-bottom:12px">Ruta de la obra</p><x-ruta-obra :estado="$obra->estado" /></div>
    </div>
  </section>

  <div class="grilla-principal">
    <div class="pila">
      {{-- ---------- Cronograma ---------- --}}
      <section class="tarjeta" id="cronograma">
        <div class="tarjeta__cabecera">
          <div>
            <h3>Cronograma</h3>
            @if ($vigente)
              <p class="texto-mini">Versión {{ $vigente->version }} · publicada el {{ $vigente->fecha_publicacion->translatedFormat('j M Y') }}</p>
            @endif
          </div>
          @can('gestionarCronograma', $obra)
            @if ($obra->cronogramaBorrador)
              <a href="{{ route('cronogramas.edit', $obra->cronogramaBorrador) }}" class="boton boton--secundario boton--pequeno">
                <x-icono nombre="lapiz" /> Continuar el borrador (v{{ $obra->cronogramaBorrador->version }})
              </a>
            @else
              <form action="{{ route('cronogramas.store', $obra) }}" method="POST" class="en-linea">
                @csrf
                <button class="boton {{ $vigente ? 'boton--secundario' : 'boton--principal' }} boton--pequeno">
                  <x-icono :nombre="$vigente ? 'lapiz' : 'mas'" /> {{ $vigente ? 'Crear nueva versión del cronograma' : 'Armar el cronograma' }}
                </button>
              </form>
            @endif
          @endcan
        </div>

        @if (! $vigente)
          <x-vacio icono="cronograma" titulo="La obra todavía no tiene cronograma publicado"
                   texto="La entidad lo arma con las actividades, sus fechas y los trabajadores de cada una." />
        @else
          @foreach ($vigente->actividades as $actividad)
            <div class="actividad">
              <div class="actividad__cabecera">
                <div>
                  <p class="lista__titulo" style="text-decoration:none">{{ $loop->iteration }}. {{ $actividad->nombre }}</p>
                  <p class="texto-mini"><x-icono nombre="calendario" style="width:12px;height:12px;vertical-align:-1px" />
                    {{ $actividad->fecha_inicio->translatedFormat('j M') }} – {{ $actividad->fecha_fin->translatedFormat('j M Y') }}</p>
                  @if ($actividad->descripcion) <p class="texto-pequeno texto-suave" style="margin-top:4px">{{ $actividad->descripcion }}</p> @endif
                </div>
                <x-estado tipo="actividad" :valor="$actividad->estado" />
              </div>

              <div class="actividad__equipo">
                @foreach ($actividad->trabajadores as $trabajador)
                  <span class="chip">
                    <span class="persona__inicial" style="width:20px;height:20px;font-size:9px">{{ mb_substr($trabajador->nombre, 0, 1) }}</span>
                    {{ $trabajador->nombre }}
                    @if ($trabajador->pivot->rol_en_actividad === 'RESPONSABLE') <strong style="font-size:10px">· RESPONSABLE</strong> @endif
                  </span>
                @endforeach
              </div>

              @if ($actividad->avances->isNotEmpty())
                <div class="avances">
                  @foreach ($actividad->avances as $avance)
                    <div>
                      <p class="avance-item__titulo">Avance {{ $avance->numero_avance }}: {{ $avance->titulo }}</p>
                      <p class="texto-mini">{{ $avance->fecha_avance->translatedFormat('j M Y') }}
                        @if (! $avance->notificado) · <span title="Se publica al cliente en el proceso nocturno">pendiente de publicar al cliente</span> @endif</p>
                      @if ($avance->descripcion) <p class="texto-pequeno">{{ $avance->descripcion }}</p> @endif
                      <div class="adjuntos">
                        @foreach ($avance->evidencias as $evidencia)
                          @if ($evidencia->tipo_evidencia === 'FOTO')
                            <a href="{{ $evidencia->url() }}" target="_blank" title="Ver foto">
                              <img src="{{ $evidencia->url() }}" alt="Evidencia" style="width:84px;height:62px;object-fit:cover;border-radius:6px;border:1px solid var(--borde)">
                            </a>
                          @else
                            <a href="{{ $evidencia->url() }}" target="_blank" class="chip"><x-icono :nombre="$iconoArchivo($evidencia->tipo_evidencia)" /> {{ ucfirst(strtolower($evidencia->tipo_evidencia)) }}</a>
                          @endif
                        @endforeach
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif

              @can('registrarAvance', $obra)
                @unless ($actividad->estaCompletada())
                  <details class="desplegable">
                    <summary><x-icono nombre="subir" /> Registrar avance</summary>
                    <div class="desplegable__cuerpo">
                      <form action="{{ route('avances.store', $actividad) }}" method="POST" enctype="multipart/form-data" class="formulario">
                        @csrf
                        <div class="campo"><label>Título</label><input type="text" name="titulo" placeholder="Ej. Muro norte enchapado"></div>
                        <div class="campo"><label>Descripción <span class="texto-suave">(opcional)</span></label><textarea name="descripcion" style="min-height:70px"></textarea></div>
                        <div class="campo">
                          <label>Evidencias</label>
                          <div class="archivo"><x-icono nombre="foto" /><input type="file" name="archivos[]" multiple accept="image/*,video/*,.pdf"></div>
                          <span class="ayuda">Fotos, videos o documentos. Al menos uno.</span>
                        </div>
                        <div class="grupo-botones"><button class="boton boton--principal">Registrar avance</button></div>
                      </form>
                    </div>
                  </details>
                  <form action="{{ route('actividades.completar', $actividad) }}" method="POST" style="margin-top:10px">
                    @csrf <button class="boton boton--secundario boton--pequeno"><x-icono nombre="check" /> Marcar actividad como completada</button>
                  </form>
                @endunless
              @endcan
            </div>
          @endforeach
        @endif
      </section>

      {{-- ---------- Novedades ---------- --}}
      <section class="tarjeta" id="novedades">
        <div class="tarjeta__cabecera">
          <div><h3>Novedades</h3><p class="texto-mini">Clima, materiales, cambios o reclamos: todo queda registrado.</p></div>
        </div>
        @forelse ($obra->novedades as $novedad)
          <div class="lista__item">
            <div class="lista__fila">
              <div>
                <p class="lista__titulo" style="text-decoration:none">{{ $novedad->tipo->descripcion }}
                  @unless ($novedad->visible_cliente) <span class="insignia insignia--gris" style="margin-left:6px">Interna</span> @endunless
                </p>
                <p class="texto-mini">{{ $novedad->fecha_novedad->translatedFormat('j M Y') }} · {{ $novedad->autor->correo }}</p>
              </div>
              <x-estado tipo="novedad" :valor="$novedad->estado" />
            </div>
            <p class="texto-pequeno" style="margin-top:8px">{{ $novedad->descripcion }}</p>

            @if ($novedad->esExtensionDePlazo())
              <div class="nota {{ $novedad->estaAbierta() ? 'nota--amarilla' : '' }}" style="margin-top:10px">
                <x-icono nombre="calendario" />
                <div>
                  <strong>Pide {{ $novedad->dias_solicitados }} día(s) más de plazo.</strong>
                  <div class="texto-mini" style="margin-top:4px;color:inherit">
                    Entidad: <x-estado tipo="decision" :valor="$novedad->decision_entidad" />
                    &nbsp; Cliente: <x-estado tipo="decision" :valor="$novedad->decision_cliente" />
                  </div>
                </div>
              </div>
            @elseif ($novedad->decision_entidad)
              <p class="texto-mini" style="margin-top:6px">Decisión de la entidad: <x-estado tipo="decision" :valor="$novedad->decision_entidad" /></p>
            @endif

            @foreach (['observacion_entidad' => 'Entidad', 'observacion_cliente' => 'Cliente', 'observacion_cierre' => 'Respuesta'] as $campo => $quien)
              @if ($novedad->$campo) <p class="texto-mini" style="margin-top:6px"><strong>{{ $quien }}:</strong> {{ $novedad->$campo }}</p> @endif
            @endforeach

            @if ($novedad->adjuntos->isNotEmpty())
              <div class="adjuntos">
                @foreach ($novedad->adjuntos as $adjunto)
                  <a href="{{ $adjunto->url() }}" target="_blank" class="chip"><x-icono :nombre="$iconoArchivo($adjunto->tipo_archivo)" /> {{ ucfirst(strtolower($adjunto->tipo_archivo)) }}</a>
                @endforeach
              </div>
            @endif

            @can('decidirComoEntidad', $novedad)
              <form action="{{ route('novedades.decision-entidad', $novedad) }}" method="POST" class="filas-campos" style="margin-top:12px;grid-template-columns:150px 1fr auto;align-items:end">
                @csrf
                <select name="decision" class="control control--pequeno"><option value="APROBADA">Aprobar</option><option value="RECHAZADA">Rechazar</option></select>
                <input type="text" name="observacion" placeholder="Observación (obligatoria)" class="control control--pequeno">
                <button class="boton boton--oscuro boton--pequeno">Decidir como entidad</button>
              </form>
            @endcan
            @can('decidirComoCliente', $novedad)
              <form action="{{ route('novedades.decision-cliente', $novedad) }}" method="POST" class="filas-campos" style="margin-top:12px;grid-template-columns:150px 1fr auto;align-items:end">
                @csrf
                <select name="decision" class="control control--pequeno"><option value="APROBADA">Aprobar</option><option value="RECHAZADA">Rechazar</option></select>
                <input type="text" name="observacion" placeholder="Observación (obligatoria)" class="control control--pequeno">
                <button class="boton boton--principal boton--pequeno">Registrar mi decisión</button>
              </form>
            @endcan
            @can('cerrar', $novedad)
              <form action="{{ route('novedades.cerrar', $novedad) }}" method="POST" class="filas-campos" style="margin-top:12px;grid-template-columns:1fr auto;align-items:end">
                @csrf
                <input type="text" name="observacion" placeholder="Respuesta o cierre (obligatoria)" class="control control--pequeno">
                <button class="boton boton--secundario boton--pequeno">Responder y cerrar</button>
              </form>
            @endcan
          </div>
        @empty
          <x-vacio icono="campana" titulo="Sin novedades" texto="Aquí aparecen los imprevistos y las observaciones de la obra." />
        @endforelse
      </section>
    </div>

    {{-- ---------- Columna derecha ---------- --}}
    <aside class="pila">
      <section class="tarjeta tarjeta--relleno pila">
        <div><p class="dato__etiqueta">Cliente</p><p class="dato__valor">{{ $obra->resumen->cliente }}</p></div>
        <div><p class="dato__etiqueta">Entidad</p><p class="dato__valor">{{ $obra->resumen->entidad }}</p></div>
        <div><p class="dato__etiqueta">Líder de obra</p><p class="dato__valor">{{ $obra->resumen->lider }}</p></div>
        <div><p class="dato__etiqueta">Valor de la obra</p><p class="dato__valor monto">$ {{ number_format($obra->resumen->monto_total, 0, ',', '.') }}</p></div>
      </section>

      @can('registrarNovedad', $obra)
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Registrar novedad</h3></div>
          <div class="tarjeta__cuerpo">
            <form action="{{ route('novedades.store', $obra) }}" method="POST" enctype="multipart/form-data" class="formulario">
              @csrf
              <div class="campo">
                <label for="tipo_novedad">Tipo</label>
                <select id="tipo_novedad" name="tipo_novedad">
                  @foreach ($tiposNovedad as $tipo)
                    <option value="{{ $tipo->codigo }}" @selected(old('tipo_novedad') === $tipo->codigo)>{{ $tipo->descripcion }}{{ $tipo->requiere_adjunto ? ' · requiere adjunto' : '' }}</option>
                  @endforeach
                </select>
              </div>
              <div class="campo">
                <label for="descripcion">¿Qué pasó?</label>
                <textarea id="descripcion" name="descripcion" style="min-height:80px">{{ old('descripcion') }}</textarea>
              </div>
              @if ($esLider)
                <div class="campo">
                  <label for="dias_solicitados">Días adicionales <span class="texto-suave">(opcional)</span></label>
                  <input type="number" id="dias_solicitados" name="dias_solicitados" min="1" value="{{ old('dias_solicitados') }}">
                  <span class="ayuda">Solo si la novedad obliga a extender el plazo. La entidad y el cliente deben aprobarlo.</span>
                </div>
              @endif
              <div class="campo">
                <label>Adjuntos</label>
                <div class="archivo"><x-icono nombre="clip" /><input type="file" name="archivos[]" multiple></div>
              </div>
              <button class="boton boton--principal boton--ancho">Registrar novedad</button>
            </form>
          </div>
        </section>
      @endcan

      {{-- Calificación --}}
      @if ($obra->resena)
        <section class="tarjeta tarjeta--relleno">
          <p class="dato__etiqueta">Calificación del cliente</p>
          <p class="estrellas" style="font-size:22px">{{ str_repeat('★', $obra->resena->calificacion_estrellas) }}{{ str_repeat('☆', 5 - $obra->resena->calificacion_estrellas) }}</p>
          @if ($obra->resena->comentario) <p class="texto-pequeno" style="margin-top:6px">«{{ $obra->resena->comentario }}»</p> @endif
        </section>
      @endif
      @can('calificar', $obra)
        <section class="tarjeta">
          <div class="tarjeta__cabecera"><h3>Califica la obra</h3></div>
          <div class="tarjeta__cuerpo">
            <form action="{{ route('resenas.store', $obra) }}" method="POST" class="formulario">
              @csrf
              <div class="estrellas-input">
                @for ($i = 5; $i >= 1; $i--)
                  <input type="radio" id="estrella{{ $i }}" name="calificacion_estrellas" value="{{ $i }}" @checked($i === 5)>
                  <label for="estrella{{ $i }}" title="{{ $i }} estrella(s)">★</label>
                @endfor
              </div>
              <div class="campo"><textarea name="comentario" placeholder="Cuéntanos cómo te fue (opcional)" style="min-height:70px"></textarea></div>
              <button class="boton boton--principal boton--ancho">Enviar calificación</button>
            </form>
          </div>
        </section>
      @endcan

      {{-- Materiales --}}
      <section class="tarjeta">
        <div class="tarjeta__cabecera"><h3>Materiales de la obra</h3></div>
        <div class="tarjeta__cuerpo pila pila--sm">
          @forelse ($obra->insumos as $insumo)
            <div class="lista__fila texto-pequeno">
              <span>{{ $insumo->material === 'Otro' && $insumo->detalle ? $insumo->detalle : $insumo->material }}</span>
              <strong style="white-space:nowrap">{{ rtrim(rtrim(number_format($insumo->cantidad, 2, ',', '.'), '0'), ',') }} {{ $insumo->unidad_medida }}</strong>
            </div>
          @empty
            <p class="texto-suave texto-pequeno">Sin materiales registrados.</p>
          @endforelse
        </div>
      </section>
    </aside>
  </div>
@endsection
