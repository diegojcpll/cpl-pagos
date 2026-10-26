# Configuración del correo (SMTP) — Trámite de Colegiatura / Mesa de Partes

Este portal envía correos automáticos del trámite de colegiatura:

- **Confirmación** cuando el postulante envía su solicitud.
- **En revisión / Observación (comentario) / Aceptado / Enviado (derivado) / Rechazado**
  cuando el personal cambia el estado en **Mesa de Partes** de la intranet.

Todos los correos salen con el diseño institucional del CPL (logo y colores). El envío usa **PHPMailer** (`vendor/phpmailer/phpmailer`).

> **Estado actual:** el envío está **sin configurar a propósito**. Mientras los
> datos de correo estén vacíos, el sistema **no envía**: guarda cada correo en
> `storage/mail/` (modo prueba). Al completar los datos del colegio, empieza a
> enviar de verdad **sin tocar código**.

---

## Dónde se configura

Todo se controla con unas variables en el archivo **`.env`** que está en la raíz
del proyecto (junto a `index.php`). Ese archivo es local de cada servidor/máquina
y **no se sube a Git**.

Variables de correo:

| Variable | Qué es | Ejemplo |
|---|---|---|
| `MAIL_HOST` | Servidor de correo saliente (SMTP) | `mail.cpplambayeque.pe` |
| `MAIL_PORT` | Puerto | `465` (SSL) o `587` (TLS) |
| `MAIL_SECURE` | Tipo de cifrado | `ssl`, `tls` o `none` |
| `MAIL_USER` | Usuario (correo completo) | `noreply@cpplambayeque.pe` |
| `MAIL_PASS` | Contraseña de ese correo | *(la contraseña)* |
| `MAIL_FROM` | Correo que figura como remitente | `noreply@cpplambayeque.pe` |
| `MAIL_FROM_NAME` | Nombre visible del remitente | `Colegio de Periodistas de Lambayeque` |
| `MAIL_VERIFY_TLS` | Opcional. `0` = no verificar el certificado del servidor (solo si el hosting tiene un certificado desajustado). Por defecto se verifica | `1` |

> Regla de oro: `MAIL_USER` y `MAIL_FROM` deben ser **la misma cuenta**, y la
> contraseña (`MAIL_PASS`) debe ser de **esa misma cuenta**. Casi todos los
> errores de "no envía" son por mezclar una cuenta con la contraseña de otra.

---

## Opción A (RECOMENDADA): correo del dominio del colegio (cPanel)

Es lo correcto para producción: los correos salen desde `@cpplambayeque.pe`.

1. Entra al **cPanel** del hosting del colegio.
2. Ve a **Cuentas de correo** (Email Accounts). Usa una cuenta existente o crea
   una, por ejemplo **`noreply@cpplambayeque.pe`** (anota su contraseña).
3. En esa cuenta, abre **"Conectar dispositivos"** / **"Configurar cliente de
   correo"** (Connect Devices / Mail Client Configuration). Ahí aparecen los datos
   de **SMTP (correo saliente)**:
   - **Servidor saliente** → va en `MAIL_HOST` (ej. `mail.cpplambayeque.pe`).
   - **Puerto SMTP** → `465` (SSL) o `587` (TLS).
4. Abre el `.env` y completa (ejemplo con 465/SSL):

   ```env
   MAIL_HOST=mail.cpplambayeque.pe
   MAIL_PORT=465
   MAIL_SECURE=ssl
   MAIL_USER=noreply@cpplambayeque.pe
   MAIL_PASS=LA_CONTRASEÑA_DEL_CORREO
   MAIL_FROM=noreply@cpplambayeque.pe
   MAIL_FROM_NAME=Colegio de Periodistas de Lambayeque
   ```

   > Si el servidor usa el puerto **587**, pon `MAIL_PORT=587` y `MAIL_SECURE=tls`.

5. Guarda el `.env`. No hace falta reiniciar nada; se lee en cada envío.

---

## Opción B: Gmail del colegio (app password)

Útil si el colegio usa una cuenta de Gmail. **Gmail NO acepta la contraseña
normal**: hay que generar una "contraseña de aplicación".

1. Inicia sesión en la cuenta de Gmail **del colegio**.
2. Entra a **https://myaccount.google.com/security** y activa la
   **Verificación en 2 pasos** (obligatorio).
3. Ve a **https://myaccount.google.com/apppasswords**, crea una (nombre libre,
   ej. "Portal CPL") y copia los **16 caracteres** (Google los muestra en 4
   bloques; se escriben **sin espacios**).
