{{--
  Encabezado de cada página: migas, sobretítulo, título, subtítulo y botones a la derecha.
  Uso:
    <x-encabezado titulo="Mis solicitudes" subtitulo="..." :volver="['texto' => 'Inicio', 'url' => route('cliente.inicio')]">
      <a class="boton boton--principal" href="...">Nueva</a>
    </x-encabezado>
--}}
@props(['titulo', 'subtitulo' => null, 'sobretitulo' => null, 'volver' => null])
<section class="encabezado-pagina">
  <div>
    @if ($volver)
      <p class="migas"><a href="{{ $volver['url'] }}"><x-icono nombre="atras" style="width:14px;height:14px" /> {{ $volver['texto'] }}</a></p>
    @endif
    @if ($sobretitulo) <p class="sobretitulo">{{ $sobretitulo }}</p> @endif
    <h1>{{ $titulo }}</h1>
    @if ($subtitulo) <p class="texto-suave">{{ $subtitulo }}</p> @endif
  </div>
  @if ($slot->isNotEmpty())
    <div class="encabezado-pagina__acciones">{{ $slot }}</div>
  @endif
</section>
