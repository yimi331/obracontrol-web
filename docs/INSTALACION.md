# Obra Control — Instalación del backend completo

Este paquete trae **el sistema completo**: modelos, controladores de los 5 roles, seguridad
(middleware y Policies), validaciones, rutas, los comandos de consola y **todas las vistas con su
diseño final** (login, registro y las pantallas internas de los 5 roles). Incluye todo lo que ya se
había instalado, así que se copia todo de una vez.

## 1. Copiar los archivos

Descompriman el zip en la **raíz del proyecto** (donde está `artisan`) y acepten reemplazar.

| Carpeta | Qué trae |
|---|---|
| `app/Models/` | 24 modelos (uno por tabla), los 2 modelos base (`BaseModel`, `ReadOnlyModel`), 7 de vistas SQL (`Vistas/`) y 2 traits (`Concerns/`) |
| `app/Http/Controllers/` | `Auth/`, `Cliente/`, `Entidad/`, `Trabajador/`, `Obra/` (compartidos), `Admin/` y el `Controller.php` base |
| `app/Http/Middleware/` | `VerificarRol`, `CuentaCompleta`, `EntidadVerificada` |
| `app/Http/Requests/` | Validaciones de registro, solicitud y cotización |
| `app/Policies/` | Quién puede hacer qué en cada registro (obra, novedad, solicitud, cotización, trabajador) |
| `app/Providers/AppServiceProvider.php` | El super admin puede ver todo, Laravel avisa si se ignora un campo y las fechas salen en español |
| `app/Console/Commands/` | `CrearSuperAdmin.php` (`php artisan obracontrol:crear-super-admin`) y `DatosDemo.php` (`php artisan obracontrol:datos-demo`, datos para la presentación) |
| `bootstrap/app.php` | Manejador de errores de la base de datos y alias de los middleware |
| `config/obracontrol.php` | Versión de la política de datos |
| `lang/es/validation.php` | Mensajes de validación en español |
| `routes/web.php` | Las rutas de todo el sistema |
| `resources/views/` | Todas las vistas con diseño: `layouts/app.blade.php` (cabecera y menú lateral por rol), los componentes de `components/` y las pantallas de cada rol |
| `public/css/` | `app.css` (diseño de las pantallas internas), `index.css` (login), `registro.css` (crear cuenta) y `formularios.css` |
| `public/img/` | El logo y las 2 imágenes del login y del registro |
| `public/js/` | `mostrar-password.js` |
| `tests/Feature/` | Pruebas automáticas: login, registro y el flujo completo de una obra |
| `docs/` | Esta guía y `VISTAS.md` (contrato de cada vista con su controlador) |

**`registro.css` ahora viene en el paquete.** Si la página de crear cuenta se veía sin estilos (los
botones de radio sueltos y el logo gigante), era porque faltaba ese archivo en `public/css/`.

**Si quedaron de los pasos anteriores, bórrenlos:** `resources/views/paneles/`,
`resources/views/welcome.blade.php` y `public/css/simple.css` (ya no lo usa ninguna vista).

## 2. Ajustar el `.env`

```env
APP_URL=http://127.0.0.1:8000
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
```

- `APP_LOCALE=es`: los mensajes de validación y las fechas salen en español.
- `APP_URL` **debe ser la misma dirección con la que abren el sistema** en el navegador (con el
  puerto). Con ella se arman los enlaces de las fotos, evidencias y certificados: si no coincide,
  las imágenes salen rotas. Con `php artisan serve` es `http://127.0.0.1:8000`.

## 3. Habilitar los archivos públicos

Para que se vean las fotos, evidencias, adjuntos y certificados:

```powershell
php artisan storage:link
```

Se ejecuta una sola vez. Crea un acceso desde `public/storage` hacia `storage/app/public`.

## 4. Limpiar y revisar

```powershell
php artisan optimize:clear
php artisan route:list --except-vendor
php artisan serve
```

`route:list` debe mostrar unas 98 rutas, sin errores.

## 4.1 Datos para la presentación

Para mostrar el sistema con información real sin llenarlo a mano:

```powershell
php artisan obracontrol:datos-demo
```

Crea 3 entidades (2 verificadas y 1 en revisión), 3 trabajadores, un cliente, una obra de baño en
ejecución con cronograma, avances con fotos y novedades (una extensión de plazo esperando al
cliente), y una solicitud de cocina con 2 cotizaciones por revisar. Todas las cuentas usan la
contraseña **Demo12345**:

| Cuenta | Para mostrar |
|---|---|
| `admin@demo.co` | Panel del super admin, verificar a Cubierta Urbana, catálogos, procesos |
| `camila@demo.co` | Cliente: su obra, aprobar la extensión, comparar cotizaciones |
| `andina@demo.co` | Entidad: obra, cronograma, trabajadores, cotizar |
| `laura@demo.co` | Trabajadora líder de la obra: registrar avances y novedades |
| `carlos@demo.co` | Trabajador de apoyo: solo ve sus actividades |
| `cubierta@demo.co` | Entidad en revisión: ve el aviso de verificación |

Úsenlo en una base de datos **recién instalada**: si los correos ya existen, el comando se detiene.

## 4.2 Pruebas automáticas

```powershell
php artisan test
```

Deben pasar las 26 pruebas. Usan la misma base de datos del `.env`, así que córranlas en una base
recién instalada (antes de los datos demo): crean usuarios y obras de prueba.

## 4.3 Continuar con Google (opcional)

Mientras `GOOGLE_CLIENT_ID` esté vacío en el `.env`, el botón de Google no aparece y todo
funciona con correo y contraseña. Para activarlo:

