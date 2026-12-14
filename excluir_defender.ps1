# Excluye la carpeta del ERP, PHP y MariaDB del analisis en tiempo real de
# Windows Defender. Lo ejecuta una sola vez, como administrador:
#   Boton derecho sobre PowerShell > Ejecutar como administrador, luego:
#   powershell -ExecutionPolicy Bypass -File .\excluir_defender.ps1
# Es el ajuste que mas acelera la tienda en Windows: sin el, Defender revisa
# miles de archivos de vendor/ en cada peticion.

$ErrorActionPreference = 'Continue'

$esAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $esAdmin) {
    Write-Host 'Falta permiso de administrador. Abre PowerShell como administrador y vuelve a ejecutar este script.' -ForegroundColor Yellow
    exit 1
}

$rutas = New-Object System.Collections.Generic.List[string]
$rutas.Add($PSScriptRoot)
$rutas.Add((Join-Path (Split-Path $PSScriptRoot) 'mariadb-data'))

$phpExe = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.*8.3_*" -Directory -ErrorAction SilentlyContinue |
    ForEach-Object { Join-Path $_.FullName 'php.exe' } |
    Where-Object { Test-Path $_ } |
    Select-Object -First 1
if ($phpExe) {
    $rutas.Add((Split-Path $phpExe))
}

$clienteDb = 'C:\Program Files\MariaDB 13.1\bin\mariadb.exe'
if (Test-Path $clienteDb) {
    $rutas.Add((Split-Path (Split-Path $clienteDb)))
}

foreach ($ruta in ($rutas | Select-Object -Unique)) {
    if (-not (Test-Path $ruta)) {
        Write-Host "Omitido (no existe): $ruta" -ForegroundColor Yellow
        continue
    }
    try {
        Add-MpPreference -ExclusionPath $ruta -ErrorAction Stop
        Write-Host "Excluido: $ruta" -ForegroundColor Green
    } catch {
        Write-Host "No se pudo excluir $ruta : $($_.Exception.Message)" -ForegroundColor Red
    }
}

Write-Host ''
Write-Host 'Listo. Reinicia la tienda (cierra y abre iniciar_app.bat) para notar el cambio.'
