# Instalador de CELILEN'M Comercial (ERP de la tienda).
# Uso, dentro de la carpeta del proyecto, en PowerShell:
#   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
#
# Modos:
#  - Restaurar: si existe un respaldo celilenm_*.zip (en .\respaldo o ..\respaldos, lo genera respaldar.ps1),
#    restaura .env, storage\app\private y la base. Con esto las claves cifradas siguen funcionando.
#  - Instalacion nueva: si no hay respaldo, instala el ERP con erp:install y luego los plugins
#    Productos, Cuentas, Inventario, Punto de venta, Peru y Protectores. No hay pasos manuales.
#
# Parametros utiles:
#  -NombreBaseDatos   Base a crear o usar (por defecto erp_tienda).
#  -UsuarioBaseDatos  Usuario de MariaDB de la aplicacion (por defecto erp).
#  -Sobrescribir      Permite restaurar sobre una base que ya tiene datos.
#  -SinPreguntas      No pregunta nada; las claves deben venir por parametro (solo para pruebas).

param(
    [string]$NombreBaseDatos = 'erp_tienda',
    [string]$UsuarioBaseDatos = 'erp',
    [string]$ClaveRootMariaDB = '',
    [string]$ClaveAdmin = '',
    [switch]$SinPreguntas,
    [switch]$Sobrescribir
)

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

function Ejecutar {
    param([string]$Descripcion, [scriptblock]$Bloque)
    & $Bloque
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Fallo al $Descripcion (codigo $LASTEXITCODE). Revisa el mensaje anterior." -ForegroundColor Red
        exit 1
    }
}

function New-ClaveAleatoria {
    param([int]$Largo = 24)
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'
    $bytes = New-Object byte[] $Largo
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $alfabeto[$_ % $alfabeto.Length] })
}

function Get-EnvValue {
    param([string]$Clave)
    $linea = Get-Content '.env' | Where-Object { $_ -match "^\s*$([regex]::Escape($Clave))=" } | Select-Object -First 1
    if ($linea -match '=(.*)$') {
        return $matches[1].Trim().Trim('"')
    }
    return ''
}

function Set-EnvValue {
    param([string]$Clave, [string]$Valor)
    $lineas = [System.Collections.Generic.List[string]]::new()
    $lineas.AddRange([string[]](Get-Content '.env'))
    $encontrada = $false
    for ($i = 0; $i -lt $lineas.Count; $i++) {
        if ($lineas[$i] -match "^\s*#?\s*$([regex]::Escape($Clave))=") {
            $lineas[$i] = "$Clave=$Valor"
            $encontrada = $true
        }
    }
    if (-not $encontrada) {
        $lineas.Add("$Clave=$Valor")
    }
    [IO.File]::WriteAllLines((Join-Path $PSScriptRoot '.env'), $lineas, (New-Object Text.UTF8Encoding($false)))
}

function Test-PuertoDb {
    $tcp = New-Object System.Net.Sockets.TcpClient
    try { return $tcp.ConnectAsync('127.0.0.1', 3306).Wait(500) } catch { return $false } finally { $tcp.Close() }
}

Write-Host '=== CELILEN''M Comercial: instalacion en esta laptop ===' -ForegroundColor Cyan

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
    Write-Host 'No se encontro PHP. Instala PHP 8.3 NTS x64 y vuelve a ejecutar este script.' -ForegroundColor Red
    exit 1
}
if (-not (Test-Comando 'composer')) {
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
    Write-Host 'No se encontro Composer. Instalalo desde https://getcomposer.org y vuelve a ejecutar.' -ForegroundColor Red
    exit 1
}

# Resolver el php.exe real (el acceso de WindowsApps no carga nuestro php.ini)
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

# 1b) Configuracion PHP local (el zip de PHP no trae php.ini activo: faltan extensiones)
$phpDir = if ($phpExe) { Split-Path $phpExe } else { Split-Path (Get-Command php).Source }
if (-not (Test-Path (Join-Path $phpDir 'ext'))) {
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
    $lineasIni += 'zend_extension=opcache', 'opcache.enable=1', 'opcache.memory_consumption=256', 'opcache.max_accelerated_files=20000', 'opcache.validate_timestamps=1', 'realpath_cache_size=8192K'
}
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
    Write-Host 'PHP sigue sin cargar openssl tras generar php.ini local.' -ForegroundColor Red
    & $phpExe --ini | Select-Object -First 4
    exit 1
}
Write-Host 'PHP configurado localmente (openssl, curl, mbstring, gd, intl, pdo_mysql...).'