1. Entrar a <https://console.cloud.google.com/> con una cuenta de Google y crear un proyecto
   (por ejemplo "ObraControl").
2. **API y servicios → Pantalla de consentimiento de OAuth**: tipo *Externo*, nombre "ObraControl",
   correo de soporte. En *Usuarios de prueba* agregar los correos que van a entrar con Google
   (mientras la app esté "en pruebas", solo esos pueden).
3. **Credenciales → Crear credenciales → ID de cliente de OAuth → Aplicación web**.
   En *URI de redireccionamiento autorizados* agregar **todas** las direcciones por donde se entra:
   - `http://127.0.0.1:8000/auth/google/callback`
   - `http://localhost:8000/auth/google/callback`
   - `https://composer-duckling-name.ngrok-free.dev/auth/google/callback` (el dominio fijo de ngrok)

   Las direcciones de Cloudflare (`*.trycloudflare.com`) cambian cada vez, así que con ellas
   el botón de Google no funciona: se entra con correo y contraseña.
4. Copiar el *ID de cliente* y el *Secreto* al `.env`:

   ```env
   GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
   ```

   y correr `php artisan config:clear`.
5. **Para la app Android**, crear otra credencial: *ID de cliente de OAuth → Android*, con
   paquete `co.obracontrol.obracontrol_app` y la huella SHA-1 de la llave con la que se firma el
   APK (se ve con `cd app_movil/android` y `./gradlew signingReport`). Esta no se copia a ningún
   lado; solo le dice a Google que confíe en el APK. Luego compilar el APK con el ID **web**:

   ```powershell
   flutter build apk --dart-define=BUZON=... --dart-define=GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
   ```

Cómo funciona: si el correo de Google ya tiene cuenta (de cualquier rol), entra directo. Si es
nuevo, se le piden los datos de cliente (tipo de persona, nombre, documento, celular y la
política) y queda como **cliente**. Las empresas se siguen registrando con el formulario normal
(necesitan NIT y certificado) y después pueden entrar con Google si usan el mismo correo.

## 5. Probar el flujo completo

Con su super admin y dos navegadores (o una ventana normal y otra de incógnito):

1. **Registro de entidad** (`/registro`, pestaña Corporativo) → en **Perfil de la entidad**, completen descripción y certificado PDF → **Solicitar verificación**.
2. **Super admin** → Entidades → la entidad → **Verificar**.
3. **Entidad** → Trabajadores → registren un trabajador con «Puede ser líder» marcado y anoten la contraseña que aparece (solo se muestra una vez). Registren otro sin líder.
4. **Registro de cliente** → Nueva solicitud → enviarla a la entidad.
5. **Entidad** → Solicitudes → **Aceptar y cotizar** → llenen ítems → enviar.
6. **Cliente** → la solicitud → la cotización → **Aceptar**.
7. **Entidad** → Inicio → **Crear la obra** (eligiendo el líder) → **Armar el cronograma** → agreguen una actividad, asignen un **Responsable** → **Publicar**.
8. **Líder** (inicia sesión con la contraseña generada: le pide cambiarla y aceptar la política) → Obras que lideras → registra un avance con una foto → **Completar** la actividad.
9. **Super admin** → Procesos → **Recalcular el avance** y **Publicar los avances**. Ahora el cliente ve el avance.
10. **Líder** registra una novedad «Condiciones climáticas» con foto y 3 días; la **entidad** la aprueba; el **cliente** la aprueba → la fecha de fin de la obra sube 3 días.
11. Cierre: **líder** marca la obra terminada → **entidad** aprueba → **cliente** recibe → **entidad** cierra → **cliente** califica.

## 6. Cómo está organizada la seguridad

Cada petición pasa por estas capas, en orden:

1. **`auth`**: tener la sesión iniciada.
2. **`cuenta.completa`**: haber cambiado la contraseña generada y aceptado la política.
3. **`rol:...`**: tener el rol del panel (`/cliente`, `/entidad`, `/trabajador`, `/admin`).
4. **`entidad.verificada`** (solo entidad): estar verificada para usar trabajadores, solicitudes y obras.
5. **Policy** (dentro del controlador): que el registro sea de quien lo pide. Un cliente que cambie
   el número en la URL para ver la obra de otro recibe 403.
6. **Base de datos**: los CHECK, triggers y procedimientos validan las reglas del negocio.
   Sus mensajes llegan al usuario gracias al manejador de `bootstrap/app.php`.

**El cargo de líder es por obra:** todos los trabajadores entran con el rol TRABAJADOR, y en cada
obra donde son `id_lider` ven las opciones de líder.

## 7. Advertencias

- **Los procedimientos almacenados no se llaman dentro de `DB::transaction()`.** `sp_aceptar_cotizacion`,
  `sp_publicar_cronograma`, `sp_nueva_version_cronograma` y los procesos nocturnos hacen su propio
  COMMIT. Si se llaman dentro de una transacción de Laravel, aparece el error «SAVEPOINT ... does not exist».
- **Recuperar la contraseña quedó pendiente.** El enlace «¿Olvidaste tu contraseña?» del login no hace nada todavía.
- **Los archivos se guardan en el disco `public`** (`storage/app/public`). Para usar un servicio en la
  nube después, se agrega `'archivos' => env('FILESYSTEM_ARCHIVOS', 'public')` en `config/filesystems.php`
  y se cambia el disco, sin tocar los modelos.
- Antes de la sustentación o de desplegar: cambiar a la cuenta `oc_app` en el `.env` y poner `APP_DEBUG=false`.
