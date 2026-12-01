{{--
  Insignia de estado con nombre legible y color.
  Uso: <x-estado tipo="obra" :valor="$obra->estado" />
  Tipos: obra, solicitud, envio, cotizacion, cronograma, actividad, novedad, decision,
         entidad, cuenta, trabajador, material, proceso.
  Si un estado no está en la lista, se muestra tal cual en gris.
--}}
@props(['tipo' => null, 'valor'])
@php
  $estados = [
    'obra' => [
      'EN_EJECUCION'     => ['En ejecución', 'amarillo'],
      'FINALIZADA_LIDER' => ['Terminada por el líder', 'azul'],
      'APROBADA_ENTIDAD' => ['Aprobada por la entidad', 'azul'],
      'APROBADA_CLIENTE' => ['Recibida por el cliente', 'azul'],
      'CERRADA'          => ['Cerrada', 'verde'],
    ],
    'solicitud' => [
      'BORRADOR' => ['Borrador', 'gris'],
      'ABIERTA'  => ['Abierta', 'amarillo'],
      'ACEPTADA' => ['Aceptada', 'verde'],
      'CERRADA'  => ['Cerrada', 'gris'],
    ],
    'envio' => [
      'PENDIENTE' => ['Por responder', 'amarillo'],
      'APROBADA'  => ['En cotización', 'azul'],
      'RECHAZADA' => ['Rechazada', 'rojo'],
      'EXPIRADA'  => ['Expirada', 'gris'],
      'CANCELADA' => ['Cancelada', 'gris'],
    ],
    'cotizacion' => [
      'PENDIENTE'   => ['Por revisar', 'amarillo'],
      'ACEPTADA'    => ['Aceptada', 'verde'],
      'RECHAZADA'   => ['Ajustes pedidos', 'rojo'],
      'SIN_ACUERDO' => ['Sin acuerdo', 'gris'],
      'CANCELADA'   => ['Cancelada', 'gris'],
    ],
    'cronograma' => [
      'BORRADOR'    => ['Borrador', 'gris'],
      'PUBLICADO'   => ['Vigente', 'verde'],
      'REEMPLAZADO' => ['Reemplazado', 'gris'],
    ],
    'actividad' => [
      'PENDIENTE'  => ['Pendiente', 'gris'],
      'EN_CURSO'   => ['En curso', 'amarillo'],
      'COMPLETADA' => ['Completada', 'verde'],
    ],
    'novedad' => [
      'ABIERTA'   => ['Abierta', 'amarillo'],
      'CERRADA'   => ['Cerrada', 'gris'],
      'APROBADA'  => ['Aprobada', 'verde'],
      'RECHAZADA' => ['Rechazada', 'rojo'],
    ],
    'decision' => [
      'PENDIENTE' => ['Pendiente', 'amarillo'],
      'APROBADA'  => ['Aprobó', 'verde'],
      'RECHAZADA' => ['Rechazó', 'rojo'],
    ],
    'entidad' => [
      'BORRADOR'   => ['Borrador', 'gris'],
      'PENDIENTE'  => ['En revisión', 'amarillo'],
      'VERIFICADA' => ['Verificada', 'verde'],
      'RECHAZADA'  => ['Rechazada', 'rojo'],
    ],
    'cuenta'     => ['ACTIVO' => ['Activa', 'verde'], 'SUSPENDIDO' => ['Suspendida', 'rojo']],
    'trabajador' => ['ACTIVO' => ['Activo', 'verde'], 'RETIRADO' => ['Retirado', 'gris']],
    'material'   => ['ACTIVO' => ['Activo', 'verde'], 'INACTIVO' => ['Inactivo', 'gris']],
    'proceso'    => ['OK' => ['Correcto', 'verde'], 'ERROR' => ['Con error', 'rojo']],
  ];

  [$texto, $color] = $estados[$tipo][$valor] ?? [str_replace('_', ' ', (string) $valor), 'gris'];
@endphp
<span {{ $attributes->merge(['class' => "insignia insignia--{$color}"]) }} title="{{ $valor }}">{{ $texto }}</span>
