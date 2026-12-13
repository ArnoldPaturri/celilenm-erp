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

   `instalar.ps1` instala con winget lo que falte (PHP 8.3, MariaDB 13.1, Composer, Git), ejecuta `composer install`, crea el `.env` si no existe y prepara la base de datos. Si colocas el respaldo en `respaldo\erp_tienda.sql`, lo importa automáticamente (incluye productos, compras y configuración). Sin respaldo instala el ERP vacío con `erp:install`.

2. Copia por USB, **sin tocar su contenido**:
   - El `.env` original —misma `APP_KEY`— para conservar las claves cifradas ya guardadas (SOL, SIRE, Gemini). Si generas una `.env` nueva, esas claves se deberán volver a pegar en **Empresa (SUNAT)**.
   - `respaldo\erp_tienda.sql` —o usa directamente la carpeta `mariadb-data` de la PC actual—.

3. Inicia con `iniciar_bd.bat` o directamente `iniciar_app.bat`.

> Decisión de ingeniería: en una sola laptop Windows se usa instalación nativa (`instalar.ps1` + `.bat`), ya probada. Docker queda como fase futura si esto pasa a servidor o a varias computadoras. No ejecutar `php artisan optimize`: hoy falla al compilar vistas del módulo Barcode no usado; no afecta el uso diario.

---

## 1. Requisitos previos (ya instalados en la PC de desarrollo)

En esta computadora ya están instalados y configurados:

| Componente | Versión | Ruta |
|------------|---------|------|
| PHP | 8.3.37 (NTS) | `C:\Users\PC\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.3_...` |
| Composer | 2.11.3 | Junto a PHP |
| MariaDB | 13.1.2 | `C:\Program Files\MariaDB 13.1` |
| Base de datos | `erp_tienda` | Usuario: `erp` / Clave: `erp123` |

---

## 2. Cómo iniciar el sistema (cada vez que enciendas la PC)

Abre `iniciar_app.bat` y mantén abierta su ventana. El iniciador conecta con la base de la tienda y arranca MariaDB si hace falta. Entra al [Mostrador](http://127.0.0.1:8000/admin/mostrador) e inicia sesión.

**Credenciales de administrador:**

| Campo | Valor |
|-------|-------|
| Correo electrónico | `admin@tienda.local` |
| Contraseña | `Admin1234` |

---

## 3. Trabajo en el mostrador

| Acción | Qué permite hacer |
| --- | --- |
| Vender | Abrir la caja del punto de venta y seleccionar productos para el cobro. |
| Recibir mercadería | Registrar las unidades recibidas y confirmar el ingreso al almacén. |
| Consultar stock | Consultar las existencias por producto y ubicación. |
| Caja | Revisar sesiones, pedidos y pagos registrados. |

Para dar de alta una presentación, entra en **Productos y precios → Nuevo producto**. Registra el SKU, costo y precio. En **Ficha de protector** selecciona los equipos compatibles, materiales y adicionales. Puedes agregar valores nuevos desde el mismo formulario. Varios equipos compatibles comparten el stock del SKU.

En **Proveedores** puedes agregar un contacto antes de la primera compra. Para conservar el costo de cada línea de compra, registra el pedido de compra y su recepción asociada. Una recepción independiente registra cantidades.

## 4. Configuración de esta tienda

El punto de venta **Mostrador** (código **MOS**) está configurado en PEN con efectivo. Los modelos Samsung A37 y A56 están registrados. El operador ingresa las cantidades reales al recibir los productos.

## 5. Comprobantes electrónicos

El módulo **Perú → Empresas** reúne los datos de la empresa, el ubigeo y el certificado. La firma, envío y recepción de la CDR aún requieren implementar y probar el circuito de emisión previsto en el SDD.

## 6. Solución de problemas comunes

### "La página no funciona / HTTP ERROR 500"
- Asegúrate de que `iniciar_bd.bat` esté corriendo (MariaDB en puerto 3306).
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
D:\Proyectos\ERP\aureuserp\storage\logs\laravel.log
```

O el log del servidor:

```
%TEMP%\erp-serve.log
%TEMP%\erp-serve.err.log
```

---

¡Listo! Ya tienes tu ERP para la tienda funcionando en tu computadora.