4. Completa el `.env`:

   ```env
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=465
   MAIL_SECURE=ssl
   MAIL_USER=correodelcolegio@gmail.com
   MAIL_PASS=los16caracteressinespacios
   MAIL_FROM=correodelcolegio@gmail.com
   MAIL_FROM_NAME=Colegio de Periodistas de Lambayeque
   ```

   > La app password **solo sirve en la cuenta donde se generó**. `MAIL_USER` y
   > `MAIL_FROM` deben ser exactamente esa cuenta.

---

## Cómo probar que funciona

1. Entra al **portal público** → trámite de **Colegiatura**, llena el formulario
   poniendo **un correo tuyo** en el campo de correo y envíalo.
2. Debe llegarte el correo **"Colegiatura CPL - Solicitud recibida"**.
   Si no está en Recibidos, revisa **Spam / Promociones** (los primeros correos de
   un remitente nuevo a veces caen ahí).
3. Entra a la **intranet → Mesa de partes**, abre esa solicitud y cambia el estado
   (En revisión, Aceptar, etc.). Debe llegar el correo correspondiente.

### Si no llega el correo

- Abre la carpeta **`storage/mail/`** del proyecto. Si ahí aparece un archivo
  `.eml.txt`, significa que el envío **falló** y adentro está el motivo exacto
  (por ejemplo `535 BadCredentials` = usuario o contraseña incorrectos).
- Errores más comunes:
  - **535 / credenciales no aceptadas** → `MAIL_USER`/`MAIL_PASS` no coinciden, o
    (en Gmail) no usaste una app password.
  - **No conecta / timeout** → `MAIL_HOST` o `MAIL_PORT` equivocados, o el hosting
    bloquea el puerto. Prueba 587/tls en vez de 465/ssl (o al revés).
- Si todo está vacío en el `.env`, el sistema **no intenta enviar** (modo prueba):
  completa los datos para activarlo.

---

## Notas

- El envío de correos corre **en segundo plano**: al cambiar un estado en Mesa de
  Partes, la pantalla responde al instante y el correo se manda por detrás.
- Si el envío falla, el trámite NO se pierde: el correo queda en `storage/mail/` con el motivo del error.
- La descarga de adjuntos en ZIP necesita la extensión PHP `zip` del hosting.
- El remitente lo ven los postulantes como **`MAIL_FROM_NAME <MAIL_FROM>`**.
- Para que los correos no caigan en spam en producción, lo ideal es usar el correo
  del **dominio del colegio** (Opción A) y tener configurados SPF/DKIM en el DNS
  del dominio (eso lo ve el proveedor del hosting).

---

## Otros avisos automáticos (además de los de trámites)

- **Pago registrado:** comprobante simple por correo al colegiado cuando se registra un pago.
- **Constancia lista:** cuando se emite una constancia en oficina.
- **Pagos por vencer:** recordatorio una sola vez por deuda, 3 días antes (se envía a diario con la primera visita al panel, o con cron).
- **Cuotas y mora (Pagos):** el mismo cron genera el día 1 de cada mes la cuota del mes para todos los colegiados (vence el último día del mes) y recalcula la habilitación por mora. Sin cron se hace con la primera visita al panel de cada día.
- **Cambio de correo (seguridad):** aviso al correo anterior cuando cambia el correo de una cuenta.

Para que los recordatorios y los reintentos no dependan de que alguien abra el panel, programa en el hosting (cron) cada 15 minutos o a diario:

```bash
php /ruta/al/proyecto/core/procesar_correos.php
```r

### Cómo programar el cron en cPanel (paso a paso)

1. En el cPanel del hosting entra a **Trabajos de Cron** (*Cron Jobs*).
2. En **Configuración común** elige **Cada 15 minutos**.
3. En **Comando** pega esta línea (ajusta la ruta de la carpeta donde está el proyecto, la que contiene `core/` y `portal-intranet/`; en este hosting suele empezar por `/home2/rguetvhl/`):

   ```bash
   /usr/local/bin/php /home2/rguetvhl/public_html/core/procesar_correos.php >/dev/null 2>&1
   ```

   - Si `/usr/local/bin/php` no existe, usa la ruta del PHP 8.2 que muestra cPanel en **MultiPHP Manager** (por ejemplo `/opt/cpanel/ea-php82/root/usr/bin/php`).
   - `>/dev/null 2>&1` evita que cPanel envíe un correo con cada ejecución.
4. Pulsa **Añadir nuevo trabajo de Cron**.

**Cómo comprobar que funciona:** en el cPanel ejecuta el mismo comando una vez desde **Terminal** (sin el `>/dev/null 2>&1`); debe imprimir dos líneas: «correos reenviados: N» y «recordatorios de pago enviados: N». Sin SMTP configurado (`MAIL_*` vacío en el `.env`) los correos solo se guardan en `storage/mail/` y no salen.
