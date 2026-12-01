@extends('layouts.app')
@section('titulo', 'Mi perfil')

@section('contenido')
  <x-encabezado titulo="Mi perfil" subtitulo="Tus datos los administra la empresa en la que trabajas.">
    <a class="boton boton--secundario" href="{{ route('cuenta.password') }}"><x-icono nombre="llave" /> Cambiar contraseña</a>
  </x-encabezado>

  <div class="tarjeta tabla-contenedor">
    <table class="tabla">
      <tbody>
        <tr><td class="texto-suave">Nombre</td><td class="fuerte">{{ $trabajador->nombre }}</td></tr>
        <tr><td class="texto-suave">Correo</td><td>{{ $usuario->correo }}</td></tr>
        <tr><td class="texto-suave">Empresa</td><td>{{ $trabajador->entidad?->razon_social }}</td></tr>
        <tr><td class="texto-suave">Puede liderar obras</td><td>{{ $trabajador->es_lider ? 'Sí' : 'No' }}</td></tr>
        <tr><td class="texto-suave">Estado</td><td><x-estado tipo="trabajador" :valor="$trabajador->estado" /></td></tr>
      </tbody>
    </table>
  </div>
@endsection
