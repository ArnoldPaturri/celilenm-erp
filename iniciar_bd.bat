@echo off
setlocal
cd /d "%~dp0"
set "ERP_DB_BIN=%ProgramFiles%\MariaDB 13.1\bin"
set "ERP_DATA=%~dp0..\mariadb-data"
if not exist "%ERP_DB_BIN%\mariadbd.exe" (
    echo No se encontro el servidor MariaDB en "%ERP_DB_BIN%".
    goto :error
)
if not exist "%ERP_DATA%\erp_tienda" (
    echo No se encontro la base de la tienda en "%ERP_DATA%". Verifica la ubicacion de los datos.
    goto :error
)
"%ERP_DB_BIN%\mariadb-admin.exe" --protocol=tcp --host=127.0.0.1 --port=3306 --skip-ssl ping >nul 2>nul
if not errorlevel 1 (
    echo MariaDB ya esta disponible en el puerto 3306.
    exit /b 0
)
echo Iniciando MariaDB en 127.0.0.1:3306...
"%ERP_DB_BIN%\mariadbd.exe" --defaults-file="%ERP_DATA%\my.ini" --datadir="%ERP_DATA%" --bind-address=127.0.0.1 --port=3306 --console
if errorlevel 1 goto :error
exit /b 0

:error
if /i not "%~1"=="silencioso" pause
exit /b 1
