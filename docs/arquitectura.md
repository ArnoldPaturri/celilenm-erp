# Arquitectura — evaluación y decisiones

> **Para quién:** quien evalúa el sistema o va a mejorarlo. **Cuándo:** después de [desarrollo.md](desarrollo.md). **Siguiente paso si algo falla en producción:** [operacion.md](operacion.md).

Última revisión: diciembre 2026 (post-auditoría).

## Veredicto

La arquitectura es **adecuada para una tienda de una caja en una sola laptop** y coincide con el objetivo del proyecto: POS, inventario simple, compras con control IGV/SIRE y operación diaria en español. El riesgo principal no es el diseño, sino el **tamaño del código del proveedor** (~25 plugins) frente a nuestros 2 plugins propios: cada upgrade upstream puede chocar con nuestros parches puntuales.

## Capas en código propio

```text
Perú (SUNAT)
  Páginas Filament (UI)            -> SubirComprobante, RevisarComprobante, SireReports, QuickPurchase
  Servicios (reglas de negocio)    -> ComprobanteLectorService (lectura IA/manual)
                                      RegistroCompraService (factura de compra + IGV + adjunto)
                                      RecepcionCompraService (stock y costo promedio)
                                      SireService (descarga y conciliación RVIE/RCE)
  Modelos                          -> CompanyProfile (secretos cifrados), ComprobanteCompra

Protectores (catálogo y operación diaria)
  Páginas Filament                 -> Mostrador, StockConteo, CajaDelDia, catálogo/fichas
  Servicios                        -> FichaService (borrador -> aprobación -> IGV de venta)
  Soporte                          -> TextoCatalogo (mayúsculas sin tildes),
                                      ModulosOcultos (menú diario reducido)

Compartido (support)
  AccesoAdministrador              -> regla única de rol Admin para Perú y Protectores
  AdjuntoRespuesta                 -> sirve adjuntos privados; solo PNG/JPEG/WebP/GIF/PDF en línea

Plataforma
  AureusERP (proveedor)            -> cuentas, inventario, POS, partners, chatter, seguridad
  Scripts PowerShell/Batch         -> instalación, actualización, respaldo, tareas Windows
```

Flujo de compra: `SubirComprobante` guarda el archivo en disco privado → `ComprobanteLectorService` lo lee (Gemini o manual, con memoria de alias) → `RevisarComprobante` solo presenta el formulario → `RegistroCompraService` crea la factura separando IGV, adjunta el comprobante y bloquea duplicados → si no es histórica, `RecepcionCompraService` ingresa stock y recalcula costo promedio. El registro rápido (`QuickPurchase`) usa el mismo `RegistroCompraService` con una línea libre (sin producto ni stock) y una `ComprobanteCompra` de estado manual.

## Fortalezas

- Servicios de negocio separados de las páginas en los flujos críticos (lectura, registro, recepción, SIRE, fichas).
- Pruebas focalizadas por módulo propio con base aislada `erp_tienda_test` y guarda anti-borrado (`TestBootstrapHelper::assertTestingDatabase`).
- Secretos SUNAT/SIRE/Gemini cifrados en BD (`encrypted` cast); comprobantes en disco privado servidos por rutas autenticadas.
- Instalador validado en clon limpio y respaldos restaurables (zip con `.env` incluida: sin ella los secretos cifrados no se pueden recuperar).
- Migraciones de datos defensivas (`Schema::hasTable`) para instalaciones limpias.

## Deuda técnica conocida (priorizada)

