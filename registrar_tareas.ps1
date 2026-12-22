param(
    [switch]$Quitar
)

$ErrorActionPreference = 'Stop'
Set-Location -Path $PSScriptRoot

$tareas = @('CELILENM-BaseDatos', 'CELILENM-Programador', 'CELILENM-Colas', 'CELILENM-Respaldo')

if ($Quitar) {
    foreach ($nombre in $tareas) {
        Unregister-ScheduledTask -TaskName $nombre -Confirm:$false -ErrorAction SilentlyContinue
    }
    Write-Host 'Tareas de CELILEN''M eliminadas.'
    exit 0
}

$php = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.*8.3_*" -Directory -ErrorAction SilentlyContinue |
    ForEach-Object { Join-Path $_.FullName 'php.exe' } |
    Where-Object { Test-Path $_ } |
    Select-Object -First 1
if (-not $php) {
    $php = (Get-Command php.exe -ErrorAction SilentlyContinue).Source
}
if (-not $php) {
    throw 'No se encontro PHP 8.3. Ejecuta instalar.ps1 primero.'
}

$raiz = $PSScriptRoot
$configuracion = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 10)

try {
$accionBase = New-ScheduledTaskAction -Execute 'cmd.exe' -Argument '/d /c iniciar_bd.bat silencioso' -WorkingDirectory $raiz
$configuracionBase = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero)
Register-ScheduledTask -TaskName 'CELILENM-BaseDatos' -Action $accionBase `
    -Trigger (New-ScheduledTaskTrigger -AtLogOn) -Settings $configuracionBase -Force | Out-Null

$comandoProgramador = "`$env:PHPRC='$raiz'; & '$php' artisan schedule:run --no-interaction"
$accionProgramador = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument "-NoProfile -WindowStyle Hidden -Command `"$comandoProgramador`"" -WorkingDirectory $raiz
$disparadorProgramador = New-ScheduledTaskTrigger -Once -At (Get-Date).Date `
    -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration (New-TimeSpan -Days 3650)
Register-ScheduledTask -TaskName 'CELILENM-Programador' -Action $accionProgramador `
    -Trigger $disparadorProgramador -Settings $configuracion -Force | Out-Null

$comandoColas = "`$env:PHPRC='$raiz'; & '$php' artisan queue:work --stop-when-empty --max-time=55 --tries=3 --no-interaction"
$accionColas = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument "-NoProfile -WindowStyle Hidden -Command `"$comandoColas`"" -WorkingDirectory $raiz
$disparadorColas = New-ScheduledTaskTrigger -Once -At (Get-Date).Date `
    -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration (New-TimeSpan -Days 3650)
Register-ScheduledTask -TaskName 'CELILENM-Colas' -Action $accionColas `
    -Trigger $disparadorColas -Settings $configuracion -Force | Out-Null

$comandoRespaldo = "& '$raiz\respaldar.ps1'"
$accionRespaldo = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -Command `"$comandoRespaldo`"" -WorkingDirectory $raiz
Register-ScheduledTask -TaskName 'CELILENM-Respaldo' -Action $accionRespaldo `
    -Trigger (New-ScheduledTaskTrigger -Daily -At '22:00') -Settings $configuracion -Force | Out-Null

} catch {
    Write-Host 'No se pudieron registrar las tareas: Windows no dio permiso.' -ForegroundColor Red
    Write-Host 'Abre PowerShell como administrador (clic derecho > Ejecutar como administrador) y vuelve a ejecutar este script.' -ForegroundColor Yellow
    exit 1
}

Write-Host 'Tareas registradas:'
Get-ScheduledTask -TaskName $tareas | Select-Object TaskName, State | Format-Table -AutoSize | Out-String | Write-Host
Write-Host 'Para quitarlas despues: powershell -ExecutionPolicy Bypass -File registrar_tareas.ps1 -Quitar'