# 2) Dependencias PHP
if (-not (Test-Path 'vendor\autoload.php')) {
    Write-Host 'Instalando dependencias PHP (composer install)... puede tardar varios minutos.'
    Ejecutar 'instalar dependencias PHP (composer)' { composer install --no-interaction --prefer-dist }
} else {
    Write-Host 'Dependencias PHP ya instaladas.'
}

# 3) MariaDB: servicio si existe; si no, datadir propio + mariadbd directo (como iniciar_bd.bat)
$svcDb = Get-Service -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match 'maria|mysql' -or $_.DisplayName -match 'maria|mysql' } | Select-Object -First 1
if ($svcDb) {
    try { Start-Service -Name $svcDb.Name -ErrorAction Stop } catch { }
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
    Write-Host "No se encontro el cliente de MariaDB en $clienteDb. Instala MariaDB 13.1 y reintenta." -ForegroundColor Red
    exit 1
}

# 4) Respaldo: zip completo (base + .env + archivos privados) o SQL suelto
$sqlRestaurar = $null
$respaldoZip = Get-ChildItem -Path @('respaldo', '..\respaldos') -Filter 'celilenm_*.zip' -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending | Select-Object -First 1
if ($respaldoZip) {
    Write-Host "Respaldo completo encontrado: $($respaldoZip.FullName)"
    $temp = Join-Path $env:TEMP ('celilenm_restaurar_' + [guid]::NewGuid().ToString('N'))
    Expand-Archive -Path $respaldoZip.FullName -DestinationPath $temp -ErrorAction Stop
    if (-not (Test-Path (Join-Path $temp 'base\erp_tienda.sql'))) {
        Write-Host 'El respaldo zip no contiene la base (base\erp_tienda.sql). Revisa el archivo.' -ForegroundColor Red
        exit 1
    }
    if (-not (Test-Path '.env') -and (Test-Path (Join-Path $temp '.env'))) {
        Copy-Item (Join-Path $temp '.env') '.env'
        Write-Host '.env restaurado desde el respaldo (conserva las claves cifradas).'
    } elseif (Test-Path (Join-Path $temp '.env')) {
        Write-Host 'Ya existe un .env: se conserva el actual. El del respaldo no se copio.' -ForegroundColor Yellow
    }
    $privadoOrigen = Join-Path $temp 'storage\app\private'
    if (Test-Path $privadoOrigen) {
        New-Item -ItemType Directory -Force -Path 'storage\app\private' | Out-Null
        Copy-Item (Join-Path $privadoOrigen '*') 'storage\app\private' -Recurse -Force
        Write-Host 'Archivos privados restaurados (certificados SIRE, comprobantes).'
    }
    $sqlRestaurar = Join-Path $temp 'base\erp_tienda.sql'
} else {
    foreach ($ruta in @('respaldo\erp_tienda.sql', 'storage\app\backups\erp_tienda-20261212.sql')) {
        if (Test-Path $ruta) { $sqlRestaurar = $ruta; break }
    }
}

# 5) .env
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    Set-EnvValue 'APP_NAME' '"CELILEN''M Comercial"'
    Set-EnvValue 'APP_URL' 'http://127.0.0.1:8000'
    Set-EnvValue 'APP_LOCALE' 'es'
    Set-EnvValue 'APP_TIMEZONE' 'America/Lima'
    Set-EnvValue 'APP_CURRENCY' 'PEN'
    Set-EnvValue 'APP_DEBUG' 'false'
    Set-EnvValue 'DB_HOST' '127.0.0.1'
    Set-EnvValue 'DB_PORT' '3306'
    Set-EnvValue 'DB_DATABASE' $NombreBaseDatos
    Set-EnvValue 'DB_USERNAME' $UsuarioBaseDatos
    Set-EnvValue 'DB_PASSWORD' (New-ClaveAleatoria)
    Write-Host '.env creado desde .env.example con datos de la tienda.'
}
if (-not (Get-EnvValue 'APP_KEY')) {
    $bytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    Set-EnvValue 'APP_KEY' ('base64:' + [Convert]::ToBase64String($bytes))
    Write-Host 'APP_KEY generada.' -ForegroundColor Yellow
}

