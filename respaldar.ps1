param(
    [string]$Destino = (Join-Path (Split-Path $PSScriptRoot) 'respaldos'),
    [int]$DiasConservar = 30
)

$ErrorActionPreference = 'Stop'
Set-Location -Path $PSScriptRoot

$configuracion = @{}
Get-Content '.env' | Where-Object { $_ -match '^\s*([A-Z_]+)=(.*)$' } | ForEach-Object {
    $configuracion[$matches[1]] = $matches[2].Trim().Trim('"')
}

$cliente = @(
    'C:\Program Files\MariaDB 13.1\bin\mariadb-dump.exe'
    (Get-ChildItem "$env:ProgramFiles\MariaDB*\bin\mariadb-dump.exe" -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -First 1

if (-not $cliente) {
    throw 'No se encontro mariadb-dump.exe. Instala MariaDB 13.1 o ajusta la ruta en respaldar.ps1.'
}

$sello = Get-Date -Format 'yyyyMMdd_HHmmss'
New-Item -ItemType Directory -Force -Path $Destino | Out-Null
$zip = Join-Path $Destino "celilenm_$sello.zip"
$preparacion = Join-Path $env:TEMP "celilenm_respaldo_$sello"
New-Item -ItemType Directory -Force -Path (Join-Path $preparacion 'base') | Out-Null

$servidor = $configuracion['DB_HOST']
$puerto = $configuracion['DB_PORT']
$usuario = $configuracion['DB_USERNAME']
$clave = $configuracion['DB_PASSWORD']
$baseDeDatos = $configuracion['DB_DATABASE']
$sql = Join-Path $preparacion 'base\erp_tienda.sql'

$clavePrevia = $env:MYSQL_PWD
$env:MYSQL_PWD = $clave

try {
    & $cliente "--host=$servidor" "--port=$puerto" "--user=$usuario" --skip-ssl --single-transaction "--result-file=$sql" $baseDeDatos
    if ($LASTEXITCODE -ne 0) {
        throw "mariadb-dump fallo con codigo $LASTEXITCODE."
    }

    Copy-Item '.env' (Join-Path $preparacion '.env')
    $privado = Join-Path $PSScriptRoot 'storage\app\private'
    if (Test-Path $privado) {
        New-Item -ItemType Directory -Force -Path (Join-Path $preparacion 'storage\app') | Out-Null
        Copy-Item $privado (Join-Path $preparacion 'storage\app\private') -Recurse
    }

    Compress-Archive -Path (Join-Path $preparacion '*') -DestinationPath $zip -Force
} finally {
    Remove-Item $preparacion -Recurse -Force -ErrorAction SilentlyContinue

    if ($null -eq $clavePrevia) {
        Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
    } else {
        $env:MYSQL_PWD = $clavePrevia
    }
}

Get-ChildItem $Destino -Filter 'celilenm_*.zip' |
    Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$DiasConservar) } |
    Remove-Item

Write-Host "Respaldo listo: $zip"
Write-Host 'Para restaurar archivos: extrae el zip en la carpeta del proyecto. La base esta en base\erp_tienda.sql.'
