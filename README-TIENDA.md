# CELILEN'M Comercial — ERP de la tienda

Fork de [AureusERP](https://github.com/aureuserp/aureuserp) (Laravel 11 + Filament v4) adaptado para una tienda peruana de protectores y accesorios: régimen RER, PEN, IGV 18 %, control SIRE (RVIE/RCE), compras desde foto/PDF de factura y venta en punto de venta.

> El `README.md` de la raíz es la documentación del proyecto AureusERP original. Este archivo es la puerta de entrada a **nuestro** trabajo.

## Inicio rápido

```powershell
cd D:\Proyectos\ERP\aureuserp   # o la carpeta del proyecto en la laptop
.\iniciar_app.bat               # deja la ventana abierta mientras se usa
```

Luego abre <http://127.0.0.1:8000/admin/mostrador> (siempre `127.0.0.1`, nunca `localhost`). En la PC de desarrollo el ingreso es `admin@tienda.local`; en la laptop se usa la clave del respaldo o la definida al instalar.

## Instalación en una PC nueva (paso a paso)

Requisitos: Windows 10/11 de 64 bits e internet la primera vez (el instalador descarga PHP 8.3, MariaDB 13.1, Composer y Node.js LTS con winget si faltan).

1. Clona el repo (Git se instala en el paso 3 si falta; si no tienes Git, descarga el ZIP desde GitHub y descomprímelo):

   ```powershell
   git clone https://github.com/ArnoldPaturri/celilenm-erp.git aureuserp
   cd aureuserp
   ```

2. **Opcional — restaurar un respaldo existente:** copia el zip `celilenm_*.zip` (generado por `respaldar.ps1`) a `.\respaldo\` o a `..\respaldos\`. Sin respaldo, el paso siguiente hace una instalación limpia.
3. Instala todo con un solo comando:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
   ```

   Instala dependencias, crea el `.env`, prepara MariaDB y la base, activa los plugins (Productos, Cuentas, Inventario, Punto de venta, Perú, Protectores) y compila los assets del POS. Solo en instalación limpia pide la clave del administrador (mínimo 8 caracteres). Al terminar debe decir **«Instalación lista y verificada»**.
4. **Opcional, una sola vez** (PowerShell como administrador): `.\registrar_tareas.ps1` (arranque automático, scheduler, colas y respaldo diario) y `.\excluir_defender.ps1` (acelera mucho en Windows).
5. Inicia la tienda y no cierres su ventana:

   ```powershell
   .\iniciar_app.bat
   ```

   Abre <http://127.0.0.1:8000/admin/mostrador>. Ingreso: `admin@tienda.local` con la clave definida en el paso 3 (instalación limpia) o la clave del respaldo (restauración).

Notas: el `.env` nunca viaja por git (el zip de respaldo sí lo incluye; sin él, las claves SUNAT cifradas se deberán volver a pegar en **Empresa (SUNAT)**). Detalle y solución de problemas: [GUÍA_DE_INICIO.md](GUÍA_DE_INICIO.md) §0 y [docs/operacion.md](docs/operacion.md).

## Qué es nuestro y qué es del proveedor

| Zona | Contenido |
|---|---|
| `plugins/webkul/peru/` | **Propio.** SUNAT: empresa y claves cifradas, subida y lectura de comprobantes de compra, registro de compras con IGV separado, control SIRE RVIE/RCE, constancias de venta. |
| `plugins/webkul/protectores/` | **Propio.** Catálogo (categoría → producto → marca/modelo → SKU), fichas y aprobación, altas desde compras, Mostrador, Stock y conteo, Caja del día, menú diario reducido. |
| `plugins/webkul/*` (resto) | **Proveedor (AureusERP).** No se desarrolla ahí; solo existen parches puntuales inventariados en [docs/arquitectura.md](docs/arquitectura.md#inventario-de-parches-al-código-del-proveedor). |
| `instalar.ps1`, `actualizar.bat`, `respaldar.ps1`, `registrar_tareas.ps1`, `excluir_defender.ps1`, `iniciar_app.bat`, `iniciar_bd.bat`, `preparar_terminal.bat`, `router.php` | **Propio.** Instalación, actualización, respaldo, operación en Windows sin Docker y servidor local con caché de assets. |
| `routes/web.php`, `config/session.php`, `phpunit.xml` | Personalizaciones puntuales (rutas privadas de descarga, sesión de 12 h, base de pruebas aislada). |

## Mapa del repositorio

Para ubicar un archivo sin recorrer carpetas: la raíz mezcla documentos, scripts propios y configuración heredada.

| Zona | Qué contiene |
|---|---|
| Raíz — documentos | `README-TIENDA.md` (entrada), `GUÍA_DE_INICIO.md`, `docs/`, `README.md`, `CHANGELOG.md`, `AGENTS.md` (instrucciones para agentes de código) |
| Raíz — scripts propios | `instalar.ps1`, `iniciar_app.bat`, `iniciar_bd.bat`, `actualizar.bat`, `respaldar.ps1`, `registrar_tareas.ps1`, `excluir_defender.ps1`, `preparar_terminal.bat`, `router.php` |
| Raíz — configuración | `composer.json` + `package.json` (y sus `.lock`), `vite.config.js`, `tailwind.config.js`, `postcss.config.js`, `phpunit.xml`, `pint.json`, `.env.example`, `.env.pgtest`, `docker-compose.yml` (no se usa hoy), `cacert.pem`, `LICENSE`, `CODE_OF_CONDUCT.md` |
| Código | `app/` (base + PanelProvider propio), `routes/`, `database/`, `resources/`, `plugins/webkul/` (proveedor + nuestros `peru/` y `protectores/`) |
| No versionado (generado) | `.env`, `php.ini`, `vendor/`, `node_modules/`, `public/build/`, `storage/` (logs, privados, respaldos locales) y `..\mariadb-data\` (datos de MariaDB, carpeta hermana del proyecto) |

## Scripts principales

| Script | Para qué |
|---|---|
| `instalar.ps1` | Instalación o restauración completa en una PC nueva. Autodetecta respaldo zip (base + `.env` + archivos) o instala en limpio. Validado en clon limpio. |
| `iniciar_app.bat` | Uso diario: levanta MariaDB si hace falta y sirve la tienda en `127.0.0.1:8000`. |
| `actualizar.bat` | Después de `git pull`: respalda y luego migra. Cancela si el respaldo falla. |
| `respaldar.ps1` | Zip fechado con base de datos, `.env` y `storage\app\private` en `..\respaldos` (conserva 30 días). |
| `registrar_tareas.ps1` | Programa arranque de MariaDB, scheduler, colas y respaldo diario. Requiere PowerShell como administrador. |

## Ruta de lectura

Léelos en este orden; cada uno dice para quién es y cuándo abrirlo.

| # | Documento | Para quién | Cuándo |
|---|---|---|---|
| 1 | [README-TIENDA.md](README-TIENDA.md) (este archivo) | Toda persona nueva | Primera lectura: qué es el proyecto, cómo instalarlo y dónde está cada cosa. |
| 2 | [GUÍA_DE_INICIO.md](GUÍA_DE_INICIO.md) | Operador de tienda | Uso diario en el mostrador: vender, compras, stock, caja y problemas comunes. |
| 3 | [docs/operacion.md](docs/operacion.md) | Quien administra la laptop | Respaldos, actualización, tareas programadas y solución de problemas. |
| 4 | [docs/desarrollo.md](docs/desarrollo.md) | Desarrolladores | Entorno, pruebas, convenciones de código y flujo de trabajo con git. |
| 5 | [docs/arquitectura.md](docs/arquitectura.md) | Desarrolladores / evaluadores | Diseño, límites, parches al proveedor y backlog de mejoras. |
| 6 | [README.md](README.md) | Consulta | Documentación original de AureusERP (proveedor); no describe nuestras adaptaciones. |

## Desarrollo (resumen)

```powershell
# Pruebas de nuestros módulos (siempre por ruta; usan la base erp_tienda_test)
php artisan test plugins/webkul/peru/tests plugins/webkul/protectores/tests plugins/webkul/chatter/tests

# Formato
vendor\bin\pint --dirty --format agent
```

Nunca corras la suite completa en una PC con datos reales, ni `php artisan optimize` (falla por el módulo Barcode). Detalle completo en [docs/desarrollo.md](docs/desarrollo.md).
