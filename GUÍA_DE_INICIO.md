# 📋 Guía de inicio rápido — ERP Tienda (Perú)

Este documento te explica cómo poner en marcha el ERP de tu tienda paso a paso.

---

## 0. Instalación en una laptop nueva (repo clonado)

1. Clona el repo privado e instala las dependencias con un solo comando:

   ```powershell
   git clone https://github.com/ArnoldPaturri/celilenm-erp.git aureuserp
   cd aureuserp
   powershell -ExecutionPolicy Bypass -File .\instalar.ps1
   ```

   `instalar.ps1` instala con winget lo que falte (PHP 8.3, MariaDB 13.1, Composer, Git, Node.js), ejecuta `composer install`, crea el `.env` si no existe y prepara la base de datos. Si encuentra un respaldo completo (`celilenm_*.zip` generado por `respaldar.ps1` en `respaldo\` o `..\respaldos\`), restaura base, `.env` y archivos privados. Si solo hay `respaldo\erp_tienda.sql`, lo importa. Sin respaldo instala el ERP vacío y activa automáticamente los plugins Productos, Cuentas, Inventario, Punto de venta, Perú y Protectores. Al final verifica la instalación (`Instalación lista y verificada`).

2. Copia por USB, **sin tocar su contenido**:
   - El respaldo completo `celilenm_*.zip` (incluye base, `.env` con la misma `APP_KEY` y archivos privados): conserva las claves cifradas ya guardadas (SOL, SIRE, Gemini). Si generas una `.env` nueva, esas claves se deberán volver a pegar en **Empresa (SUNAT)**.
   - Solo si no tienes el zip: el `.env` original y `respaldo\erp_tienda.sql`.

3. Inicia con `iniciar_app.bat` (levanta la base de datos automáticamente).

> Decisión de ingeniería: en una sola laptop Windows se usa instalación nativa (`instalar.ps1` + `.bat`), ya probada. Docker queda como fase futura si esto pasa a servidor o a varias computadoras. No ejecutar `php artisan optimize`: hoy falla al compilar vistas del módulo Barcode no usado; no afecta el uso diario.

---

## 1. Requisitos previos (ya instalados en la PC de desarrollo)

En esta computadora ya están instalados y configurados:

| Componente | Versión | Ruta |
|------------|---------|------|
| PHP | 8.3.37 (NTS) | `C:\Users\PC\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.3_...` |
| Composer | 2.11.3 | Junto a PHP |
| MariaDB | 13.1.2 | `C:\Program Files\MariaDB 13.1` |
| Base de datos | `erp_tienda` | Usuario `erp`; la clave está en el archivo `.env` (variable `DB_PASSWORD`). |

---

## 2. Cómo iniciar el sistema (cada vez que enciendas la PC)

Abre `iniciar_app.bat` y mantén abierta su ventana. El iniciador conecta con la base de la tienda y arranca MariaDB si hace falta. Entra al [Mostrador](http://127.0.0.1:8000/admin/mostrador) e inicia sesión.

**Credenciales de administrador:**

| Campo | Valor |
|-------|-------|
| Correo electrónico | `admin@tienda.local` |
| Contraseña | La clave que definiste al instalar (o la del respaldo si restauraste uno). No hay clave fija. |

---

## 3. Trabajo en el mostrador

| Acción | Qué permite hacer |
| --- | --- |
| Vender | Abrir el punto de venta y seleccionar productos para el cobro. |
| Registrar compra | Subir la foto/PDF de la factura del proveedor (o pegarla con Ctrl+V) para registrar la compra. |
| Revisar compras subidas | Confirmar proveedor, productos, subtotal e IGV antes de sumar stock. |
| Stock y conteo | Ver existencias (incluye ceros) y anotar lo que hay físicamente en la tienda. |
| Caja del día | Ver cobros del día, efectivo esperado y cerrar la caja. |

Para dar de alta una presentación, entra en **Productos y precios → Nuevo producto**. Registra el SKU, costo y precio. En **Ficha de protector** selecciona los equipos compatibles, materiales y adicionales. Puedes agregar valores nuevos desde el mismo formulario. Varios equipos compatibles comparten el stock del SKU.

En **Proveedores** puedes agregar un contacto antes de la primera compra. Para conservar el costo de cada línea de compra, registra el pedido de compra y su recepción asociada. Una recepción independiente registra cantidades.

## 4. Configuración de esta tienda

El punto de venta **Mostrador** (código **MOS**) está configurado en PEN con efectivo. Los modelos Samsung A37 y A56 están registrados. El operador ingresa las cantidades reales al recibir los productos.

## 5. Comprobantes electrónicos

El módulo **Perú → Empresas** reúne los datos de la empresa, el ubigeo y el certificado. La firma, envío y recepción de la CDR aún requieren implementar y probar el circuito de emisión previsto en el SDD.

## 6. Solución de problemas comunes

### "La página no funciona / HTTP ERROR 500"
- Asegúrate de que `iniciar_app.bat` esté abierto (su ventana mantiene la tienda activa).
- Asegúrate de que `iniciar_app.bat` esté corriendo (PHP en puerto 8000).
- Entra exactamente a `http://127.0.0.1:8000/admin/login` (con `:8000`).

### "No puedo entrar al login"
- Prueba en una ventana de **incógnito / privada** (`Ctrl + Shift + N`).
- Si ya tuviste una sesión abierta, cierra el navegador y vuelve a entrar.

### Recuperar acceso

Usa **¿Ha olvidado su contraseña?** si tienes el correo configurado, o pide el restablecimiento a otro administrador de la tienda.

## 7. Contacto / Soporte

Si algo no funciona, revisa los logs en:

```
<carpeta del proyecto>\storage\logs\laravel.log
```

O el log del servidor:

```
storage\logs\laravel.log (el registro diario de errores de la tienda)
```

---

¡Listo! Ya tienes tu ERP para la tienda funcionando en tu computadora.
