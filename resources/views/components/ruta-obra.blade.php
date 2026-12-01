{{-- Los 5 pasos del ciclo de vida de una obra, marcando dónde va. Uso: <x-ruta-obra :estado="$obra->estado" /> --}}
@props(['estado'])
@php
  $pasos = [
    'EN_EJECUCION'     => 'En ejecución',
    'FINALIZADA_LIDER' => 'Terminada por el líder',
    'APROBADA_ENTIDAD' => 'Aprobada por la entidad',
    'APROBADA_CLIENTE' => 'Recibida por el cliente',
    'CERRADA'          => 'Cerrada',
  ];
  $actual = array_search($estado, array_keys($pasos), true);
@endphp
<ol class="ruta" aria-label="Estado de la obra">
  @foreach (array_values($pasos) as $i => $texto)
    <li @class(['hecho' => $i < $actual || $estado === 'CERRADA', 'actual' => $i === $actual && $estado !== 'CERRADA'])>{{ $texto }}</li>
  @endforeach
</ol>
