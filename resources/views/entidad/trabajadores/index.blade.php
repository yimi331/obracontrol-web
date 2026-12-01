@extends('layouts.app')
@section('titulo', 'Trabajadores')

@section('contenido')
  <x-encabezado titulo="Trabajadores" subtitulo="Tu equipo. Los marcados como «puede ser líder» se pueden asignar como líderes de obra.">
    <a href="{{ route('entidad.trabajadores.create') }}" class="boton boton--principal"><x-icono nombre="mas" /> Registrar trabajador</a>
  </x-encabezado>

  {{-- La contraseña generada se muestra una sola vez, justo después de registrar --}}
  @if (session('cuenta_nueva'))
    <div class="credencial">
      <p class="sobretitulo" style="color:#C9CACB">Cuenta creada · entrega estos datos al trabajador</p>
      <p style="margin:10px 0">Correo: <strong>{{ session('cuenta_nueva')['correo'] }}</strong></p>
      <p>Contraseña temporal: <code>{{ session('cuenta_nueva')['password'] }}</code></p>
      <p class="texto-pequeno" style="margin-top:12px;color:#C9CACB">La contraseña no se volverá a mostrar. Al entrar por primera vez deberá cambiarla.</p>
    </div>
  @endif

  <div class="tarjeta tabla-contenedor">
    @if ($trabajadores->isEmpty())
      <x-vacio icono="equipo" titulo="Aún no tienes trabajadores" texto="Registra a tu equipo para asignarlos a las actividades de las obras." />
    @else
      <table class="tabla">
        <thead><tr><th>Trabajador</th><th>Correo</th><th>Puede ser líder</th><th>Estado</th><th></th></tr></thead>
        <tbody>
          @foreach ($trabajadores as $trabajador)
            <tr>
              <td>
                <span class="persona">
                  <img class="persona__foto" src="{{ Storage::disk(config('filesystems.archivos', 'public'))->url($trabajador->foto_url) }}" alt="">
                  <strong>{{ $trabajador->nombre }}</strong>
                </span>
              </td>
              <td class="texto-suave">{{ $trabajador->usuario->correo }}</td>
              <td>@if ($trabajador->es_lider) <span class="insignia insignia--oscuro">Líder</span> @else <span class="texto-suave">—</span> @endif</td>
              <td><x-estado tipo="trabajador" :valor="$trabajador->estado" /></td>
              <td class="acciones">
                <a href="{{ route('entidad.trabajadores.edit', $trabajador) }}" class="boton boton--secundario boton--pequeno">Editar</a>
                @can('retirar', $trabajador)
                  <form action="{{ route('entidad.trabajadores.retirar', $trabajador) }}" method="POST" class="en-linea"
                        onsubmit="return confirm('¿Retirar a {{ $trabajador->nombre }}? Ya no podrá iniciar sesión.')">
                    @csrf <button type="submit" class="boton boton--peligro boton--pequeno">Retirar</button>
                  </form>
                @endcan
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
@endsection
