{{-- Mensaje cuando una lista está vacía. Uso: <x-vacio icono="obra" titulo="Aún no tienes obras" texto="..." /> --}}
@props(['titulo', 'texto' => null, 'icono' => 'carpeta'])
<div {{ $attributes->merge(['class' => 'vacio']) }}>
  <x-icono :nombre="$icono" />
  <strong>{{ $titulo }}</strong>
  @if ($texto) <span class="texto-pequeno">{{ $texto }}</span> @endif
  {{ $slot }}
</div>
