# Operación en la laptop de la tienda

> **Para quién:** quien administra la laptop donde corre la tienda. **Cuándo:** apertura diaria, actualización, respaldo o un problema en producción. **Complemento de uso:** [GUÍA_DE_INICIO.md](../GUÍA_DE_INICIO.md) (flujo del operador en el mostrador).

## Apertura diaria

1. Doble clic a `iniciar_app.bat` (levanta MariaDB si está apagada y compila assets solo si faltan).
2. **Deja abierta la ventana negra** mientras se usa la tienda; si se cierra, la tienda se cae.
3. Abre <http://127.0.0.1:8000/admin/mostrador> — siempre `127.0.0.1`, nunca `localhost` (con `localhost` Livewire/Alpine fallan por el `APP_URL` configurado).

Si la PC se reinició, MariaDB no arranca sola salvo que hayas registrado las tareas (ver abajo): `iniciar_app.bat` la levanta igual.

## Actualizar el sistema

```powershell
git pull origin main
.\actualizar.bat
```

`actualizar.bat` primero respalda (base + `.env` + archivos privados) y solo después migra. Si el respaldo falla, cancela: no fuerces la migración sin respaldo.

## Respaldos

```powershell
powershell -ExecutionPolicy Bypass -File .\respaldar.ps1
```

- Genera `celilenm_AAAAMMDD_HHmm.zip` en `..\respaldos` (fuera de la carpeta del proyecto), con `base\erp_tienda.sql`, `.env` y `storage\app\private\`. Conserva 30 días.
- **Sin el `.env` del zip no se pueden recuperar las claves SOL/SIRE/Gemini** (van cifradas con la `APP_KEY`). Guarda al menos una copia del zip fuera de la laptop (USB/Drive).
- Restaurar: coloca el zip en `.\respaldo\` o en `..\respaldos\` y ejecuta `.\instalar.ps1`. Restaura archivos y base; con `-Sobrescribir` permite pisar una base con datos.

## Tareas programadas (Windows)

```powershell
# PowerShell como administrador:
.\registrar_tareas.ps1
```

Registra cuatro tareas del usuario actual:

| Tarea | Cuándo | Qué hace |
|---|---|---|
| `CELILENM-BaseDatos` | Al iniciar sesión | `iniciar_bd.bat silencioso` |
| `CELILENM-Programador` | Cada minuto | `php artisan schedule:run` (SIRE mensual día 2 08:00; podas de cola 03:00) |
| `CELILENM-Colas` | Cada minuto | `queue:work --stop-when-empty --max-time=55` |
| `CELILENM-Respaldo` | Diario 22:00 | `respaldar.ps1` |

Quitarlas: `.\registrar_tareas.ps1 -Quitar`. Si el registro falla con “Acceso denegado”, falta ejecutar PowerShell como administrador (el script lo indica).

## Valores `.env` de producción

El `.env` existente **no** se actualiza con `git pull`. Revisa estos valores en la laptop:

```ini
APP_DEBUG=false
LOG_STACK=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning
SESSION_ENCRYPT=true
SESSION_LIFETIME=720
```

`APP_URL=http://127.0.0.1:8000` se mantiene tal cual (sin dominio no hay HTTPS ni cookie segura; es correcto para uso local).

## Solución de problemas

| Síntoma | Causa probable | Acción |
|---|---|---|
| `502 Bad Gateway` / “no se conecta” | Servidor apagado (ventana cerrada) | Abrir `iniciar_app.bat` y dejar su ventana abierta. |
| Página en blanco tras navegar | Assets sin compilar en instalación nueva | `.\preparar_terminal.bat` (o reabrir `iniciar_app.bat`, que lo hace si falta el manifiesto). |
| Todo muy lento | `php -S` es mono-hilo y Defender escanea cada request | Una sola vez, PowerShell como administrador: `.\excluir_defender.ps1` (excluye proyecto, PHP y MariaDB). Reiniciar el servidor. |
| Rectángulo blanco/modal vacío | Modal a medio renderizar (frecuente al caer el servidor) | `Escape` y luego `F5`. Si persiste con datos en pantalla, enviar captura + qué se presionó antes. |
| “403 Forbidden” en páginas de Perú | Usuario sin rol administrador | Las superficies SUNAT son solo rol `Admin`/`super_admin`. El resto del panel funciona con cualquier usuario autenticado. |
| Piden credenciales raras tras actualizar `.env` | `SESSION_ENCRYPT=true` invalida sesiones previas | Normal: volver a iniciar sesión una sola vez. |
| Logs | `storage\logs\laravel.log` (rotação diaria, 14 días) | Revisar ahí los errores con fecha/hora. |

## Límites conocidos

- Un solo proceso de servidor: si una petición larga se cuelga, las demás esperan. Cerrar con `Ctrl+C` en la ventana y volver a abrir `iniciar_app.bat` reinicia limpio.
- Las colas procesan trabajo una vez por minuto vía tarea programada (sin worker permanente): suficiente para los jobs actuales (ninguno crítico en tiempo real).
- La descarga SIRE mensual y las podas de cola dependen de que la tarea `CELILENM-Programador` exista; si la PC estuvo apagada, se ejecutan al volver el scheduler (con `StartWhenAvailable`).
- `/health` no existe en esta app (solo `/up` para el chequeo de salud de Laravel). Si `/health` aparece en logs, viene de otro programa o servicio del equipo: revisar qué proceso lo llama.
