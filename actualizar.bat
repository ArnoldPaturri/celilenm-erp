@echo off
setlocal
cd /d "%~dp0"
set "ERP_PHP="
for /d %%I in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.*8.3_*") do if exist "%%~fI\php.exe" set "ERP_PHP=%%~fI\php.exe"
if not defined ERP_PHP for /f "delims=" %%I in ('where php.exe 2^>nul') do if not defined ERP_PHP set "ERP_PHP=%%I"
if not defined ERP_PHP (
    echo No se encontro PHP. Revisa la instalacion de PHP 8.3 y su ruta.
    goto :error
)
if exist "%~dp0php.ini" set "PHPRC=%~dp0"
if not exist "vendor\autoload.php" (
    echo Faltan las dependencias del ERP. Ejecuta instalar.ps1.
    goto :error
)
set "APP_URL=http://127.0.0.1:8000"
set "ASSET_URL=%APP_URL%"
set "SESSION_LIFETIME=720"
set "DEBUGBAR_ENABLED=false"

"%ERP_PHP%" -r "exit(@fsockopen('127.0.0.1',3306) ? 0 : 1);"
if errorlevel 1 (
    echo Iniciando la base de datos de la tienda...
    powershell -NoProfile -Command "Start-Process -FilePath $env:ComSpec -ArgumentList '/d /c iniciar_bd.bat silencioso' -WorkingDirectory (Get-Location).Path -WindowStyle Hidden"
    "%ERP_PHP%" -r "for ($i=0;$i<40;$i++) { if (@fsockopen('127.0.0.1',3306)) exit(0); usleep(500000); } exit(1);"
    if errorlevel 1 (
        echo MariaDB no pudo iniciar. Abre iniciar_bd.bat para ver el detalle.
        goto :error
    )
)

echo Respaldando la base y los archivos antes de actualizar...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0respaldar.ps1"
if errorlevel 1 (
    echo No se pudo hacer el respaldo. La actualizacion se cancela para no perder datos.
    goto :error
)

echo Actualizando la base de datos de la tienda...
"%ERP_PHP%" -d memory_limit=512M artisan migrate --force --no-interaction
if errorlevel 1 goto :error

echo Limpiando cache de pantallas y configuracion...
"%ERP_PHP%" artisan view:clear >nul
"%ERP_PHP%" artisan config:clear >nul
"%ERP_PHP%" artisan route:clear >nul

echo.
echo Listo. Ya puedes abrir la tienda con iniciar_app.bat.
exit /b 0

:error
echo.
echo La actualizacion no termino. Copia este mensaje y envialo.
pause
exit /b 1
