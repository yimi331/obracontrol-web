# Crea (o vuelve a crear) la base de datos de PRUEBAS, separada de la real.
# Copia la base del .env (tablas, triggers, procedimientos, eventos y datos)
# a "<DB_DATABASE>_test". Las pruebas automáticas (php artisan test) usan
# SOLO esa copia, así nunca ensucian la base real.
#
#   Uso (desde la carpeta del proyecto):
#     powershell -ExecutionPolicy Bypass -File database/crear_base_pruebas.ps1
#
# Vuelva a ejecutarlo cuando cambie la estructura de la base (scripts de database/sql)
# o cuando quiera dejar la base de pruebas limpia otra vez.

$ErrorActionPreference = 'Stop'
$raiz = Split-Path $PSScriptRoot -Parent

# Leer la conexión del .env
$envVars = @{}
Get-Content (Join-Path $raiz '.env') | ForEach-Object {
    if ($_ -match '^\s*(DB_[A-Z_]+)\s*=\s*(.*)\s*$') { $envVars[$matches[1]] = $matches[2].Trim('"', "'") }
}
$origen  = $envVars['DB_DATABASE']
$destino = "${origen}_test"
$usuario = $envVars['DB_USERNAME']
$servidor = if ($envVars['DB_HOST']) { $envVars['DB_HOST'] } else { '127.0.0.1' }
$puerto  = if ($envVars['DB_PORT']) { $envVars['DB_PORT'] } else { '3306' }

# Buscar mysql y mysqldump (PATH o instalación típica de MySQL 8)
$bin = @('C:\Program Files\MySQL\MySQL Server 8.0\bin', 'C:\Program Files\MySQL\MySQL Server 8.4\bin', 'C:\xampp\mysql\bin') |
    Where-Object { Test-Path (Join-Path $_ 'mysql.exe') } | Select-Object -First 1
$mysql = if ($bin) { Join-Path $bin 'mysql.exe' } else { 'mysql' }
$dump  = if ($bin) { Join-Path $bin 'mysqldump.exe' } else { 'mysqldump' }

$env:MYSQL_PWD = $envVars['DB_PASSWORD']
$conexion = "-h $servidor -P $puerto -u $usuario"

Write-Host "Copiando '$origen' -> '$destino' ..."
cmd /c "`"$mysql`" $conexion -e `"DROP DATABASE IF EXISTS ``$destino``; CREATE DATABASE ``$destino`` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;`""
if ($LASTEXITCODE -ne 0) { throw 'No se pudo crear la base de pruebas.' }

cmd /c "`"$dump`" $conexion --routines --triggers --events --single-transaction --skip-add-locks $origen | `"$mysql`" $conexion $destino"
if ($LASTEXITCODE -ne 0) { throw 'No se pudo copiar la base.' }

# Los eventos (procesos nocturnos) quedan apagados en la copia: las pruebas
# llaman los procedimientos cuando los necesitan.
$eventos = cmd /c "`"$mysql`" $conexion -N -e `"SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA='$destino'`""
foreach ($ev in @($eventos | Where-Object { $_ })) {
    cmd /c "`"$mysql`" $conexion -e `"ALTER EVENT ``$destino``.``$ev`` DISABLE`""
}

$tablas = cmd /c "`"$mysql`" $conexion -N -e `"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$destino'`""
$triggers = cmd /c "`"$mysql`" $conexion -N -e `"SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='$destino'`""
Remove-Item Env:\MYSQL_PWD
Write-Host "Listo: '$destino' con $tablas tablas/vistas y $triggers triggers. Ya puede correr: php artisan test"
