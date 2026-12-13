@echo off
setlocal
cd /d "%~dp0"
where npm.cmd >nul 2>nul
if errorlevel 1 (
    echo Hace falta Node.js con npm para preparar el terminal.
    goto :error
)
if not exist "node_modules\.bin\vite.cmd" (
    echo Instalando las versiones de JavaScript fijadas por el proyecto...
    call npm.cmd ci --no-audit --no-fund
    if errorlevel 1 goto :error
)
echo Preparando el punto de venta...
call "node_modules\.bin\vite.cmd" build
if errorlevel 1 goto :error
if not exist "public\build\manifest.json" goto :error
echo Terminal preparado. Ya puedes abrir Vender en el mostrador.
exit /b 0

:error
echo La preparacion no termino. Revisa el mensaje anterior y vuelve a ejecutar preparar_terminal.bat.
if /i not "%~1"=="silencioso" pause
exit /b 1
