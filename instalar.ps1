# Instalador de la laptop de la tienda (CELILEN'M Comercial)
# Uso: en PowerShell, dentro de la carpeta aureuserp clonada:
#   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
#
# Modos:
#  - Con respaldo: si existe .\respaldo\erp_tienda.sql (o el de storage/app/backups),
#    crea la base y lo importa (incluye plugins, productos y datos).
#  - Sin respaldo: instala el ERP vacío con erp:install (admin@tienda.local con la clave que definiste)
#    y luego activas Perú/Protectores desde Complementos.
# En ambos casos, lo ideal es copiar ademas el .env original por USB (misma APP_KEY)
# para conservar las claves cifradas (SOL, SIRE, Gemini) ya guardadas.

$ErrorActionPreference = 'Continue'
Set-Location -Path $PSScriptRoot

function Refresh-Path {
    $maquina = [Environment]::GetEnvironmentVariable('Path', 'Machine')
    $usuario = [Environment]::GetEnvironmentVariable('Path', 'User')
    $env:Path = "$maquina;$usuario;$env:Path"
}

function Test-Comando {
    param([string]$Nombre)
    return [bool](Get-Command $Nombre -ErrorAction SilentlyContinue)
}

function Instalar-ConWinget {
    param([string]$Id, [string]$Etiqueta)
    if (-not (Test-Comando 'winget')) {
        Write-Host "  winget no disponible: instala $Etiqueta manualmente." -ForegroundColor Yellow
        return
    }
    Write-Host "Instalando $Etiqueta con winget..."
    winget install --id $Id --exact --accept-package-agreements --accept-source-agreements --silent
    Refresh-Path
}

Write-Host '=== CELILEN''M Comercial: instalación en esta laptop ===' -ForegroundColor Cyan

# 1) Prerrequisitos
if (-not (Test-Comando 'php')) { Instalar-ConWinget 'PHP.PHP.8.3' 'PHP 8.3' }
if (-not (Test-Comando 'composer')) { Instalar-ConWinget 'Composer.Composer' 'Composer' }
if (-not (Test-Comando 'git')) { Instalar-ConWinget 'Git.Git' 'Git' }
if (-not (Test-Comando 'npm')) { Instalar-ConWinget 'OpenJS.NodeJS.LTS' 'Node.js LTS (para el punto de venta)' }

$clienteDb = 'C:\Program Files\MariaDB 13.1\bin\mariadb.exe'
if (-not (Test-Path $clienteDb)) {
    Instalar-ConWinget 'MariaDB.Server' 'MariaDB 13.1'
    $clienteDb = 'C:\Program Files\MariaDB 13.1\bin\mariadb.exe'
}

