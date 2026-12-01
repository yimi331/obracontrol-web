# Obra Control · API para la app móvil (Laravel)

La app móvil (Flutter) usa **la misma base de datos MySQL y el mismo proyecto Laravel** que la página web.
No hay otra base de datos ni otro servidor. Por eso:

- Un cliente que se registra en la app puede entrar en la web, y al revés.
- Un trabajador que la entidad crea en la web entra en la app con la contraseña generada.
- Lo que el líder sube desde el celular (avances, fotos, novedades) aparece en la web, y lo que la entidad aprueba en la web aparece en la app.

La API reutiliza los modelos, las Policies y las reglas de la base (triggers y procedimientos) de la web. Las reglas son idénticas en los dos lados.

---

## 1. Copiar los archivos

Copie el contenido de esta carpeta **encima** de su proyecto Laravel y acepte reemplazar.

| Archivo | Qué es |
|---|---|
| `app/Http/Controllers/Api/*` | **Nuevo.** Controladores de la API |
| `app/Http/Middleware/CuentaCompletaApi.php` | **Nuevo.** Igual que `CuentaCompleta`, pero responde JSON |
| `routes/api.php` | **Nuevo.** Rutas `/api/v1/...` |
| `config/sanctum.php` | **Nuevo.** Configuración de tokens |
| `database/migrations/...personal_access_tokens...` | **Nuevo.** Tabla de tokens |
| `database/sql/09_tokens_app_movil.sql` | **Nuevo.** La misma tabla, en SQL (opcional) |
| `tests/Feature/ApiAppMovilTest.php` | **Nuevo.** Prueba automática de toda la API |
| `app/Models/Usuario.php` | **Cambia 2 líneas:** `use HasApiTokens;` |
| `bootstrap/app.php` | **Cambia 2 líneas:** registra `routes/api.php` y el alias `cuenta.completa.api` |
| `composer.json` / `composer.lock` | Agregan el paquete `laravel/sanctum` |

> Si su compañero modificó `bootstrap/app.php`, `Usuario.php` o `composer.json` después de mandarme el zip, **no los reemplace**. Agregue a mano solo las líneas nuevas (están comentadas en cada archivo).

## 2. Instalar y crear la tabla de tokens

En la carpeta del proyecto:

```bash
composer install            # instala laravel/sanctum (ya está en composer.lock)
php artisan migrate         # crea la tabla personal_access_tokens
php artisan storage:link    # si no lo había hecho: las fotos se ven por URL
php artisan optimize:clear
```

Si prefiere no usar migraciones, ejecute en lugar de `migrate` el script `database/sql/09_tokens_app_movil.sql` en la base `obracontrol`.

Para comprobar que todo quedó bien:

```bash
php artisan route:list --path=api     # deben salir 30 rutas
php artisan test --filter=ApiAppMovilTest
```

## 3. Que los celulares lleguen al servidor

Todo corre en **un solo computador**: Laravel + MySQL. Los celulares y los demás computadores deben estar en **la misma red Wi-Fi**.

1. Averigüe la IP del computador servidor: `ipconfig` en Windows ("Dirección IPv4", por ejemplo `192.168.1.50`).
2. En el `.env` de ese computador, ponga:
   `APP_URL=http://192.168.1.50:8000`
   Es necesario para que las URL de las fotos funcionen en el celular.
3. Inicie Laravel escuchando en la red:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
4. Desde el navegador del celular abra `http://192.168.1.50:8000/up`. Si carga, la app también conectará.
   Si no carga, permita PHP en el **Firewall de Windows** (redes privadas).
5. Ejecute la app apuntando a esa IP:
   ```bash
   flutter run --dart-define=API_URL=http://192.168.1.50:8000/api/v1
   ```

La web se sigue usando igual (`http://192.168.1.50:8000` desde cualquier PC de la red).

---

## 4. Seguridad (mismo orden que la web)

1. `auth:sanctum`: token en el encabezado `Authorization: Bearer <token>`. Cerrar sesión borra el token.
2. `cuenta.completa.api`: si la cuenta tiene la contraseña generada o no aceptó la política, responde `403 {"codigo": "CAMBIAR_PASSWORD" | "ACEPTAR_POLITICA"}` y la app lleva a esa pantalla.
3. `rol:`: rutas de cliente y de trabajador separadas. SUPER_ADMIN y ADMIN_ENTIDAD usan solo la web.
4. **Policies** de la web: nadie ve obras, solicitudes ni cotizaciones ajenas.
5. **Base de datos**: si un trigger o procedimiento rechaza algo, la API responde `422 {"error": "mensaje de la base"}`.

