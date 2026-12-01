# Obra Control — Guía de vistas para el diseño

Todas las vistas de esta lista ya tienen su **diseño final** y funcionan. Para cambiar una vista:

1. Abran el archivo en `resources/views/...` que dice la tabla.
2. Cambien el HTML y las clases como quieran (los estilos están en `public/css/app.css`).
3. **No cambien** los nombres de las variables, los `name="..."` de los campos, las rutas de los
   `action="{{ route(...) }}"`, los `@csrf`, los `@method(...)` ni los `@can(...)`.
   Esos son el contrato con los controladores: si se cambian, el formulario deja de funcionar.

Mientras respeten eso, pueden reemplazar las vistas una por una sin tocar ningún controlador.

## Reglas comunes

| Qué | Cómo |
|---|---|
| Layout | Todas las vistas internas usan `@extends('layouts.app')` con `@section('titulo')` y `@section('contenido')`. El layout trae la cabecera, el menú lateral de cada rol, los mensajes y el pie. **El layout no imprime el título de la página:** cada vista lo pone con `<x-encabezado>`. |
| Encabezado | `<x-encabezado titulo="..." subtitulo="..." sobretitulo="..." :volver="['texto' => 'Solicitudes', 'url' => route(...)]">botones</x-encabezado>`. Lo que va entre las etiquetas sale a la derecha (botones de acción). Dentro de un atributo con `:` usen comillas simples: `route($ruta . '.index')`, no `route("$ruta.index")`. |
| Mensajes | `<x-alerta />` muestra `session('ok')` (verde) y `session('error')` (rojo, incluye los errores de los triggers). Ya está en el layout. |
| Errores de validación | Debajo de cada campo: `<div @class(['campo', 'con-error' => $errors->has('x')])>` y `@error('x') <span class="error">{{ $message }}</span> @enderror`. El layout también muestra la lista completa arriba. |
| Lo que escribió el usuario | `old('campo', $valorPorDefecto)` en el `value`. |
| Botones según el cargo | `@can('accion', $registro) ... @endcan`. Las acciones están en `app/Policies/`. |
| Archivos | `$adjunto->url()` o `$evidencia->url()` dan la URL pública. Para fotos de trabajador y certificado: `Storage::disk(config('filesystems.archivos', 'public'))->url($ruta)`. |
| Formularios con archivos | `enctype="multipart/form-data"` y, para varios, `name="archivos[]" multiple`. |
| Fechas | Son objetos de fecha: `$obra->fecha_inicio->format('d/m/Y')`. |
| Dinero | `number_format($valor, 0, ',', '.')` → `1.250.000`. |
| Estados | Llegan en mayúsculas (`EN_EJECUCION`, `PENDIENTE`...). Se muestran con `<x-estado tipo="obra" :valor="$obra->estado" />`: el `tipo` decide el texto y el color (ej. una cotización `RECHAZADA` sale «Ajustes pedidos»). Los tipos están en `components/estado.blade.php`. |
| Paginación | `{{ $registros->links('partes.paginacion') }}` (vista propia, no depende de Bootstrap ni Tailwind). |

### Componentes (`resources/views/components/`)

| Componente | Uso |
|---|---|
| `<x-icono nombre="obra" />` | Iconos SVG del sistema (inicio, solicitud, cotizacion, obra, equipo, foto, calendario, check, alerta...). La lista está en el archivo. |
| `<x-estado tipo="..." :valor="..." />` | Insignia de color para cualquier estado |
| `<x-avance :porcentaje="$obra->porcentaje_avance" />` | Barra de avance con el porcentaje («13,33%») |
| `<x-ruta-obra :estado="$obra->estado" />` | Los 5 pasos de la obra, de En ejecución a Cerrada |
| `<x-encabezado ... />` | Título de cada página, con migas y botones |
| `<x-vacio titulo="..." texto="..." icono="..." />` | Mensaje cuando una lista está vacía (lo que va dentro sale como botón) |
| `<x-alerta />` | Mensajes `ok` / `error` (ya está en el layout) |

---

## Públicas (sin sesión)

