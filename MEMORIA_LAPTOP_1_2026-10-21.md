# Dónde vamos — 2026-10-21 (memoria de la laptop 1 → para la laptop 2)

Resume **todo lo hecho en la sesión del 21-oct en la laptop 1** (12 commits, de `4575430` a `781380c`, ya en GitHub `main`). Continúa a `MEMORIA_LAPTOP_1_2026-10-15.md` (que tiene el contexto anterior y trampas ya vividas). El detalle archivo por archivo está en `archivos_pendientes_servidor_5.md` (**libreta vigente, 75 archivos, nada subido todavía al servidor**).

## TAREA INICIAL en la laptop 2 (antes de tocar nada)

1. **Bajar los cambios:** en la carpeta del repo (`D:\CPL_PRUEBA`) y en el clon que sirve Apache (`D:\xampp\htdocs\CPL_PRUEBA`):
   `git pull origin main` (si falla con «Unsupported SSL backend 'openssl'»: `git -c http.sslBackend=schannel pull origin main`).
   `git log --oneline -3` debe mostrar arriba `781380c` (cron en la guía de correo) y debajo `404b039`.
   > Esta sesión se trabajó y se comiteó desde `D:\xampp\htdocs\CPL_PRUEBA` (laptop 1). El zip para el profe se arma desde `D:\CPL_PRUEBA` **después del pull**.
2. **Base de datos local — UNA migración nueva** (repetible y aditiva; respaldar antes): `migracion_documentos_requisito.sql`
   (agrega 4 columnas a `REQUISITO`, crea `tramite_colegiatura_documento` y `tramite_colegiatura_resubida`, activa «Fotografía digital» y marca DNI y Certificado Único Laboral como «solo peruanos»). Sin ella, el formulario público de colegiatura dice «La sección de documentos se está actualizando».
   - Si la BD de la laptop 2 estaba al día hasta la libreta 4, **no hace falta ninguna otra**. Para comprobarlo: deben existir las tablas `traslado_adscripcion`, `exoneracion_cuota`, `renuncia_orden`, `config_mora`, `parametro_economico`, `bitacora`, `certificado_curso`, `estado_inscripcion`. Si falta alguna, correr antes las migraciones de la lista de la libreta 4 (`migracion_estatuto_colegiatura`, `traslado_adscripcion`, `exoneracion_cuotas`, `renuncia_orden`, `pagos_avanzado`, `pagos_estatuto`, `mejoras_intranet`, etc.).
   - **Las demás entregas de esta sesión NO tienen migración** (solo código).
3. Login de pruebas local: `junior.gonzales` / `12345` (solo `localhost`).
4. Decirle a Claude: «Lee `MEMORIA_LAPTOP_1_2026-10-21.md` y `archivos_pendientes_servidor_5.md` y retoma desde ahí».

`uploads/`, `storage/` (archivos de control) y `.env` no se commitean. Los datos de prueba que quedaron en la BD local de la laptop 1 **no importan** (no viajan al servidor).

## Qué se hizo (por tema)

| Tema | Resumen | Commit |
|---|---|---|
| **Documentos del postulante** | Formulario público con un archivo por requisito (extranjeros: sin DNI/CUL, con los de transitorios); revisión por documento en Incorporar (aprobar, observar con correo y enlace de reenvío, adjuntar, «recibido en ventanilla»); foto de perfil que pasa al portal del colegiado. **Hallazgo de seguridad corregido:** `uploads/tramites/` aceptaba cualquier archivo y ejecutaba scripts | `4575430` |
| **Pestaña Documentos rediseñada** | Una sub-pestaña por requisito con visor (PDF/imagen), descarga individual, botón «Descargar documentos» (ZIP por requisito); visor propio del intranet (`documento_postulante`) | `1cf9a29`, `42253ba` |
| **Registro único (propuestas 1, 4, 5)** | Aceptar un «Reporte de pago» en Trámites registra el pago en la deuda; constancias (oficina y portal) se cobran en Pagos al emitirlas/aceptarlas; **una sola puerta** (`HabilitacionColegiado::cambiar`) escribe `COLEGIADO.esthab_id` con bitácora; al levantar una sanción manda la mora | `7ef7475` |
| **Propuesta 3** | Incorporar cobra el derecho de incorporación (COL-DER-INSC, S/ 1000 sugerido, editable; honorarios exentos) en la **misma transacción** | `2b211a1` |
| **Propuesta 6** | Una regla única de a quién se le genera la cuota (`personasQueCotizan($periodo)`: excluye honorarios, vitalicios, TRL, RET, **EXP**; exoneración desde el 1.º del mes); `LiberarCuotas` quita cuotas sin pagos futuras cuando alguien deja de cotizar | `1900b8d` |
| **Exoneración** | «No adeudo» (Art. 78.b) cuenta solo deudas **vencidas** o sin fecha | `e812c7a` |
| **Propuesta 7** | Certificados de cursos/eventos **automáticos** (asistió + curso terminado + pago al día): al marcar asistencia, al pagar y corrida diaria | `fedd693` |
| **Propuesta 8** | Validación del perfil del colegiado; `CambiosPersona` anota en bitácora cada dato personal que cambia (portal, Pagos > Personas, Usuarios); pestaña «Cambios de datos» en el expediente | `1f378d9` |
| **Propuesta 9** | `AvisosCorreo`: pago registrado, constancia lista, pagos por vencer (3 días, una vez por deuda) y **aviso de seguridad al correo anterior** cuando cambia el correo | `8fc101f` |
| **Propuesta 10** | Traslados leen la persona viva; el traslado entrante reutiliza a la persona ya registrada; Mesa de Partes muestra «Condición en el Colegio» | `404b039` |
| **Cron** | Paso a paso en `CONFIGURACION_CORREO.md` | `781380c` |

