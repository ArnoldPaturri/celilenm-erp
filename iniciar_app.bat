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
    echo Faltan las dependencias del ERP. Instalando con Composer ^(primera vez^)...
    where composer.bat >nul 2>&1 && set "ERP_COMPOSER=composer.bat"
    if not defined ERP_COMPOSER where composer >nul 2>&1 && set "ERP_COMPOSER=composer"
    if not defined ERP_COMPOSER (
        echo No se encontro Composer. Ejecuta antes instalar.ps1 o instala Composer.
        goto :error
    )
    call %ERP_COMPOSER% install --no-interaction --prefer-dist
    if errorlevel 1 (
        echo composer install fallo. Revisa tu conexion a internet e intentalo de nuevo.
        goto :error
    )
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
if not exist "public\build\manifest.json" (
    call preparar_terminal.bat silencioso
    if errorlevel 1 (
        echo No se pudo preparar el punto de venta. Revisa el mensaje anterior.
        goto :error
    )
)
"%ERP_PHP%" artisan config:cache >nul 2>&1
"%ERP_PHP%" artisan route:cache >nul 2>&1
"%ERP_PHP%" artisan event:cache >nul 2>&1
echo Mostrador: %APP_URL%/admin/mostrador
echo Manten esta ventana abierta mientras uses la tienda.
cd public
"%ERP_PHP%" -d memory_limit=512M -d opcache.memory_consumption=256 -d opcache.max_accelerated_files=20000 -d realpath_cache_size=8192K -S 127.0.0.1:8000 "%~dp0router.php"
if errorlevel 1 goto :error
exit /b 0

:error
pause
exit /b 1