$baseDeDatos = Get-EnvValue 'DB_DATABASE'
$claveDb = Get-EnvValue 'DB_PASSWORD'
$usuarioDb = Get-EnvValue 'DB_USERNAME'
if (-not $baseDeDatos -or -not $claveDb -or -not $usuarioDb) {
    Write-Host 'El .env no tiene DB_DATABASE, DB_USERNAME o DB_PASSWORD.' -ForegroundColor Red
    exit 1
}

# 6) Base de datos y usuario de la aplicacion
if (-not $ClaveRootMariaDB -and -not $SinPreguntas) {
    $seguro = Read-Host 'Clave root de MariaDB (Enter si no tiene clave)' -AsSecureString
    $ClaveRootMariaDB = [System.Net.NetworkCredential]::new('', $seguro).Password
}
$argsRoot = @('--host=127.0.0.1', '--port=3306', '--user=root', '--skip-ssl')
if ($ClaveRootMariaDB) { $argsRoot += "--password=$ClaveRootMariaDB" }
$sqlUsuario = @"
CREATE DATABASE IF NOT EXISTS ``$baseDeDatos`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$usuarioDb'@'127.0.0.1' IDENTIFIED BY '$claveDb';
CREATE USER IF NOT EXISTS '$usuarioDb'@'localhost' IDENTIFIED BY '$claveDb';
ALTER USER '$usuarioDb'@'127.0.0.1' IDENTIFIED BY '$claveDb';
ALTER USER '$usuarioDb'@'localhost' IDENTIFIED BY '$claveDb';
GRANT ALL PRIVILEGES ON ``$baseDeDatos``.* TO '$usuarioDb'@'127.0.0.1';
GRANT ALL PRIVILEGES ON ``$baseDeDatos``.* TO '$usuarioDb'@'localhost';
FLUSH PRIVILEGES;
"@
$sqlTemp = Join-Path $env:TEMP ('celilenm-db-' + [guid]::NewGuid().ToString('N') + '.sql')
try {
    [IO.File]::WriteAllText($sqlTemp, $sqlUsuario, (New-Object Text.UTF8Encoding($false)))
    Ejecutar 'crear la base y el usuario de MariaDB (revisa la clave root)' {
        cmd /c "`"$clienteDb`" $($argsRoot -join ' ') < `"$sqlTemp`""
    }
} finally {
    Remove-Item $sqlTemp -ErrorAction SilentlyContinue
}

$argsApp = @('--host=127.0.0.1', '--port=3306', "--user=$usuarioDb", "--password=$claveDb", '--skip-ssl')
$conteoTablas = & $clienteDb @argsApp -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$baseDeDatos'" 2>$null
$tablas = [int](@($conteoTablas) | Select-Object -Last 1)