## Datos técnicos que conviene recordar

- `PAGO.tra_id` es el **trabajador (cajero)**, no el trámite. Los cobros automáticos van con `tra_id` NULL y referencia `TRM-00150` / `INC-<N.°>`.
- **Nada debe quedar como deuda pendiente con vencimiento pasado salvo que se deba de verdad:** la mora cuenta cualquier deuda vencida (multa, constancia, evento) como cuota vencida. Por eso las constancias se crean **y se pagan** en el acto.
- `RegistrarPagoService::registrar(..., avisar)` se une a una transacción ya abierta; el correo de «pago registrado» sale al terminar la petición y solo si el pago sigue vigente.
- Permiso extra: aceptar un reporte, cobrar una constancia o cobrar el derecho de incorporación exige `colegiado_pago:register_payment`.
- Archivos de control diarios (no subir): `storage/habilitacion_ultima_corrida.txt`, `storage/certificados_ultima_corrida.txt`, `storage/recordatorios_ultima_corrida.txt`.
- Bitácora (`BITACORA`): módulos `pagos_avanzado`, `habilitacion` (cambios de estado), `datos_persona` (cambios de datos), acción `liberar_cuotas` (en `colegiado_pago`).
- Riesgo latente sin tocar: `tramite.tra_usuario_id` se une a `usuario` **y** a `CLIENTE` (hoy `CLIENTE` tiene 1 fila).
- Con PowerShell, los comandos que llevan asteriscos sueltos (por ejemplo `*/15 * * * *`) pueden ser bloqueados por la herramienta; para esos textos usar Python o Bash.

## Servidor (lo que debe hacer el profe cuando se suba)

1. **Primero la BD:** respaldo + `migracion_documentos_requisito.sql` en phpMyAdmin (base `rguetvhl_defaultdb`).
2. Subir los 75 archivos de la libreta 5 (`archivos_pendientes_servidor_5.md`); confirmar que después del primer envío del formulario público existen `uploads/.htaccess` y `uploads/tramites/.htaccess`.
3. Revisar que el rol de la secretaria tenga el permiso **Pagos > Registrar pago**.
4. **Cron** de correos (ver `CONFIGURACION_CORREO.md`): `php /ruta/core/procesar_correos.php` cada 15 min. Sin SMTP (`MAIL_*` vacío en el `.env`) los correos solo se guardan en `storage/mail/`.
5. Extensión ZIP de PHP (para «Descargar documentos»), como la descarga de adjuntos de Trámites.

## Pendiente / por decidir

- **Propuesta 2 (bandeja única de «Solicitudes»: Mesa de Partes + Trámites + Tickets):** hay una **maqueta visual** en `propuestas/propuesta2_bandeja_unica.html` (se abre con doble clic o en `http://localhost/CPL_PRUEBA/propuestas/propuesta2_bandeja_unica.html`). **No se programó nada**: Junior se la muestra al docente primero.
- **Extranjeros en colegiatura:** Junior siente que «falta algo»; revisar el flujo con él.
- Para el profe/secretaría: confirmar el **monto del derecho de incorporación** (S/ 1000 sale del tipo de trámite «Colegiatura»; el Estatuto no fija la cifra) y el texto del **Art. 78.b** (criterio de no adeudo).
- Ideas sin hacer: avisar también al correo nuevo cuando cambia el correo.
