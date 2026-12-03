# Configura el correo de esta instalacion de ASEIS desde una terminal de Windows.
$ErrorActionPreference = 'Stop'
$Host.UI.RawUI.WindowTitle = 'ASEIS - Configurar Gmail'
Write-Host 'ASEIS | Correo de recuperacion'
$correo = (Read-Host 'Correo completo de la cuenta que enviara desde Gmail').Trim()
if ($correo -notmatch '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$') {
    throw 'Introduce la direccion de correo completa.'
}

$directorio = Join-Path $env:LOCALAPPDATA 'ASEIS'
$destino = Join-Path $directorio 'gmail.env'
$pendiente = Join-Path $directorio ('gmail-' + [guid]::NewGuid().ToString('N') + '.tmp')
$origen = $env:ASEIS_GMAIL_ENV
Push-Location (Join-Path $PSScriptRoot '..')
try {
    $secreto = Read-Host 'Contrasena de aplicacion de Google (entrada oculta)' -AsSecureString
    try {
        $clave = ([System.Net.NetworkCredential]::new('', $secreto)).Password -replace '\s', ''
        if ($clave -cnotmatch '^[A-Za-z0-9]{16}$') {
            throw 'Google proporciona una clave de aplicacion de 16 caracteres.'
        }
        [void][System.IO.Directory]::CreateDirectory($directorio)
        [System.IO.File]::WriteAllLines($pendiente, [string[]]@(
            'MAIL_MAILER=smtp', 'MAIL_SCHEME=smtps', 'MAIL_HOST=smtp.gmail.com', 'MAIL_PORT=465',
            'MAIL_URL=null', "MAIL_USERNAME=$correo", "MAIL_PASSWORD=$clave",
            "MAIL_FROM_ADDRESS=$correo", 'MAIL_FROM_NAME=ASEIS'
        ))
    } finally {
        $clave = $null
        $secreto.Dispose()
    }

    # El contenedor temporal comprueba TLS y la autenticacion antes de activar el envio.
    $env:ASEIS_GMAIL_ENV = $pendiente.Replace('\', '/')
    @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    $smtp = config('mail.mailers.smtp');
    if (config('mail.default') !== 'smtp' || $smtp['host'] !== 'smtp.gmail.com'
        || $smtp['scheme'] !== 'smtps' || (int) $smtp['port'] !== 465 || $smtp['url'] !== null
        || empty($smtp['username']) || empty($smtp['password']) || config('mail.from.address') !== $smtp['username']) {
        exit(2);
    }
    $transporte = $app->make('mail.manager')->mailer('smtp')->getSymfonyTransport();
    $transporte->start();
    $transporte->stop();
} catch (Throwable $e) {
    exit(1);
}
'@ | docker compose run --no-deps --rm -T app php
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudo autenticar con Gmail. Comprueba la cuenta, la clave de aplicacion y la conexion. Se conserva la configuracion anterior.'
    }

    if ([System.IO.File]::Exists($destino)) {
        [System.IO.File]::Replace($pendiente, $destino, [NullString]::Value)
    } else {
        [System.IO.File]::Move($pendiente, $destino)
    }
    $env:ASEIS_GMAIL_ENV = $destino.Replace('\', '/')
    docker compose up -d --no-deps --no-build --wait --force-recreate app
    if ($LASTEXITCODE -ne 0) { throw 'Clave validada y guardada. Revisa el estado de Docker antes de reintentar la activacion.' }
    Write-Host 'Gmail autenticado. La recuperacion de ASEIS ya puede enviar correos.'
} finally {
    $env:ASEIS_GMAIL_ENV = $origen
    if (Test-Path -LiteralPath $pendiente) { Remove-Item -LiteralPath $pendiente }
    Pop-Location
}