| Vista | URL | Variables | Formularios |
|---|---|---|---|
| `auth/login.blade.php` | `GET /login` | — | `POST route('login.store')`: `correo`, `password` |
| `auth/registro.blade.php` | `GET /registro` | — | `POST route('registro.cliente')`: `tipo=cliente`, `tipo_persona`, `nombre_razon_social`, `documento`, `telefono`, `correo`, `password`, `acepta_politica`. `POST route('registro.entidad')`: `tipo=entidad`, `razon_social`, `nit`, `telefono_contacto`, `correo`, `password`, `acepta_politica`. Errores en las bolsas `cliente` y `entidad`: `@error('correo', 'cliente')`. |

Usan sus propios estilos: `index.css` (login) y `registro.css` (crear cuenta), con las imágenes de `public/img/`.

## Cuenta (cualquier rol con sesión)

| Vista | URL | Variables | Formularios |
|---|---|---|---|
| `cuenta/password.blade.php` | `GET /cuenta/password` | `$obligatorio` (bool: true si es la contraseña generada) | `PUT route('cuenta.password.update')`: `password_actual`, `password`, `password_confirmation` |
| `cuenta/politica.blade.php` | `GET /cuenta/politica` | `$version` | `POST route('cuenta.politica.aceptar')`: `acepta_politica` |

## Cliente (`/cliente`)

| Vista | URL | Variables | Formularios / enlaces |
|---|---|---|---|
| `cliente/inicio` | `GET /cliente` | `$cliente`, `$obras` (filas de `v_resumen_obra`: `tipo_obra`, `entidad`, `estado`, `porcentaje_avance`, `fecha_fin_estimada`, `novedades_abiertas`, `id_obra`), `$solicitudes` (las 5 últimas, con `vistaEstado` y `envios_count`), `$totalSolicitudes`, `$cotizaciones` (por revisar), `$decisiones` (extensiones de plazo que esperan al cliente) | Enlaces a `obras.show`, `cliente.solicitudes.show` |
| `cliente/perfil` | `GET /cliente/perfil` | `$cliente` | `PUT route('cliente.perfil.update')`: `nombre_razon_social`, `telefono` |
| `cliente/entidades/index` | `GET /cliente/entidades` | `$entidades` (`v_entidades_verificadas`), `$buscar` | `GET` con `buscar` |
| `cliente/entidades/show` | `GET /cliente/entidades/{id}` | `$entidad` | — |
| `cliente/solicitudes/index` | `GET /cliente/solicitudes` | `$solicitudes` (con `estado_actual` y `envios_count`) | — |
| `cliente/solicitudes/form` | `GET /cliente/solicitudes/create` y `/{id}/edit` | `$solicitud` (`->exists` false al crear) | `POST route('cliente.solicitudes.store')` o `PUT route('cliente.solicitudes.update', $solicitud)`: `tipo_obra`, `descripcion`, `presupuesto_estimado`, `direccion_obra`, `archivos[]` |
| `cliente/solicitudes/show` | `GET /cliente/solicitudes/{id}` | `$solicitud` (con `adjuntos`, `envios.entidad`, `envios.cotizaciones`), `$entidadesDisponibles` | `POST route('cliente.solicitudes.enviar', $solicitud)`: `entidades[]`. `POST route('cliente.adjuntos.store', $solicitud)`: `archivos[]`. `DELETE route('cliente.adjuntos.destroy', $adjunto)`. `DELETE route('cliente.solicitudes.destroy', $solicitud)`. Permisos: `@can('update')`, `@can('enviar')`, `@can('adjuntar')` |
| `cliente/cotizaciones/show` | `GET /cliente/cotizaciones/{id}` | `$cotizacion` (con `items.material`, `solicitudEntidad.entidad`, `solicitudEntidad.solicitud`) | `POST route('cliente.cotizaciones.aceptar', $cotizacion)`. `POST route('cliente.cotizaciones.rechazar', $cotizacion)`: `motivo`. Permiso: `@can('responder', $cotizacion)`. Aviso: `$cotizacion->esUltimaVersionPosible()` |

## Entidad (`/entidad`)