| Prioridad | Deuda | Mitigación / siguiente paso |
|---|---|---|
| P1 | Páginas Filament grandes por el *schema* del formulario (Revisar ~650 líneas tras la extracción; SireReports y Subir también concentran vista y acciones). | Extraer esquemas a clases `Schemas/` como hace el proveedor; mover acciones repetidas a servicios. Hacerlo de a un flujo por vez, con sus pruebas verdes antes/después. |
| P1 | Deriva de fork: parches en archivos del proveedor (ver inventario). | Mantener el inventario al día; en cada upgrade, revisar primero esa tabla y reaplicar a mano. Preferir hooks/registros de AureusERP antes que editar proveedor. |
| P1 | Servidor `php -S` mono-hilo: techo de concurrencia y lentitud percibida en Windows. | Suficiente para 1 caja. Si hay más usuarios: servidor dedicado (PHP-FPM/IIS o FrankenPHP) + colas permanentes; no optimizar prematuramente. |
| P2 | Caché y sesiones en tablas de BD crecen sin poda automática de sesiones. | Ya programados `queue:prune-*`. Pendiente: poda de sesiones antiguas vía comando programado propio cuando se observe crecimiento. |
| P2 | Textos de UI propios hardcodeados en español (sin archivos `lang`). | Migrar gradualmente a `lang/es` por plugin cuando se toque cada pantalla. |
| P2 | `ModulosOcultos` escanea clases en cada arranque (memoriza solo en proceso). | Aceptable hoy (~1 boot). Si molesta, cachear con versión explícita atada al commit de plugins. |
| P3 | Sin CI hasta este cambio: se agrega workflow de pruebas, pendiente su primer run verde en GitHub. | Confirmar el primer run; si falla por entorno, ajustar solo el workflow. |
| P1 | La confirmación de compras bloquea el comprobante y el proveedor dentro de la transacción: un doble clic ya no duplica factura ni stock (probado). | Mantener el orden de bloqueo (comprobante → proveedor) si se agregan más pasos. |
| P2 | Registro rápido (`QuickPurchase`) delega en `RegistroCompraService`: separa IGV, adjunta en copia propia y bloquea duplicados; registra sin producto ni stock. | Si el flujo rápido debe sumar stock, añadir selección de producto por línea y pasar `ingresa_stock=true`. |
| P2 | Deduplicación por referencia confiable dentro de una compra; dos compras simultáneas de distinto comprobante con el mismo proveedor quedan serializadas por el bloqueo del proveedor. | Si hubiera varias cajas, añadir índice único por empresa/proveedor/referencia/total. |
| P2 | Lectura por IA (`SubirComprobante`) síncrona dentro de la petición, sin cola por archivo. | Encolar cada lectura como job con reintentos. |
| P2 | Hash de duplicados calculado leyendo los 300 últimos archivos en cada subida. | Guardar el hash en la tabla con índice único por empresa. |
| P2 | SIRE: esperas `sleep()` de hasta 10 s dentro de la petición. La conciliación RVIE/RCE ya está unificada en un solo método con pruebas. | Mover la descarga a job con reintentos. |
| P3 | Pruebas con Reflection sobre métodos privados (`crearCompra`, `aplicarMemoria`, `clasificarDuplicados`). | Probar por los métodos públicos (`registrar`, `procesar`) al refactorizar. |
| P3 | Pruebas sin cobertura: cierre de caja, stock y conteo, instalación. | Añadir pruebas de caja y conteo; la instalación se valida en clon limpio. |
| P3 | `instalar.ps1` pasa claves por argumento (`--password=`, `--admin-password=`) y fija la ruta `MariaDB 13.1`; `actualizar.bat` no reinstala dependencias Composer/npm. | Pasar claves por variable de entorno y detectar la ruta de MariaDB como en `respaldar.ps1`; ejecutar `composer install`/`npm ci` en `actualizar.bat` solo si cambian dependencias. |

## Inventario de parches al código del proveedor

Estos archivos pertenecen a AureusERP y llevan cambios nuestros. **Revisarlos primero en cualquier upgrade.**

| Archivo | Cambio nuestro | Motivo |
|---|---|---|
| `plugins/webkul/sales/src/Filament/Clusters/Orders/Resources/QuotationResource/Schemas/QuotationForm.php` | Quitado `->preload()` solo en `partner_id` | La lista de clientes crece; el resto de selects queda precargado a propósito. |
| `plugins/webkul/chatter/src/Models/Attachment.php` | `getUrlAttribute()` usa ruta privada si el archivo está en disco `local`; hook `deleted` también borra de `local` | Constancias de venta privadas sin tocar el resto del chatter (disco público). |
| `plugins/webkul/chatter/resources/views/filament/infolists/components/messages/content-text-entry.blade.php` | Usa `$attachment->url` en vez de `Storage::url(...)` | Punto único de URL de adjuntos. |
| `plugins/webkul/support/tests/Helpers/TestBootstrapHelper.php` | Guarda `assertTestingDatabase()` antes de `migrate:fresh`; valida código de salida y tabla esperada al instalar plugins | Evita que las pruebas borren la base real y que una instalación fallida pase desapercibida. |
| `app/Providers/Filament/AdminPanelProvider.php` | `set_time_limit(300)` solo fuera de consola *(código de app, no del proveedor)* | `artisan serve` heredaba el límite y moría a los 300 s. |
| `plugins/webkul/products/.../ProductForm.php` | **Sin cambios nuestros** | Los ajustes de rendimiento probados en la laptop no se incorporaron (decisión documentada en desarrollo). |

## Escalabilidad: límites honestos

- **1 tienda / 1 caja:** sobra. Los cuellos observados (arranque PHP ~1,7 s/request en frío en la PC de desarrollo, assets serializados por `php -S`) se perciben, pero el flujo diario completa el registro de compra y la venta con normalidad.
- **2+ cajas o PCs:** requiere servidor multi-proceso y worker de colas permanente; el modelo de datos por compañía ya lo soporta.
- **Emisión SUNAT automática (Greenter):** diseñada en el SDD como fase 2; hoy la emisión es manual en el portal y el ERP solo registra y concilia.

## Decisiones que no se deben revertir sin evidencia

1. Comprobantes siempre en disco privado (`local`), nunca en `public`.
2. Pruebas siempre contra `erp_tienda_test`; jamás contra `erp_tienda`.
3. Precios de venta con IGV incluido (`tax_included`); compra histórica sin stock cuando corresponde.
4. Un solo rol operativo (`Admin`/`super_admin`) para superficies SUNAT; el resto del panel queda para usuarios autenticados.
5. `nada de optimize` en Windows: compilar vistas falla por Barcode; `actualizar.bat` limpia solo lo seguro.