Además, el login limita a 5 intentos fallidos por minuto, igual que la web. El cliente solo ve los avances ya publicados (`notificado`) y las novedades `visible_cliente`. Los trabajadores no ven precios.

## 5. Rutas (`/api/v1`)

| Método | Ruta | Quién | Qué hace |
|---|---|---|---|
| POST | `auth/login` | todos | `{correo, password}` → `{token, usuario}` |
| POST | `auth/registro-cliente` | público | Registra un cliente (usa `Cliente::registrar` de la web) |
| POST | `auth/logout` | sesión | Revoca el token |
| GET | `me` | sesión | Datos de la cuenta |
| PUT | `cuenta/password` | sesión | `{password_actual, password, password_confirmation}` |
| POST | `cuenta/politica` | sesión | `{acepta_politica: true}` |
| PUT | `cuenta/perfil` | cliente | Nombre y teléfono |
| GET | `catalogos/tipos-novedad` | sesión | Catálogo |
| GET | `notificaciones` | sesión | Calculadas del estado actual, sin tabla ni push |
| GET | `obras` | cliente / trabajador | Sus obras |
| GET | `obras/{id}` | según Policy | Resumen, cronograma, avances, novedades, insumos, equipo, reseña y permisos |
| POST | `obras/{id}/finalizar` | líder | Obra terminada → la entidad revisa |
| POST | `obras/{id}/aprobar-cliente` | cliente | Recibe la obra |
| POST | `obras/{id}/resena` | cliente | `{calificacion_estrellas 1-5, comentario}` |
| POST | `obras/{id}/novedades` | líder / cliente | multipart: `tipo_novedad, descripcion, dias_solicitados, archivos[]` |
| POST | `actividades/{id}/avances` | líder | multipart: `titulo, descripcion, archivos[]` (mínimo 1) |
| POST | `actividades/{id}/completar` | líder | Exige al menos un avance con evidencia (lo valida la base) |
| POST | `novedades/{id}/decision-cliente` | cliente | `{decision APROBADA/RECHAZADA, observacion}` |
| POST | `novedades/{id}/cerrar` | según Policy | `{observacion}` |
| GET | `trabajador/actividades` | trabajador | Su agenda |
| GET | `entidades?buscar=` | cliente | Entidades verificadas |
| GET | `entidades/{id}` | cliente | Detalle con reseñas |
| GET/POST | `solicitudes` | cliente | Listar / crear (multipart con `archivos[]`) |
| GET | `solicitudes/{id}` | cliente | Detalle, envíos y cotizaciones |
| POST | `solicitudes/{id}/adjuntos` | cliente | Más archivos |
| POST | `solicitudes/{id}/enviar` | cliente | `{entidades: [ids]}` |
| GET | `cotizaciones/{id}` | cliente | Ítems y montos |
| POST | `cotizaciones/{id}/aceptar` | cliente | Acepta |
| POST | `cotizaciones/{id}/rechazar` | cliente | `{motivo}` |

Archivos permitidos: jpg, jpeg, png, webp, heic, mp4, mov y pdf, hasta 100 MB. Se guardan en el mismo disco que la web, en las mismas carpetas (`evidencias`, `adjuntos/...`).

## 6. Prueba automática

`tests/Feature/ApiAppMovilTest.php` recorre por HTTP, con tokens como la app, **toda la vida de una obra**:

- registro del cliente en la app y login en la web con la misma cuenta
- solicitud con foto, envío a la entidad y cotización hecha por la entidad en la web
- rechazo y aceptación de cotizaciones
- primer ingreso del líder: cambio de contraseña y política
- avances con evidencia
- publicación nocturna al cliente
- novedad por clima con extensión de plazo
- cierre de la obra y calificación

También prueba que nadie ve datos ajenos. Resultado: **2 pruebas, 133 comprobaciones, todas correctas**. Las pruebas que ya tenía el proyecto siguen pasando igual que antes.
