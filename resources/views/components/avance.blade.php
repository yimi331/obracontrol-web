{{-- Barra de avance. Uso: <x-avance :porcentaje="$obra->porcentaje_avance" /> --}}
@props(['porcentaje' => 0, 'etiqueta' => 'Avance de obra'])
@php $valor = max(0, min(100, (float) $porcentaje)); @endphp
<div {{ $attributes->merge(['class' => 'avance']) }}>
  <div class="avance__texto">
    <span>{{ $etiqueta }}</span>
    <strong>{{ rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',') }}%</strong>
  </div>
  <div class="avance__barra"><span style="width: {{ $valor }}%"></span></div>
</div>
