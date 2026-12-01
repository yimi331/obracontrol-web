# Enciende ObraControl para entrar desde cualquier celular y cualquier red.
# Se usa con doble clic en "Iniciar ObraControl" (escritorio). No cierres la ventana mientras la uses.
#
# 1. Enciende la página (Laravel) en el puerto 8000.
# 2. Abre ngrok con la dirección fija (composer-duckling-name.ngrok-free.dev).
#    Si ngrok falla, abre Cloudflare de respaldo (https://...trycloudflare.com, cambia cada vez).
# 3. Publica la dirección que quedó en un buzón de ntfy.sh con nombre aleatorio; la app la lee de ahí,
#    así el APK sigue funcionando aunque se use el respaldo.

$ErrorActionPreference = 'Continue'
$raiz = $PSScriptRoot
$buzon = 'oc-8a3de3fdd0cdae216075'          # el mismo que se compila en el APK (BUZON)
$cloudflared = 'C:\Program Files (x86)\cloudflared\cloudflared.exe'
$dominioFijo = 'https://composer-duckling-name.ngrok-free.dev'   # cuenta gratis de ngrok (no cambia)
$log = Join-Path $env:TEMP 'obracontrol-tunel.log'
$Host.UI.RawUI.WindowTitle = 'ObraControl - NO cierres esta ventana'

function Escribir($texto, $color = 'Gray') { Write-Host $texto -ForegroundColor $color }

function Responde($url) {
    try { return (Invoke-WebRequest "$url/up" -UseBasicParsing -TimeoutSec 8).StatusCode -eq 200 } catch { return $false }
}

function Publicar($url) {
    try {
        Invoke-RestMethod -Method Post "https://ntfy.sh/$buzon" -Body $url -TimeoutSec 15 | Out-Null
        return $true
    } catch { return $false }
}

function Abrir-Tunel {
    Get-Process cloudflared -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
    Remove-Item $log -ErrorAction SilentlyContinue
    $p = Start-Process $cloudflared -ArgumentList 'tunnel', '--no-autoupdate', '--url', 'http://127.0.0.1:8000' `
        -RedirectStandardError $log -WindowStyle Hidden -PassThru
    for ($i = 0; $i -lt 60; $i++) {
        Start-Sleep 1
        $m = Select-String -Path $log -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($m) { return @{ proceso = $p; url = $m.Matches[0].Value } }
    }
    return @{ proceso = $p; url = $null }
}

Escribir ''
Escribir '  Encendiendo ObraControl...' Yellow
Escribir ''

# ---- 0. Internet ----
if (-not (Test-Connection 1.1.1.1 -Count 1 -Quiet)) {
    Escribir '  [!] El portátil no tiene internet. Conéctalo a un Wi-Fi o comparte datos desde tu celular.' Red
    Escribir '      Cuando tenga internet, cierra esta ventana y vuelve a dar doble clic.' Red
    Read-Host '  Presiona Enter para salir'
    exit 1
}

# ---- 1. Base de datos ----
$mysql = Get-Service MySQL80 -ErrorAction SilentlyContinue
if ($mysql -and $mysql.Status -ne 'Running') {
    Escribir '  Encendiendo la base de datos (MySQL)...'
    try { Start-Service MySQL80 -ErrorAction Stop } catch { Escribir '  [!] No pude encender MySQL. Ábrelo desde "Servicios" de Windows (MySQL80).' Red }
}

# ---- 2. Página (Laravel) ----
if (-not (Responde 'http://127.0.0.1:8000')) {
    Escribir '  Encendiendo la página...'
    Start-Process php -ArgumentList '-d', 'xdebug.mode=off', 'artisan', 'serve', '--host=0.0.0.0', '--port=8000' `
        -WorkingDirectory $raiz -WindowStyle Hidden | Out-Null
    for ($i = 0; $i -lt 60 -and -not (Responde 'http://127.0.0.1:8000'); $i++) { Start-Sleep 1 }
}
if (-not (Responde 'http://127.0.0.1:8000')) {
    Escribir '  [!] La página no encendió. Revisa que MySQL esté encendido y vuelve a intentar.' Red
    Read-Host '  Presiona Enter para salir'
    exit 1
}
Escribir '  [OK] Página encendida' Green

function Abrir-Ngrok {
    Get-Process ngrok -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue
    $p = Start-Process ngrok -ArgumentList 'http', '8000', "--url=$dominioFijo" -WindowStyle Hidden -PassThru
    for ($i = 0; $i -lt 20; $i++) {
        Start-Sleep 1
        if ($p.HasExited) { break }
        if (Responde $dominioFijo) { return @{ proceso = $p; url = $dominioFijo } }
    }
    return $null
}

# ---- 3. Túnel + buzón ----
function Conectar {
    Escribir '  Abriendo la conexión a internet...'
    # Primero ngrok (dirección fija); si falla, Cloudflare (dirección nueva, la app la lee del buzón)
    $t = Abrir-Ngrok
    if ($t) { Escribir "  [OK] Dirección fija: $dominioFijo" Green }
    else {
        Escribir '  [!] ngrok no conectó (¿hay otra ventana de ngrok abierta?). Usando Cloudflare de respaldo...' Yellow
        $t = Abrir-Tunel
    }
    if (-not $t.url) { Escribir '  [!] El túnel no dio dirección. Reintentando...' Red; return $t }
    for ($i = 0; $i -lt 30 -and -not (Responde $t.url); $i++) { Start-Sleep 2 }
    if (Publicar $t.url) { Escribir '  [OK] Dirección enviada a la app' Green }
    else { Escribir '  [!] No pude avisarle la dirección a la app (ntfy.sh). Escríbela en el botón ⚙.' Red }
    Escribir ''
    Escribir '  ================================================================' Cyan
    Escribir '   LISTO. El instructor solo abre la app ObraControl y entra.' Cyan
    Escribir ''
    Escribir "   Sin app, en el navegador:  $($t.url)/app/" White
    Escribir "   Página web:                $($t.url)" White
    Escribir '  ================================================================' Cyan
    Escribir ''
    Escribir '  Deja esta ventana abierta (puedes minimizarla). Si la cierras, la app deja de funcionar.' Yellow
    Escribir ''
    return $t
}

$tunel = Conectar
$ultimaPublicacion = Get-Date

# ---- 4. Vigilar: si el túnel se cae, abre otro; cada 4 h vuelve a publicar (ntfy guarda 12 h) ----
$fallos = 0
while ($true) {
    Start-Sleep 30
    # Se revisa por internet (no por el proceso): así sirve igual para ngrok y Cloudflare
    if ($tunel.url -and (Responde $tunel.url)) { $fallos = 0 } else { $fallos++ }
    if ($fallos -ge 2) {
        $fallos = 0
        Escribir "  $(Get-Date -Format t)  El túnel se cayó, abriendo uno nuevo..." Yellow
        $tunel = Conectar
        $ultimaPublicacion = Get-Date
    } elseif (((Get-Date) - $ultimaPublicacion).TotalHours -ge 4) {
        if (Publicar $tunel.url) { $ultimaPublicacion = Get-Date }
    }
}
