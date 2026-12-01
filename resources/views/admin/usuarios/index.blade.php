@extends('layouts.app')
@section('titulo', 'Usuarios')

@section('contenido')
  <x-encabezado sobretitulo="Administración" titulo="Usuarios" subtitulo="Busca cuentas y suspéndelas o actívalas. Una cuenta suspendida no puede iniciar sesión." />

  <form method="GET" class="filtros tarjeta tarjeta--relleno" style="margin-bottom:18px">
    <div class="campo" style="flex:1"><input type="text" name="buscar" value="{{ $buscar }}" placeholder="Buscar por correo" class="control"></div>
    <select name="rol" class="control" style="max-width:220px">
      <option value="">Todos los roles</option>
      @foreach ($roles as $nombre)
        <option value="{{ $nombre }}" @selected($rol === $nombre)>{{ ucwords(strtolower(str_replace('_', ' ', $nombre))) }}</option>
      @endforeach
    </select>
    <button class="boton boton--oscuro"><x-icono nombre="buscar" /> Filtrar</button>
  </form>

  <div class="tarjeta tabla-contenedor">
    @if ($usuarios->isEmpty())
      <x-vacio icono="usuarios" titulo="No hay usuarios con ese filtro" />
    @else
      <table class="tabla">
        <thead><tr><th>Correo</th><th>Rol</th><th>Estado</th><th>Registro</th><th></th></tr></thead>
        <tbody>
          @foreach ($usuarios as $usuario)
            <tr>
              <td><span class="persona"><span class="persona__inicial">{{ mb_strtoupper(mb_substr($usuario->correo, 0, 1)) }}</span> {{ $usuario->correo }}</span></td>
              <td><span class="insignia insignia--gris">{{ ucwords(strtolower(str_replace('_', ' ', $usuario->rol->nombre_rol))) }}</span></td>
              <td><x-estado tipo="cuenta" :valor="$usuario->estado" /></td>
              <td class="texto-suave">{{ $usuario->fecha_registro->translatedFormat('j M Y') }}</td>
              <td class="acciones">
                @if ($usuario->id_usuario !== auth()->id())
                  @if ($usuario->estaActivo())
                    <form action="{{ route('admin.usuarios.suspender', $usuario) }}" method="POST" class="en-linea" onsubmit="return confirm('¿Suspender {{ $usuario->correo }}?')">@csrf <button class="boton boton--peligro boton--pequeno">Suspender</button></form>
                  @else
                    <form action="{{ route('admin.usuarios.activar', $usuario) }}" method="POST" class="en-linea">@csrf <button class="boton boton--secundario boton--pequeno">Activar</button></form>
                  @endif
                @else
                  <span class="texto-mini">Tu cuenta</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      {{ $usuarios->links('partes.paginacion') }}
    @endif
  </div>
@endsection