| Vista | URL | Variables | Formularios / enlaces |
|---|---|---|---|
| `entidad/inicio` | `GET /entidad` | `$entidad`, `$solicitudesPendientes`, `$cotizacionesSinObra`, `$obras`, `$actividadesVencidas`, `$trabajadoresActivos` | Enlaces a `entidad.solicitudes.show`, `entidad.obras.create`, `obras.show` |
| `entidad/perfil` | `GET /entidad/perfil` | `$entidad` (`estaCompleta()`, `estado_verificacion`, `motivo_rechazo`) | `PUT route('entidad.perfil.update')`: `razon_social`, `nit`, `telefono_contacto`, `descripcion`, `certificado` (PDF). `POST route('entidad.perfil.verificacion')` |
| `entidad/trabajadores/index` | `GET /entidad/trabajadores` | `$trabajadores` (con `usuario`). **`session('cuenta_nueva')`** trae `correo` y `password` del trabajador recién creado: se muestran una sola vez. | `POST route('entidad.trabajadores.retirar', $trabajador)`. Permiso: `@can('retirar', $trabajador)` |
| `entidad/trabajadores/form` | `GET .../create` y `/{id}/edit` | `$trabajador` | `POST route('entidad.trabajadores.store')`: `nombre`, `correo`, `foto`, `es_lider`. `PUT route('entidad.trabajadores.update', $trabajador)`: `nombre`, `foto` (opcional), `es_lider` |
| `entidad/solicitudes/index` | `GET /entidad/solicitudes` | `$envios` (con `solicitud`, `ultimaCotizacion`), `$estado` | `GET` con `estado` |
| `entidad/solicitudes/show` | `GET /entidad/solicitudes/{envio}` | `$envio` (con `solicitud.adjuntos`, `solicitud.cliente`, `cotizaciones.items.material`) | `POST route('entidad.solicitudes.aprobar', $envio)`. `POST route('entidad.solicitudes.rechazar', $envio)`: `motivo`. Permisos: `@can('responder', $envio)`, `@can('cotizar', $envio)` (solo si no hay cotización o la última fue RECHAZADA, sin pasar el máximo de versiones: la misma regla del trigger), `@can('crearObra', $cotizacion)` |
| `entidad/cotizaciones/form` | `GET /entidad/solicitudes/{envio}/cotizacion` | `$envio`, `$materiales` (activos), `$anterior` (última cotización o null) | `POST route('entidad.cotizaciones.store', $envio)`: `plazo_estimado`, `tipo_plazo` (`HABILES`/`CALENDARIO`), `items[N][id_material]`, `items[N][detalle]`, `items[N][cantidad]`, `items[N][valor_unitario]`. Las filas sin material se ignoran: en el diseño pueden agregar o quitar filas con JavaScript. |
| `entidad/obras/index` | `GET /entidad/obras` | `$obras` (`v_resumen_obra`) | — |
| `entidad/obras/form` | `GET /entidad/cotizaciones/{id}/obra` | `$cotizacion`, `$lideres` | `POST route('entidad.obras.store', $cotizacion)`: `id_lider`, `fecha_inicio`, `fecha_fin_estimada` |

## Trabajador (`/trabajador`)

| Vista | URL | Variables |
|---|---|---|
| `trabajador/inicio` | `GET /trabajador` | `$trabajador` (con `entidad`), `$obrasLideradas` (`v_resumen_obra`), `$actividades` (`v_actividades_trabajador`: `nombre`, `rol_en_actividad`, `fecha_inicio`, `fecha_fin`, `estado`, `id_obra`) |

## Obra (compartida por cliente, entidad, líder y trabajadores)

