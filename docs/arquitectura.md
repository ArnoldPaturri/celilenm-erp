# Arquitectura — evaluación y decisiones

> **Para quién:** quien evalúa el sistema o va a mejorarlo. **Cuándo:** después de [desarrollo.md](desarrollo.md). **Siguiente paso si algo falla en producción:** [operacion.md](operacion.md).

Última revisión: diciembre 2026, sobre el commit que agrega `RegistroCompraService`.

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
                                      ModulosOcultos (menú diario reducido),
                                      AccesoAdministrador está en Perú (rol único Admin)

Plataforma
  AureusERP (proveedor)            -> cuentas, inventario, POS, partners, chatter, seguridad
  Scripts PowerShell/Batch         -> instalación, actualización, respaldo, tareas Windows
```

Flujo de compra: `SubirComprobante` guarda el archivo en disco privado → `ComprobanteLectorService` lo lee (Gemini o manual, con memoria de alias) → `RevisarComprobante` solo presenta el formulario → `RegistroCompraService` crea la factura separando IGV, adjunta el comprobante y bloquea duplicados → si no es histórica, `RecepcionCompraService` ingresa stock y recalcula costo promedio.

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

## Inventario de parches al código del proveedor

Estos archivos pertenecen a AureusERP y llevan cambios nuestros. **Revisarlos primero en cualquier upgrade.**

| Archivo | Cambio nuestro | Motivo |
|---|---|---|
| `plugins/webkul/sales/src/Filament/Clusters/Orders/Resources/QuotationResource/Schemas/QuotationForm.php` | Quitado `->preload()` solo en `partner_id` | La lista de clientes crece; el resto de selects queda precargado a propósito. |
| `plugins/webkul/chatter/src/Models/Attachment.php` | `getUrlAttribute()` usa ruta privada si el archivo está en disco `local`; hook `deleted` también borra de `local` | Constancias de venta privadas sin tocar el resto del chatter (disco público). |
| `plugins/webkul/chatter/resources/views/filament/infolists/components/messages/content-text-entry.blade.php` | Usa `$attachment->url` en vez de `Storage::url(...)` | Punto único de URL de adjuntos. |
| `plugins/webkul/support/tests/Helpers/TestBootstrapHelper.php` | Guarda `assertTestingDatabase()` antes de `migrate:fresh` | Evita que las pruebas borren la base real (ya ocurrió una vez en desarrollo). |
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