# 7) Datos
if ($sqlRestaurar) {
    if ($tablas -gt 0 -and -not $Sobrescribir) {
        Write-Host "La base $baseDeDatos ya tiene datos. Para restaurar sobre ella usa -Sobrescribir." -ForegroundColor Yellow
        exit 1
    }
    Write-Host "Importando respaldo: $sqlRestaurar"
    Ejecutar 'importar el respaldo' {
        cmd /c "`"$clienteDb`" $($argsApp -join ' ') --force $baseDeDatos < `"$sqlRestaurar`""
    }
    Ejecutar 'aplicar migraciones pendientes' { & $phpExe artisan migrate --force --no-interaction }
} else {
    if ($tablas -gt 0) {
        Write-Host "La base $baseDeDatos ya tiene datos y no hay respaldo. No se instala encima." -ForegroundColor Yellow
        exit 1
    }
    if (-not $ClaveAdmin -and -not $SinPreguntas) {
        $claveAdminSegura = Read-Host 'Clave para el admin de la tienda (minimo 8 caracteres)' -AsSecureString
        $ClaveAdmin = [System.Net.NetworkCredential]::new('', $claveAdminSegura).Password
    }
    if ($ClaveAdmin.Length -lt 8) {
        Write-Host 'La clave del admin debe tener al menos 8 caracteres.' -ForegroundColor Red
        exit 1
    }
    Write-Host 'Instalacion nueva: erp:install y plugins de la tienda...'
    Ejecutar 'instalar el ERP base (erp:install)' {
        & $phpExe artisan erp:install --force --no-interaction --admin-name='Admin' --admin-email='admin@tienda.local' --admin-password=$ClaveAdmin --country=PE --currency=PEN
    }
    Ejecutar 'aplicar migraciones' { & $phpExe artisan migrate --force --no-interaction }

    function Test-PluginInstalado {
        param([string]$Nombre)
        $conteo = & $clienteDb @argsApp -N -e "SELECT COUNT(*) FROM plugins WHERE name='$Nombre' AND is_installed=1" 2>$null
        return ([int](@($conteo) | Select-Object -Last 1)) -gt 0
    }
    foreach ($plugin in @('products', 'accounts', 'inventories', 'point-of-sale', 'peru', 'protectores')) {
        if (Test-PluginInstalado $plugin) {
            Write-Host "Plugin $plugin ya instalado."
        } else {
            Ejecutar "instalar el plugin $plugin" { & $phpExe artisan "$plugin`:install" --no-interaction }
        }
    }
    Ejecutar 'aplicar migraciones de los plugins' { & $phpExe artisan migrate --force --no-interaction }
}

# 8) Enlaces y cachés de desarrollo (no usar optimize: falla por Barcode)
& $phpExe artisan storage:link 2>$null | Out-Null
Ejecutar 'limpiar caches de vistas' { & $phpExe artisan view:clear }
Ejecutar 'limpiar config' { & $phpExe artisan config:clear }

# 9) Assets del punto de venta (Vite)
if (-not (Test-Path 'public\build\manifest.json')) {
    if (-not (Test-Comando 'npm')) {
        Write-Host 'Falta Node.js (npm) para compilar el punto de venta. Instala Node.js LTS y vuelve a ejecutar.' -ForegroundColor Red
        exit 1
    }
    Write-Host 'Compilando assets del punto de venta (npm)... puede tardar unos minutos.'
    if (-not (Test-Path 'node_modules\.bin\vite.cmd')) {
        Ejecutar 'instalar dependencias JavaScript (npm ci)' { npm.cmd ci --no-audit --no-fund }
    }
    Ejecutar 'compilar assets (vite build)' { & .\node_modules\.bin\vite.cmd build }
}

# 10) Verificacion final
$errores = @()
if (-not (Test-Path 'public\build\manifest.json')) { $errores += 'faltan assets de Vite' }
foreach ($modulo in @('openssl', 'pdo_mysql', 'mbstring', 'gd', 'intl', 'fileinfo')) {
    if (-not ((& $phpExe -m) -match "^$modulo$")) { $errores += "falta la extension PHP $modulo" }
}
$plugins = & $clienteDb @argsApp -N -e "SELECT name FROM ``$baseDeDatos``.plugins WHERE is_installed=1" 2>$null
foreach ($requerido in @('products', 'accounts', 'inventories', 'point-of-sale', 'peru', 'protectores')) {
    if (-not ($plugins -match "^$requerido$")) { $errores += "el plugin $requerido no quedo instalado" }
}
if ($errores.Count -gt 0) {
    Write-Host 'La verificacion encontro problemas:' -ForegroundColor Red
    $errores | ForEach-Object { Write-Host "  - $_" -ForegroundColor Red }
    exit 1
}

Write-Host ''
Write-Host '=== Instalacion lista y verificada ===' -ForegroundColor Green
Write-Host "Base: $baseDeDatos | Plugins instalados: $((@($plugins) | Where-Object { $_ }) -join ', ')"
Write-Host 'Inicia la tienda con: .\iniciar_app.bat'
Write-Host 'Luego abre: http://127.0.0.1:8000/admin/mostrador'
if (-not $sqlRestaurar) {
    Write-Host "Ingreso: admin@tienda.local con la clave que definiste al instalar."
}
