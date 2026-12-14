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
| `instalar.ps1`, `actualizar.bat`, `respaldar.ps1`, `registrar_tareas.ps1`, `iniciar_app.bat`, `iniciar_bd.bat`, `preparar_terminal.bat` | **Propio.** Instalación, actualización, respaldo y operación en Windows sin Docker. |
| `routes/web.php`, `config/session.php`, `phpunit.xml` | Personalizaciones puntuales (rutas privadas de descarga, sesión de 12 h, base de pruebas aislada). |

## Scripts principales

| Script | Para qué |
|---|---|
| `instalar.ps1` | Instalación o restauración completa en una PC nueva. Autodetecta respaldo zip (base + `.env` + archivos) o instala en limpio. Validado en clon limpio. |
| `iniciar_app.bat` | Uso diario: levanta MariaDB si hace falta y sirve la tienda en `127.0.0.1:8000`. |
| `actualizar.bat` | Después de `git pull`: respalda y luego migra. Cancela si el respaldo falla. |
| `respaldar.ps1` | Zip fechado con base de datos, `.env` y `storage\app\private` en `..\respaldos` (conserva 30 días). |
| `registrar_tareas.ps1` | Programa arranque de MariaDB, scheduler, colas y respaldo diario. Requiere PowerShell como administrador. |

## Documentación

- [docs/arquitectura.md](docs/arquitectura.md) — evaluación de arquitectura, límites, inventario de parches y backlog.
- [docs/desarrollo.md](docs/desarrollo.md) — entorno de desarrollo, pruebas, convenciones y flujo de trabajo.
- [docs/operacion.md](docs/operacion.md) — operación diaria en la laptop, respaldos, tareas y solución de problemas.
- [GUÍA_DE_INICIO.md](GUÍA_DE_INICIO.md) — guía rápida de uso para el operador de tienda.

## Desarrollo (resumen)

```powershell
# Pruebas de nuestros módulos (siempre por ruta; usan la base erp_tienda_test)
php artisan test plugins/webkul/peru/tests plugins/webkul/protectores/tests plugins/webkul/chatter/tests

# Formato
vendor\bin\pint --dirty --format agent
```

Nunca corras la suite completa en una PC con datos reales, ni `php artisan optimize` (falla por el módulo Barcode). Detalle completo en [docs/desarrollo.md](docs/desarrollo.md).
