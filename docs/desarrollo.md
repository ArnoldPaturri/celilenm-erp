# Desarrollo

> **Para quién:** quien va a programar en el proyecto. **Cuándo:** al preparar tu entorno o antes de cualquier cambio de código. **Siguiente paso:** [arquitectura.md](arquitectura.md) para entender el diseño antes de refactorizar.

## Entorno

- Windows, PHP 8.3 (WinGet), MariaDB 13.1 local con datadir propio (`..\mariadb-data`), sin Docker/WSL.
- Base de desarrollo: `erp_tienda` (usuario `erp`). **Las pruebas nunca corren ahí.**
- Instalación desde cero o restauración: `instalar.ps1` (validado en clon limpio). Uso diario: `iniciar_app.bat`. Detalle de operación en [operacion.md](operacion.md).

## Pruebas

```powershell
# Nuestros módulos (por ruta; phpunit.xml no declara suites para ellos)
php artisan test plugins/webkul/peru/tests plugins/webkul/protectores/tests plugins/webkul/chatter/tests --compact
```

- `phpunit.xml` fuerza `DB_DATABASE=erp_tienda_test`. Si ese nombre no contiene “test”, `TestBootstrapHelper` aborta antes del `migrate:fresh`. No quites esa guarda.
- Cada archivo de prueba de Perú instala sus dependencias con `TestBootstrapHelper::ensurePluginInstalled(...)` en `beforeEach` (productos, cuentas, inventarios, protectores, Perú): las pruebas deben pasar en frío, sin depender de corridas anteriores.
- Primera prueba en frío: el bootstrap corre `migrate:fresh` + `erp:install` (varios minutos). Es normal.
- No detengas una corrida de pruebas a la fuerza: deja la base de pruebas a medio migrar y la siguiente corrida parte de un estado raro (se regenera sola, pero cuesta lo mismo).

## Formato y estilo

```powershell
vendor\bin\pint --dirty --format agent
```

- UI siempre en español (es_PE). Los textos del proveedor quedan en inglés por diseño de alcance.
- Catálogo en mayúsculas y sin tildes vía `TextoCatalogo::normalizar` (evita duplicados por casing).
- Archivos de comprobantes/constancias: disco `local` (privado) + ruta autenticada. Nunca `public` para documentos con datos de terceros.
- Superficies administrativas (páginas de Perú, perfil de empresa, descarga de comprobantes, alta de productos, stock/conteo y cierre de caja): `AccesoAdministrador::permitido()` (en `plugins/webkul/support`, rol `Admin` o `super_admin` de Shield). Además cada acción sensible revalida el permiso.
- Servicios antes que páginas: la lógica de negocio va en `Services/` y la página Filament solo arma el formulario y delega. Patrón a seguir: `RegistroCompraService` + envoltura fina en la página.
- Migraciones que asumen tablas de otros módulos: guarda con `Schema::hasTable` (ver `2026_12_13_000001_configurar_empresa_e_igv`).

## Flujo de trabajo con git

- Rama de trabajo: `celilenm-main`. Remoto propio: `celilenm` (GitHub `ArnoldPaturri/celilenm-erp`). La única rama publicada es **`main`** (la predeterminada del repo) y se publica con `git push celilenm celilenm-main:main`.
- `origin` apunta al repo oficial de AureusERP **solo para leer/actualizar la base**. Nunca hacer push a `origin`.
- Nunca commitear `.env`, `storage/app/backups`, `storage/app/private`, respaldos ni `mariadb-data` (ya están en `.gitignore`; verificar con `git status` antes de cada commit).
- Cambios en archivos del proveedor: anotarlos en la tabla de [arquitectura.md](arquitectura.md#inventario-de-parches-al-código-del-proveedor) en el mismo commit.

## CI

`.github/workflows/tests.yml` (nuestro) corre las suites propias en Ubuntu con MariaDB 11. Es nuevo: el primer run puede requerir ajustes de entorno (extensiones/credenciales). Si una prueba falla solo en CI, reproducir en local con la misma ruta antes de tocar código. Los demás workflows de `.github/workflows/` (`pest_tests.yml`, `playwright_*.yml`, `docker_publish.yml`, `translations_check.yml`) son heredados del proveedor y no forman parte de la verificación de la tienda.

## Verificación mínima antes de un commit

1. `php -l` en cada archivo PHP tocado.
2. `vendor\bin\pint --dirty --format agent`.
3. Suites focalizadas del módulo tocado (ver arriba).
4. Si se tocó UI: abrir la página en el navegador y confirmar título/contenido sin errores de consola.
5. Si se tocó el instalador: probar en clon limpio con base de prueba (`-NombreBaseDatos erp_tienda_validacion -UsuarioBaseDatos erp_validacion -SinPreguntas -ClaveAdmin ...`) y borrar base/usuario al terminar.
