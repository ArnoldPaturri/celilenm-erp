# 📋 Guía de inicio rápido — ERP Tienda (Perú)

Este documento te explica cómo poner en marcha el ERP de tu tienda paso a paso.

---

## 1. Requisitos previos (ya instalados)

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
