# ObraControl — Proyecto Laravel completo

Sistema web para gestionar obras de remodelación: solicitudes, cotizaciones, obras, cronogramas,
avances con evidencias y novedades. Laravel 13 (MVC) sobre la base de datos MySQL `obracontrol`.

Este proyecto ya trae todo: modelos, controladores, seguridad, rutas, vistas con diseño, CSS,
imágenes, comandos y pruebas. **No trae** la carpeta `vendor` (se descarga con Composer) ni el
archivo `.env` (lleva contraseñas): se crea desde `.env.example`.

## Requisitos

- PHP 8.3 o superior con las extensiones `pdo_mysql`, `intl`, `mbstring`, `fileinfo` y `openssl` habilitadas en `php.ini`
- Composer
- MySQL 8 con la base `obracontrol` ya instalada (scripts de `02_Base_Datos/03_Scrips_SQL/v2/`, empezando por `00_instalar.sql`)

## Instalación (en la carpeta del proyecto)

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link
```

Abran el `.env` y pongan la contraseña de MySQL en `DB_PASSWORD`. Lo demás ya viene listo:

```env
DB_CONNECTION=mysql
DB_DATABASE=obracontrol
DB_USERNAME=root
DB_PASSWORD=su_contraseña
DB_COLLATION=utf8mb4_0900_ai_ci
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
APP_LOCALE=es
APP_TIMEZONE=America/Bogota
APP_URL=http://127.0.0.1:8000
```

Después:

```powershell
php artisan optimize:clear
php artisan obracontrol:crear-super-admin
php artisan serve
```

Abran `http://127.0.0.1:8000`. `APP_URL` debe ser exactamente esa dirección, o las fotos salen rotas.

## Para la presentación

```powershell
php artisan obracontrol:datos-demo
```

Llena el sistema con entidades, trabajadores, un cliente, una obra en curso y cotizaciones.
Todas las cuentas usan la contraseña **Demo12345**: `admin@demo.co`, `camila@demo.co` (cliente),
`andina@demo.co` (entidad), `laura@demo.co` (líder), `carlos@demo.co` (apoyo) y
`cubierta@demo.co` (entidad en revisión). Úsenlo en una base recién instalada.

## Pruebas

Las pruebas usan una base **aparte** (`obracontrol_test`), nunca la real. La primera vez
(y cuando cambien los scripts de `database/sql`) hay que crearla como copia de la base real:

```powershell
powershell -ExecutionPolicy Bypass -File database/crear_base_pruebas.ps1
php artisan test
```

Deben pasar 30 pruebas. Si `phpunit.xml` apuntara a la base real, las pruebas se detienen
solas sin tocar nada (`tests/TestCase.php`). Necesitan la extensión **gd** de PHP
(`extension=gd` en `php.ini`).

## Documentación

- `docs/INSTALACION.md`: seguridad, flujo completo para probar y advertencias
- `docs/VISTAS.md`: qué variables y formularios usa cada vista

## Errores comunes

| Error | Causa | Solución |
|---|---|---|
| `could not find driver` | Falta `pdo_mysql` | Habilitar `extension=pdo_mysql` en `php.ini` |
| `Connection: sqlite` | El `.env` dice `DB_CONNECTION=sqlite` | Cambiar a `mysql` y ejecutar `php artisan optimize:clear` |
| `Cache store [sync] is not defined` | `CACHE_STORE=sync` | `CACHE_STORE=file` (`sync` es solo para `QUEUE_CONNECTION`) |
| `Access denied for user` | Usuario o contraseña de MySQL | Revisar `DB_USERNAME` y `DB_PASSWORD` |
| Fotos rotas | `APP_URL` distinta a la del navegador | Igualarla y `php artisan optimize:clear` |
| Se ve sin estilos | Faltan archivos en `public/css` o `public/img` | Vienen en este proyecto; no borrar esas carpetas |