Refresh-Path
if (-not (Test-Comando 'php')) {
    Write-Host 'No se encontró PHP. Instala PHP 8.3 NTS x64 y vuelve a ejecutar este script.' -ForegroundColor Red
    exit 1
}
if (-not (Test-Comando 'composer')) {
    # Respaldo oficial: descargar composer.phar y dejar un acceso directo local.
    Write-Host 'Descargando Composer oficial (composer.phar)...'
    try {
        Invoke-WebRequest 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile 'composer.phar' -UseBasicParsing
        Set-Content 'composer.bat' "@echo off`r`nphp `"%~dp0composer.phar`" %*" -Encoding ASCII
        $env:Path = "$PSScriptRoot;$env:Path"
        Refresh-Path
    } catch {
        Write-Host "No se pudo descargar Composer: $($_.Exception.Message)" -ForegroundColor Red
    }
}
if (-not (Test-Comando 'composer')) {
    Write-Host 'No se encontró Composer. Instálalo desde https://getcomposer.org y vuelve a ejecutar.' -ForegroundColor Red
    exit 1
}

# Resolver el php.exe real (el acceso de WindowsApps no carga nuestro php.ini ni esta en PATH nuevo)
# Primero por la DLL de openssl: winget puede dejar php.exe en una subcarpeta del paquete.
$phpExe = $null
$dllOp = Get-ChildItem (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages') -Recurse -Filter 'php_openssl.dll' -ErrorAction SilentlyContinue |
    Where-Object { $_.FullName -match 'PHP' } | Select-Object -First 1
if ($dllOp) {
    $phpDirReal = Split-Path $dllOp.DirectoryName
    $exeReal = Join-Path $phpDirReal 'php.exe'
    if (Test-Path $exeReal) {
        $phpExe = $exeReal
        $env:Path = "$phpDirReal;$env:Path"
    }
}
if (-not $phpExe) {
    $candidato = Get-ChildItem (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.*8.3_*') -Directory -ErrorAction SilentlyContinue |
        Where-Object { Test-Path (Join-Path $_.FullName 'php.exe') } | Select-Object -First 1
    if ($candidato) {
        $phpExe = Join-Path $candidato.FullName 'php.exe'
        $env:Path = "$($candidato.FullName);$env:Path"
    }
}
if (-not $phpExe -and (Test-Comando 'php')) {
    $phpExe = (Get-Command php).Source
}

# 1b) Configuración PHP local (el zip de PHP no trae php.ini activo: faltan extensiones)
$phpDir = if ($phpExe) { Split-Path $phpExe } else { Split-Path (Get-Command php).Source }
if (-not (Test-Path (Join-Path $phpDir 'ext'))) {
    # El "php" de PATH puede ser un acceso de WindowsApps; la carpeta real la instala winget en LocalAppData.
    $candidato = Get-ChildItem (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.*8.3_*') -Directory -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($candidato -and (Test-Path (Join-Path $candidato.FullName 'ext'))) {
        $phpDir = $candidato.FullName
    }
}
$extDir = Join-Path $phpDir 'ext'
if (-not (Test-Path $extDir)) {
    $dll = Get-ChildItem (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages') -Recurse -Filter 'php_openssl.dll' -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($dll) {
        $extDir = $dll.DirectoryName
        $phpDir = Split-Path $extDir
    }
}
$lineasIni = @(
    "extension_dir = `"$extDir`""
    'memory_limit = 512M'
    'date.timezone = America/Lima'
)
foreach ($ext in @('openssl', 'curl', 'mbstring', 'gd', 'intl', 'pdo_mysql', 'zip', 'bcmath', 'fileinfo', 'exif', 'sodium', 'tokenizer', 'xml', 'ctype')) {
    if (Test-Path (Join-Path $extDir "php_$ext.dll")) {
        $lineasIni += "extension=$ext"
    }
}
if (Test-Path (Join-Path $extDir 'php_opcache.dll')) {
    $lineasIni += 'zend_extension=opcache', 'opcache.enable=1', 'opcache.memory_consumption=128', 'opcache.validate_timestamps=1'
}
# Bundle CA oficial del repo: evita el error 60 de cURL (SUNAT/Gemini) en instalaciones limpias
$cacert = Join-Path $PSScriptRoot 'cacert.pem'
if (-not (Test-Path $cacert)) {
    $cacert = Join-Path $phpDir 'extras\ssl\cacert.pem'
}
if (Test-Path $cacert) {
    $cacertRuta = $cacert.Replace('\', '/')
    $lineasIni += "curl.cainfo = `"$cacertRuta`""
    $lineasIni += "openssl.cafile = `"$cacertRuta`""
}
Set-Content (Join-Path $PSScriptRoot 'php.ini') $lineasIni -Encoding ASCII
$env:PHPRC = $PSScriptRoot
if (-not ((& $phpExe -m) -match 'openssl')) {
    Write-Host 'PHP sigue sin cargar openssl tras generar php.ini local. Diagnostico:' -ForegroundColor Red
    Write-Host "  phpExe: $phpExe"
    Write-Host "  extDir: $extDir"
    & $phpExe --ini | Select-Object -First 4
    exit 1
}
Write-Host 'PHP configurado localmente (openssl, curl, mbstring, gd, intl, pdo_mysql…).'

# 2) Dependencias PHP (requirements)
if (-not (Test-Path 'vendor\autoload.php')) {
    Write-Host 'Instalando dependencias PHP (composer install)... puede tardar varios minutos.'
    composer install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) {
        Write-Host 'composer install falló. Revisa tu conexión a internet e inténtalo de nuevo.' -ForegroundColor Red
        exit 1
    }
} else {
    Write-Host 'Dependencias ya instaladas.'
}

# 4) MariaDB: servicio si existe; si no, datadir propio + mariadbd directo (como iniciar_bd.bat)
$svcDb = Get-Service -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match 'maria|mysql' -or $_.DisplayName -match 'maria|mysql' } | Select-Object -First 1
if ($svcDb) {
    try { Start-Service -Name $svcDb.Name -ErrorAction Stop } catch { }
}
function Test-PuertoDb {
    $tcp = New-Object System.Net.Sockets.TcpClient
    try { return $tcp.ConnectAsync('127.0.0.1', 3306).Wait(500) } catch { return $false } finally { $tcp.Close() }
}
$arriba = $false
for ($intentos = 0; $intentos -lt 10 -and -not $arriba; $intentos++) {
    $arriba = Test-PuertoDb
    if (-not $arriba) { Start-Sleep -Milliseconds 500 }
}
if (-not $arriba) {
    $binDb = Split-Path $clienteDb
    $dataDir = Join-Path (Split-Path $PSScriptRoot) 'mariadb-data'
    New-Item -ItemType Directory -Force -Path $dataDir | Out-Null
    if (-not (Test-Path (Join-Path $dataDir 'mysql'))) {
        Write-Host "Inicializando datos de MariaDB en $dataDir ..."
        $installDb = Join-Path $binDb 'mariadb-install-db.exe'
        if (-not (Test-Path $installDb)) { $installDb = Join-Path $binDb 'mysql_install_db.exe' }
        if (Test-Path $installDb) { & $installDb "--datadir=$dataDir" }
    }
    $iniDb = Join-Path $dataDir 'my.ini'
    if (-not (Test-Path $iniDb)) {
        $dataDirIni = $dataDir.Replace('\', '/')
        $pluginDir = (Join-Path (Split-Path $binDb) 'lib\plugin').Replace('\', '/')
        Set-Content $iniDb @('[mysqld]', "datadir=$dataDirIni", 'port=3306', 'bind-address=127.0.0.1', 'innodb_buffer_pool_size=512M', '[client]', 'port=3306', "plugin-dir=$pluginDir") -Encoding ASCII
    }
    $mariadbd = Join-Path $binDb 'mariadbd.exe'
    if (Test-Path $mariadbd) {
        Start-Process -FilePath $mariadbd -ArgumentList "--defaults-file=`"$iniDb`" --datadir=`"$dataDir`" --bind-address=127.0.0.1 --port=3306" -WindowStyle Hidden
    }
    for ($intentos = 0; $intentos -lt 40 -and -not $arriba; $intentos++) {
        $arriba = Test-PuertoDb
        if (-not $arriba) { Start-Sleep -Milliseconds 500 }
    }
}
if (-not $arriba) {
    Write-Host 'MariaDB no arranco en el puerto 3306. Revisa que no quede otra instancia ocupando el puerto y vuelve a ejecutar instalar.ps1.' -ForegroundColor Red
    exit 1
}
if (-not (Test-Path $clienteDb)) {
    Write-Host "No se encontró el cliente de MariaDB en $clienteDb. Instala MariaDB 13.1 y reintenta." -ForegroundColor Red
    exit 1
}

$seguro = Read-Host 'Clave root de MariaDB (Enter si no tiene clave)' -AsSecureString
$rootPass = [System.Net.NetworkCredential]::new('', $seguro).Password
$argsRoot = @('--host=127.0.0.1', '--port=3306', '--user=root')
if ($rootPass) { $argsRoot += "--password=$rootPass" }

$sql = @"
CREATE DATABASE IF NOT EXISTS erp_tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'erp'@'127.0.0.1' IDENTIFIED BY 'erp123';
CREATE USER IF NOT EXISTS 'erp'@'localhost' IDENTIFIED BY 'erp123';
GRANT ALL PRIVILEGES ON erp_tienda.* TO 'erp'@'127.0.0.1';
GRANT ALL PRIVILEGES ON erp_tienda.* TO 'erp'@'localhost';
FLUSH PRIVILEGES;
"@
$sqlTemp = Join-Path $env:TEMP 'celilenm-db.sql'
Set-Content $sqlTemp $sql -Encoding UTF8
$cmdRoot = "`"$clienteDb`" $($argsRoot -join ' ') mysql < `"$sqlTemp`""
cmd /c $cmdRoot
if ($LASTEXITCODE -ne 0) {
    Write-Host 'No se pudo entrar como root a MariaDB. Crea la base/usuario a mano o revisa la clave e inténtalo de nuevo.' -ForegroundColor Yellow
}


# 3) .env (lo ideal: copiar el .env original por USB y saltar esto)
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    $contenido = Get-Content '.env' -Raw
    $reemplazos = @{
        'APP_NAME=YourERP'            = 'APP_NAME="CELILEN''M Comercial"'
        'APP_URL=http://localhost'    = 'APP_URL=http://127.0.0.1:8000'
        'APP_LOCALE=en'               = 'APP_LOCALE=es'
        'APP_TIMEZONE=UTC'            = 'APP_TIMEZONE=America/Lima'
        'APP_CURRENCY=USD'            = 'APP_CURRENCY=PEN'
        'APP_DEBUG=true'              = 'APP_DEBUG=false'
    }
    foreach ($clave in $reemplazos.Keys) {
        $contenido = $contenido.Replace($clave, $reemplazos[$clave])
    }
    $contenido = $contenido.Replace('# DB_HOST=127.0.0.1', 'DB_HOST=127.0.0.1')
    $contenido = $contenido.Replace('# DB_PORT=3306', 'DB_PORT=3306')
    $contenido = $contenido.Replace('# DB_DATABASE=laravel', 'DB_DATABASE=erp_tienda')
    $contenido = $contenido.Replace('# DB_USERNAME=root', 'DB_USERNAME=erp')
    $contenido = $contenido.Replace('# DB_PASSWORD=', 'DB_PASSWORD=erp123')
    Set-Content '.env' $contenido -Encoding UTF8
    Write-Host '.env creado desde .env.example con datos de la tienda.'
}

if ((Get-Content '.env' -Raw) -match 'APP_KEY=\s*\r?\n') {
    $bytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $appKey = 'base64:' + [Convert]::ToBase64String($bytes)
    (Get-Content '.env') -replace 'APP_KEY=\s*$', "APP_KEY=$appKey" | Set-Content '.env' -Encoding UTF8
    Write-Host 'APP_KEY generada. OJO: usa la .env original por USB si quieres conservar las claves cifradas ya guardadas.'
}

# 5) Datos: respaldo si existe, si no instalación vacía
$respaldo = $null
foreach ($ruta in @('respaldo\erp_tienda.sql', 'storage\app\backups\erp_tienda-20261212.sql')) {
    if (Test-Path $ruta) { $respaldo = $ruta; break }
}

if ($respaldo) {
    Write-Host "Importando respaldo: $respaldo"
    $cmd = "`"$clienteDb`" --host=127.0.0.1 --port=3306 --user=erp --password=erp123 --force erp_tienda < `"$respaldo`""
    cmd /c $cmd
    if ($LASTEXITCODE -ne 0) {
        Write-Host 'La importación del respaldo falló. Revisa el archivo e inténtalo de nuevo.' -ForegroundColor Red
        exit 1
    }
} else {
    Write-Host 'Sin respaldo: instalando ERP vacío (erp:install)...'
    $claveAdmin = Read-Host 'Clave para el admin de la tienda (minimo 8 caracteres)' -AsSecureString
    $claveTexto = [System.Net.NetworkCredential]::new('', $claveAdmin).Password
    if ($claveTexto.Length -lt 8) { Write-Host 'La clave debe tener al menos 8 caracteres.' -ForegroundColor Red; exit 1 }
    & $phpExe artisan erp:install --force --no-interaction --admin-name="Admin" --admin-email="admin@tienda.local" --admin-password="$claveTexto" --country=PE --currency=PEN
    Write-Host 'Luego activa los plugins Perú y Protectores desde Complementos en el panel.' -ForegroundColor Yellow
}

# 6) Enlaces y cachés de desarrollo (no usar optimize: falla por Barcode)
& $phpExe artisan storage:link
& $phpExe artisan view:clear
& $phpExe artisan config:clear

# 7) Assets del punto de venta (Vite): sin esto, "Seguir vendiendo" da error 500
if (-not (Test-Path 'public\build\manifest.json')) {
    if (Test-Comando 'npm') {
        Write-Host 'Compilando assets del punto de venta (npm)... puede tardar unos minutos.'
        if (-not (Test-Path 'node_modules\.bin\vite.cmd')) {
            npm ci --no-audit --no-fund
        }
        & .\node_modules\.bin\vite.cmd build
    }
    if (-not (Test-Path 'public\build\manifest.json')) {
        Write-Host 'No se genero public\build\manifest.json (assets del POS). Instala Node.js LTS, ejecuta .\preparar_terminal.bat y luego instalar.ps1 de nuevo.' -ForegroundColor Red
        exit 1
    }
}

# 8) Autocomprobacion final
$modulos = & $phpExe -m
foreach ($modulo in @('openssl', 'pdo_mysql', 'mbstring', 'gd', 'intl')) {
    if (-not ($modulos -match $modulo)) {
        Write-Host "Autocomprobacion: falta la extension PHP '$modulo' en el php.ini local." -ForegroundColor Red
        exit 1
    }
}
if ((Get-Content '.env' -Raw) -match 'APP_KEY=\s*\r?\n') {
    Write-Host 'Autocomprobacion: APP_KEY vacia en .env.' -ForegroundColor Red
    exit 1
}

Write-Host ''
Write-Host '=== Instalación lista ===' -ForegroundColor Green
Write-Host 'Inicia la tienda con: .\iniciar_app.bat'
Write-Host 'Luego abre: http://127.0.0.1:8000/admin/mostrador'
Write-Host 'Ingreso: admin@tienda.local con la clave que definiste (si restauraste el respaldo, usa la clave que ya tenías)'
