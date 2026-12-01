# Conecta ObraControl a un Gmail para que los correos (recuperar contraseña) salgan de verdad.
# Pide la "contraseña de aplicación" de 16 letras (https://myaccount.google.com/apppasswords),
# la guarda en el .env de este PC y envía un correo de prueba.
#
#   Uso:  powershell -ExecutionPolicy Bypass -File configurar_correo.ps1
param(
    [string]$Gmail = 'obracontrol210@gmail.com',   # cuenta que ENVÍA los correos
    [string]$Clave,                                # si no se pasa, se pide (oculta)
    [string]$Archivo,                              # .env a modificar
    [switch]$SinProbar
)
$ErrorActionPreference = 'Stop'
if (-not $Archivo) { $Archivo = Join-Path $PSScriptRoot '.env' }

if (-not $Clave) {
    Write-Host ''
    Write-Host "Los correos saldrán desde: $Gmail"
    Write-Host 'La clave se crea en https://myaccount.google.com/apppasswords (con esa misma cuenta).'
    $otro = Read-Host 'Presiona Enter para usar esa cuenta, o escribe otro Gmail'
    if ($otro.Trim()) { $Gmail = $otro.Trim() }
    $segura = Read-Host "Pega la contraseña de aplicación de $Gmail (no se ve al escribir)" -AsSecureString
    $Clave = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($segura))
}
$Clave = $Clave -replace '\s', ''
if ($Clave -notmatch '^[a-zA-Z]{16}$') {
    Write-Host 'Esa no parece una contraseña de aplicación: deben ser 16 letras. No se cambió nada.' -ForegroundColor Red
    exit 1
}

$valores = [ordered]@{
    MAIL_MAILER       = 'smtp'
    MAIL_SCHEME       = 'null'
    MAIL_HOST         = 'smtp.gmail.com'
    MAIL_PORT         = '587'
    MAIL_USERNAME     = $Gmail
    MAIL_PASSWORD     = "`"$Clave`""
    MAIL_FROM_ADDRESS = $Gmail
    MAIL_FROM_NAME    = '"ObraControl"'
}

$sinBom = New-Object Text.UTF8Encoding $false
$lineas = [Collections.Generic.List[string]]([IO.File]::ReadAllLines($Archivo, $sinBom))
foreach ($llave in $valores.Keys) {
    $nueva = "$llave=$($valores[$llave])"
    $i = $lineas.FindIndex([Predicate[string]] { param($l) $l -match "^$llave=" })
    if ($i -ge 0) { $lineas[$i] = $nueva } else { $lineas.Add($nueva) }
}
[IO.File]::WriteAllLines($Archivo, $lineas, $sinBom)
Write-Host 'Correo configurado en el .env.' -ForegroundColor Green

if (-not $SinProbar) {
    Push-Location $PSScriptRoot
    try {
        php artisan config:clear | Out-Null
        php artisan correo:probar $Gmail
        if ($LASTEXITCODE -eq 0) {
            Write-Host 'Reinicia Laravel y usa "¿Olvidaste tu contraseña?" con tu correo.' -ForegroundColor Green
        } else {
            Write-Host 'Google rechazó el envío. Revisa que la clave sea de esa misma cuenta y vuelve a ejecutar esto.' -ForegroundColor Red
        }
    } finally { Pop-Location }
}