| Vista | URL | Variables | Formularios (cada uno dentro de su `@can`) |
|---|---|---|---|
| `obras/show` | `GET /obras/{obra}` | `$obra` (con `resumen`, `insumos`, `resena`, `cronogramaBorrador`, `cronogramaVigente.actividades.trabajadores`, `...avances.evidencias`, `novedades` con `tipo`, `autor`, `adjuntos`), `$tiposNovedad`, `$esCliente` | **Estado:** `POST obras.finalizar` (`@can('finalizar')`), `obras.aprobar-entidad` (`aprobarComoEntidad`), `obras.aprobar-cliente` (`aprobarComoCliente`), `obras.cerrar` (`cerrar`). **Cronograma:** `POST cronogramas.store` (`gestionarCronograma`). **Avance:** `POST route('avances.store', $actividad)`: `titulo`, `descripcion`, `archivos[]` (`registrarAvance`). **Completar:** `POST actividades.completar`. **Novedad:** `POST route('novedades.store', $obra)`: `tipo_novedad`, `descripcion`, `dias_solicitados` (solo el líder), `archivos[]` (`registrarNovedad`). **Decidir:** `POST novedades.decision-entidad` / `novedades.decision-cliente`: `decision` (`APROBADA`/`RECHAZADA`), `observacion` (`decidirComoEntidad` / `decidirComoCliente`, sobre `$novedad`). **Cerrar novedad:** `POST novedades.cerrar`: `observacion` (`cerrar`, sobre `$novedad`). **Calificar:** `POST route('resenas.store', $obra)`: `calificacion_estrellas`, `comentario` (`calificar`) |
| `obras/cronograma` | `GET /cronogramas/{id}/editar` | `$cronograma` (con `actividades.trabajadores`), `$obra`, `$trabajadores` | `POST route('actividades.store', $cronograma)` y `PUT route('actividades.update', $actividad)`: `nombre`, `descripcion`, `fecha_inicio`, `fecha_fin`. `DELETE actividades.destroy`. `POST route('actividades.asignar', $actividad)`: `id_trabajador`, `rol_en_actividad` (`RESPONSABLE`/`APOYO`). `DELETE route('actividades.quitar', [$actividad, $trabajador])`. `POST cronogramas.publicar`. `DELETE cronogramas.destroy` |

Detalles de la vista de obra:
- El **cliente** solo recibe los avances ya publicados por el proceso nocturno y no recibe las novedades internas: eso ya viene filtrado desde el controlador.
- En un trabajador, `$actividad->pivot->rol_en_actividad` dice si es `RESPONSABLE` o `APOYO`.
- `$novedad->esExtensionDePlazo()`, `esperaDecisionEntidad()` y `esperaDecisionCliente()` sirven para mostrar el estado de la decisión.

## Super admin (`/admin`)

| Vista | URL | Variables | Formularios |
|---|---|---|---|
| `admin/inicio` | `GET /admin` | `$entidadesPendientes`, `$usuariosPorRol`, `$obrasPorEstado`, `$procesos` | — |
| `admin/entidades/index` | `GET /admin/entidades` | `$entidades`, `$estado` | `GET` con `estado` (`PENDIENTE`, `VERIFICADA`, `RECHAZADA`, `BORRADOR`, `TODAS`) |
| `admin/entidades/show` | `GET /admin/entidades/{id}` | `$entidad` (con `administrador`, `trabajadores_count`) | `POST admin.entidades.verificar`. `POST admin.entidades.rechazar`: `motivo` |
| `admin/usuarios/index` | `GET /admin/usuarios` | `$usuarios` (paginado: `{{ $usuarios->links('partes.paginacion') }}`), `$roles`, `$buscar`, `$rol` | `POST admin.usuarios.suspender` / `admin.usuarios.activar` |
| `admin/catalogos/index` | Materiales, tipos de novedad, tipos de archivo y parámetros | `$titulo`, `$ruta`, `$acciones`, `$campos`, `$registros` | Genérica: una sola vista sirve para los 4 catálogos |
| `admin/catalogos/form` | `.../create` y `.../{id}/edit` | `$titulo`, `$ruta`, `$campos`, `$registro` | Genérica: los campos salen de `$campos` |
| `admin/bitacora/index` | `GET /admin/bitacora` | `$ultimos`, `$historial`, `$procesos` | `POST admin.bitacora.ejecutar`: `proceso` (`expirar`, `avance`, `publicar`) |

---

Para ver todas las rutas con su nombre y su controlador:

```
php artisan route:list --except-vendor
```
