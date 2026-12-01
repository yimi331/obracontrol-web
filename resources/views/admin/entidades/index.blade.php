@extends('layouts.app')
@section('titulo', 'Entidades')

@section('contenido')
  <x-encabezado sobretitulo="Administración" titulo="Entidades" subtitulo="Revisa el NIT y el certificado de idoneidad antes de verificar a una entidad." />

  <nav class="pestanas">
    @foreach (['PENDIENTE' => 'Por verificar', 'VERIFICADA' => 'Verificadas', 'RECHAZADA' => 'Rechazadas', 'BORRADOR' => 'En borrador', 'TODAS' => 'Todas'] as $valor => $texto)
      <a href="{{ route('admin.entidades.index', ['estado' => $valor]) }}" @class(['pestana', 'activa' => $estado === $valor])>{{ $texto }}</a>
    @endforeach
  </nav>

  <div class="tarjeta tabla-contenedor">
    @if ($entidades->isEmpty())
      <x-vacio icono="entidad" titulo="No hay entidades en este estado" />
    @else
      <table class="tabla">
        <thead><tr><th>Entidad</th><th>NIT</th><th>Administrador</th><th>Registro</th><th>Estado</th><th></th></tr></thead>
        <tbody>
          @foreach ($entidades as $entidad)
            <tr>
              <td><a class="fuerte" href="{{ route('admin.entidades.show', $entidad) }}">{{ $entidad->razon_social }}</a></td>
              <td>{{ $entidad->nit ?? '—' }}</td>
              <td class="texto-suave">{{ $entidad->administrador->correo }}</td>
              <td class="texto-suave">{{ $entidad->administrador->fecha_registro?->translatedFormat('j M Y') }}</td>
              <td><x-estado tipo="entidad" :valor="$entidad->estado_verificacion" /></td>
              <td class="acciones"><a href="{{ route('admin.entidades.show', $entidad) }}" class="boton boton--secundario boton--pequeno">{{ $entidad->estado_verificacion === 'PENDIENTE' ? 'Revisar' : 'Ver' }}</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
