# Dónde vamos — 2026-10-15 (memoria para la laptop 1)

>> **Lo más reciente (2026-10-21): ver `MEMORIA_LAPTOP_1_2026-10-21.md`** (sesión completa, pasos para la laptop 2 y pendientes).


Este documento resume la **Libreta 4** (`archivos_pendientes_servidor_4.md`) para que la laptop 1 se ponga al día. Continúa a `MEMORIA_LAPTOP_2_2026-10-10.md` (que a su vez continúa a la del 04-oct). Todo lo de abajo ya está en GitHub, rama `main`.

## TAREA INICIAL (antes de tocar nada)

1. En `D:\CPL_PRUEBA`: `git pull origin main` (si falla con «Unsupported SSL backend 'openssl'»: `git -c http.sslBackend=schannel pull origin main`).
2. `git log --oneline -3` debe mostrar arriba el commit de esta memoria y, debajo, `82364a3` (Colegiatura alineada al Estatuto) y `3cf579f` (sesiones).
3. Actualizar el clon que sirve Apache: `D:\xampp\htdocs\CPL_PRUEBA` (pull allí o copiar desde el repo). Archivos **nuevos** que deben existir: `assets/css/card-principal.css`, `assets/js/card-principal.js`, `portal-intranet/src/Support/mbstring_fallback.php`, `migracion_estatuto_colegiatura.sql`.
4. **BD local de la laptop 1 (ACTUALIZADO 2026-10-17): ejecutar las 4 migraciones, en este orden** (todas repetibles): `migracion_estatuto_colegiatura.sql`, `migracion_traslado_adscripcion.sql`, `migracion_exoneracion_cuotas.sql` y `migracion_renuncia_orden.sql`. Sin ellas fallan Requisitos, Sanciones y los 3 módulos nuevos. Ver la sección «Actualización 2026-10-17» al final.
5. Decirle a Claude: «Lee `MEMORIA_LAPTOP_1_2026-10-15.md` y `archivos_pendientes_servidor_4.md` y retoma desde ahí».

`uploads/` y `.env` nunca se commitean. Zips para el profe: siempre desde `D:\CPL_PRUEBA`, nunca desde `xampp\htdocs`.

## Estado del servidor (lo que hay que recordar)

- **Libretas 1, 2 y 3 ya corren en el servidor** (la 3 se cerró el 13-oct con `portal-intranet_2026-10-13.zip`).
- **Libreta 4: NADA subido todavía.** El zip único es `C:\Users\yzgon\Downloads\pendiente_servidor_2026-10-15.zip` (58 archivos + `PASOS_PARA_EL_PROFE.txt` + `LISTA_DE_ARCHIVOS.txt`). Se sigue **regenerando el mismo zip** hasta que Junior lo pase. Ojo: el zip y los scripts de armado viven en la laptop 2 (carpeta temporal); en la laptop 1, rearmar con la lista de archivos de la libreta 4 si hace falta.
- **Primero la BD, después los archivos:** el profe debe ejecutar `migracion_estatuto_colegiatura.sql` en phpMyAdmin (base `rguetvhl_defaultdb`, con respaldo) antes de subir el zip.
- **PHP del servidor:** el profe cambió a PHP 8.2 (`alt-php82`) en el intranet; el dominio principal sigue en 8.1.34. Cada versión de cPanel trae **sus propias extensiones y su propia carpeta de sesiones**. Tras el cambio faltaban `fileinfo` y `mbstring` (causa de los 500 en Agenda y de las subidas) y la carpeta `/var/cpanel/php/sessions/alt-php82` (avisos `session_start()` en `basePath.php`). El código ya se protege de las tres cosas (ver abajo); la causa real es de cPanel.
- **Subdominio del intranet:** `intranet.<dominio>` en el servidor; en local es ruta relativa. `.htaccess` del servidor lleva `RewriteBase /`; el local `RewriteBase /CPL_PRUEBA/portal-intranet/`.

## Qué se hizo (en el orden de la libreta 4)

| Tema | Resumen | Commit(s) |
|---|---|---|
| **Tarjetas** | Un solo componente (`card-principal2.php`) con su CSS en `assets/css/card-principal.css` y JS `card-principal.js`; la página de Convenios usa la misma tarjeta. Difuminado solo en fotos; fondo liso si la imagen es un logo de fondo blanco. Subtítulo centrado | `71118c6`, `dba4c6a`, `acf3ae5` |
| **Detalle** | Reconocimientos: la imagen principal ya no se repite en la galería; la imagen principal del panel se ve completa (contain) con su propio fondo difuminado/liso | `2de6c0c`, `45a9a6f`, `04c04c1`, `b6b5e57` |
| **Página de inicio (intranet)** | La vista previa de Convenios/Reconocimientos muestra la portada elegida (o el logo CPL) con la imagen completa | `d2b5882`, `949ef92`, `6611cf5` |
| **Botón Administrador** | El botón del portal público lleva al intranet (`INTRANET_URL` en `config/basePath.php`) | `9f46527` |
| **Modales** | Ambientes con botones estándar (X Cancelar / check Aceptar); mismo fondo difuminado en todo Portal web (clase `modal-overlay-blur` en `admin.css`) | `5168301`, `0ab3e1e` |
| **Textos** | Solo la inicial en mayúscula en títulos/etiquetas (47 cambios en 19 archivos). No se tocaron valores guardados en BD ni nombres propios | `6a6f910` |
| **Sesiones** | `basePath.php` usa `storage/sessions` (o la carpeta temporal) si la de PHP no existe/escribible | `3cf579f` |
| **Colegiatura vs. Estatuto** | Ver sección siguiente | `82364a3` |

Resiliencia ya aplicada antes (misma libreta, ver `estado-sesion-2026-10-13`): `MultimediaUploader::detectarMime()` (finfo → mime_content_type → getimagesize → firma `%PDF-`), `src/Support/mbstring_fallback.php`, `window.cplRutaMedia()` contra rutas duplicadas, modales sueltos reinyectados por la navegación AJAX, y el manejador de errores fatales que muestra la causa técnica a usuarios logueados.

## Colegiatura alineada al Estatuto 2024 (lo más reciente, `82364a3`)

Se cruzó el módulo con el Estatuto/Reglamento (cuaderno de NotebookLM «Ingeniería y Calidad de Software», fuente ESTATUTO-2024.pdf, y el PDF `assets/pdfs/estatutos/estatuto-codigo-etica.pdf`). Ya estaba bien: 4 categorías, etapas de trazabilidad (Mesa de Partes → Comisión Calificadora → Notificación → Dictamen → Consejo Nacional), vitalicio a 70 años, habilitación por sanciones y por mora (inhabilita a 3 cuotas). Se corrigió:

- **Requisitos**: 4 fotos (no 5, Art. 13.f); nuevo «Declaración jurada»; activos «Ficha de inscripción» y «Formato de firma digital»; requisitos de **transitorios** (Art. 14: pasaporte/carné de extranjería, expediente con 2 copias legalizadas, antecedentes policiales). Columna `REQUISITO.req_cat_id` (NULL = todas, 1 = ordinarios, 2 = transitorios); selector «Aplica a» en Administrar requisitos; el checklist de cada colegiado y los totales (`total_aplicables`) filtran por su categoría.
- **Sanciones** (`SancionService`): suspensión de 6 meses a 2 años (4 si es reincidente, Art. 88.b); campo nuevo «Fecha de los hechos» (`SANCION.sanc_fecha_hecho`), obligatorio al registrar; prescripción a 2 años (Art. 89).
- **Mora** (`MoraService`): multa 1.5 % de la UIT (S/ 82.50 con UIT 2026 = S/ 5,500, **verificar el valor**); suspensión «más de 6» = desde la 7.ª cuota; a 24 cuotas (2 años) se marca `pierde_condicion` (Art. 24.b; el estado sigue Suspendido). Claves en `CONFIG_MORA`.
- **Constancias**: el certificado de habilidad vence a los **3 meses** de la emisión (Art. 47, en `core/constancia_pdf_render.php`, vale también para el portal del colegiado) y no se emite con cuotas vencidas (Art. 45).
- **Incorporación**: `col_fecha_vigencia` = fecha de incorporación + 2 años (Art. 99.f). Los colegiados existentes quedan **sin dato** (no hay cómo saber cuándo se emitió su carné).
- **Portal público**: el texto de requisitos del formulario de colegiatura lista los nuevos.

## Pendiente / por decidir

- **PDF «Requisitos de colegiatura 2026.pdf»**: Junior lo mencionó pero nunca llegó (no está en el repo ni en Descargas). Cuando lo pase, cruzarlo con la tabla `REQUISITO` (cuántas fotos, si van declaración jurada/ficha, requisitos por categoría).
- **UIT 2026**: confirmar S/ 5,500 (afecta la multa por defecto; es configurable en la pantalla de mora).
- **DNI y Certificado Único Laboral** se piden también a transitorios (podría ser demasiado estricto; cambiarlo afectaría a vitalicios, que antes fueron ordinarios).
- **Probar con datos reales** (no se pudo en local): incorporar un postulante (vigencia del carné) y emitir un certificado a un colegiado Habilitado con deuda vencida (debe rechazar).
- **Subir al servidor** el zip de la libreta 4 cuando Junior lo decida; luego marcar `[x]` en la libreta y abrir la 5.
- Portal del colegiado: la solicitud de habilidad solo mira el estado Habilitado (la mora lo mantiene sincronizado); no revisa deuda aparte.
- Heredado de memorias anteriores: ordenar secciones del inicio (diferido) y navegación AJAX sin parpadeo (anotada, no iniciada).

## Trampas ya vividas (para no repetir)

- **Heredocs de bash** estropean comillas/`\`/`${}` en PHP y regex: escribir los scripts de parcheo con la herramienta Write y correrlos con `D:\xampp\php\php.exe`.
- **CRLF**: normalizar a `\n`, reemplazar, y restaurar CRLF al guardar.
- Apache/MySQL de XAMPP pueden estar apagados al iniciar; levantarlos antes de probar. PHP CLI: `D:\xampp\php\php.exe`. MySQL: `D:\xampp\mysql\bin\mysql.exe -uroot rguetvhl_defaultdb`.
- **Tablas en el servidor** (Linux, sensible a mayúsculas): las viejas van en MAYÚSCULAS (`REQUISITO`, `COLEGIADO`, `SANCION`, `CONFIG_MORA`) y las nuevas en minúsculas; usar en SQL la misma capitalización que el código. El MariaDB del hosting rechaza `CHECK` con `AND/OR` sin paréntesis.
- Login local de pruebas: ver la memoria `local-dev-login` (usuario `junior.gonzales`, solo contra localhost).

## Actualización 2026-10-17 (lo último; sustituye a «Pendiente / por decidir» donde se contradiga)

Todo está en GitHub (`main`) y en la libreta 4. Último commit de código al cierre del día: `5cce961`. El zip `pendiente_servidor_2026-10-15.zip` (98 entradas) sigue **sin subir**; trae un `PASOS_PARA_EL_PROFE.txt` que indica el orden: primero las 4 migraciones de BD, después los archivos.

**Módulos nuevos (todos con permisos propios `view/create/edit/delete`; el Decano tiene acceso total, al resto se asigna en Gestión de permisos):**

| Módulo | Menú | Base legal | Migración |
|---|---|---|---|
| Traslados de adscripción | Colegiatura → Incorporación | Estatuto/Reglamento Art. 49 a 52 | `migracion_traslado_adscripcion.sql` (tabla `traslado_adscripcion`, estado «Trasladado» TRL) |
| Exoneración de cuotas | Colegiado | Reglamento Art. 76 a 79 | `migracion_exoneracion_cuotas.sql` (tabla `exoneracion_cuota`) |
| Renuncias a la Orden | Colegiado | Estatuto Art. 24.a y 88.d | `migracion_renuncia_orden.sql` (tabla `renuncia_orden`, estado «Retirado» RET) |

Cada uno sigue el mismo patrón (Controller/Service/Repository + vista + JS + CSS, flujo por estados, acciones del flujo registradas en `requireApiColegiatura` como `edit`). Efectos cruzados: Trasladados y Retirados salen de la generación de cuotas (`CuotaAnualRepository`) y de la mora; una exoneración otorgada vigente también saca al colegiado de la generación de cuotas.

**Otros cambios de hoy (además de lo ya descrito arriba):**
- Incorporar colegiados: al aceptar vuelve a la lista; el error real sale en un cuadro del sistema (sin banner repetido); botón «Descartar solicitud» (deja el trámite Rechazado y conserva el expediente).
- Datos del colegiado: campo y columna «Vigencia del carné» (Art. 99.f), botón «Renovar carné» (hoy + 2 años), la categoría Honorario oculta N.° de registro / vencimiento / estado.
- Honorarios: sin checklist de requisitos ni mora; no se les puede suspender (la expulsión sí los deja «Expulsado»).
- Sesiones: carpeta de respaldo si la de PHP no existe (error del servidor tras cambiar a PHP 8.2).
- Pagos adelantados (Art. 52) se calculan desde Pagos en los traslados salientes.

**Decisiones por confirmar con el ingeniero (no bloquean nada):** si un honorario puede ser sancionado; si el Colegio quiere registrar en el sistema la ceremonia de juramento (Art. 20; se dejó fuera a propósito); si una exoneración debe cambiar el estado de habilitación (hoy sigue «Habilitado»); qué hacer con un retirado que quiera volver; el monto de la UIT 2026 (S/ 5,500 en la multa por mora) y el derecho de traslado (se escribe a mano).

**Ya resuelto (quitar de «Pendiente»):** la consulta pública de colegiados (`consulta.php`) no está enlazada en el menú, así que su columna «Vigencia» no importa; el PDF «Requisitos de colegiatura 2026» no hace falta: los requisitos se administran desde el intranet.
## Actualización 2026-10-18 (Eventos / Asamblea y Ceremonias)
- **Eventos cruzado con el Estatuto** (commit 1660e9e): padrón solo de quienes conforman la asamblea (directivos + ordinarios/vitalicios hábiles, Art. 56.a), anticipación 8/5 días, margen de 30 días entre extraordinarias, citaciones 2.ª/3.ª, quórum, multa S/ 10, tardanza ≤ 30 min = mitad, frecuencia (2 ordinarias/año) y acta. **Migración nueva: `migracion_asamblea_estatuto.sql`.**
- **Ceremonias oficiales** (Reglamento Art. 22, 23): el menú «Convocatoria» pasó a **Convocatoria asamblea** y hay un grupo nuevo **Ceremonias oficiales** (Asistencias ceremonias / Convocatoria ceremonias). Usa la tabla `asamblea` con `asam_tipo='C'`; controladores `*CeremoniaController` heredan de los de asamblea (`static::MODULO`/`FAMILIA`). **Migración nueva: `migracion_ceremonias_oficiales.sql`** (amplía `ck_asam_tipo`; sin ella crear una ceremonia da error 500).
- **Catálogo de permisos** ahora incluye traslados_adscripcion, exoneraciones_cuotas, renuncias_orden, trazabilidad_expedientes y los 2 módulos de ceremonias.
- Total: **6 migraciones SQL en orden** (estatuto_colegiatura, traslado, exoneracion, renuncia, asamblea_estatuto, ceremonias_oficiales). Zip pendiente: 113 entradas, sin subir.
- Padrón de ceremonias: todos los colegiados hábiles (HAB, cualquier categoría), según Reglamento Art. 22 y 23 (los de asamblea siguen siendo directivos + ordinarios/vitalicios hábiles). Duda para el ingeniero: Art. 65 no nombra ceremonias al fijar la multa de S/ 10.

## Actualización 2026-10-18 (tarde): Eventos cruzado con el Estatuto
- **Inscripción:** el costo es automático y de solo lectura (tarifa del curso: colegiado hábil/honorario = costo colegiado; los demás = costo externo; Reglamento Art. 40). No se inscribe en cursos inactivos ni dos veces.
- **Certificados de cursos (Art. 43.b):** asistencia + curso terminado + pagado → «Emitir certificado» con código CPL-CE-AAAA-NNNNN y PDF firmado por Decano y Director Secretario. **7.ª migración: `migracion_certificados_cursos.sql`** (va al final). Zip: ver libreta 4.
- Pendiente/para el ingeniero: ceremonia de juramento (Art. 9 y 20), multa en ceremonias (Art. 65 no las nombra), asistencia obligatoria a cursos (el Estatuto no la exige).
- **Módulo «Asistencias eventos»** (Eventos > Eventos): marcar asistencia de los inscritos (individual o a todos) y emitir certificados (individual o en bloque) + descargar PDF. Inscripción quedó solo para registrar. Sin migración extra (usa la 7.ª).
- **Inscripción rediseñada** como maestro/detalle: lista de cursos y eventos -> «Ver inscritos» -> inscritos del evento (alta ligada al evento). Sin BD nueva.
- **Estados de inscripción** (8.ª migración `migracion_estado_inscripcion.sql`): solo Inscrito y Cancelado (sin pantalla de mantenimiento: se descartó). **Cancelar no devuelve lo pagado**: deuda pagada se conserva, deuda sin pagos se anula, pago parcial deja la deuda por lo pagado (saldo anulado); el certificado bloquea. Hay confirmación al cancelar. Solo Inscrito cuenta, se cobra y certifica.

## Actualización 2026-10-18 (noche): Pagos alineado al Estatuto
- **9.ª migración `migracion_pagos_estatuto.sql`** (va al final): parametro_economico (UIT/inflación/ratificación por año), concepto_regla (% UIT y % al Consejo Nacional por concepto), cuota_extraordinaria, concepto «Renovación de carné».
- Pantallas nuevas en Pagos: **Parámetros económicos** (Administrar), **Cuotas extraordinarias** e **Informe económico** (Colegiado). La multa por mora es 1.5 % de la UIT del año; Registrar deuda fija el monto de apelación (10 % UIT) y reincorporación (1.5 %); la cuota mensual tiene tope por inflación y aviso de ratificación (Reglamento 40); pago anual adelantado = constancia de habilidad gratis (Reglamento 48).
- Valores a confirmar: UIT 2026 = S/ 5,500 (editable en Parámetros económicos) e inflación anual (vacía = sin tope). Zip: 164 entradas, sin subir.

## Actualización 2026-10-18 (madrugada del 19): lista de pendientes del intranet, pasos 1 y 2
- **Paso 1 (commit efe96fb):** se incorporó el avance del compañero (carpeta `CPL_PRUEBA_COMPAÑERO.zip`): el formulario público de colegiatura registra también la solicitud en Mesa de partes y su primera etapa; los cambios de estado envían correo (diseño CPL) con **PHPMailer 6.9.3** (`vendor/phpmailer/phpmailer`, `core/lib/Mailer.php` + `ColegiaturaMailer.php`; datos MAIL_* en `.env`, vacíos = modo prueba en `storage/mail/`). **10.ª migración `migracion_colegiatura_mesa_partes.sql`** (al final del orden). Correcciones: tablas `MESA_PARTES`/`TRAMITE_COLEGIATURA` en mayúsculas (Linux), etapa con los ENUM existentes de `tramite_colegiatura_etapa`, permiso `mesa_partes.review` en el catálogo. ZIP de adjuntos en Mesa de partes (necesita extensión `zip`; en esta laptop se activó en `D:\xampp\php\php.ini`, copia `php.ini.bak_antes_zip`).
- **Paso 2:** login con CSS/JS propios y «ojito»; menú del usuario con foto/iniciales, cargo activo y «Cambiar de rol» (`POST /cuenta/cambiar_rol`, `authSwitchRole()` en auth.php); Trámites sin columna Asunto; mensaje «Por el momento no hay ofertas laborales» en el portal público.
- **Pendiente de la lista de Junior (esperan su visto bueno / el martes):** mensajes de error del login por causa + límite de intentos, delegación de roles (con vigencia por fechas u «siempre disponible»), servicio de correo central con cola para trámites y tickets, tipos de documento con mantenimiento (largo mín./máx.), validaciones y ahorro de clics en todo el sistema (persona natural/jurídica, jalar datos ya existentes), deuda automática, descarga de adjuntos en Trámites, foto en Cargos, dashboards (al final). Zip `pendiente_servidor_2026-10-15.zip`: 201 entradas, sin subir.

## Actualización 2026-10-19: lista de pendientes del intranet COMPLETA (menos dashboards)
- **11.ª migración `migracion_mejoras_intranet.sql`** (al final): largos por tipo de documento (`TIPO_DOC_IDENTIDAD.tipo_dociden_long_min/max/solo_numeros`), vigencia de cargos (`usuario_cargo.uc_vigente_desde/hasta`) y `correo_cola`.
- Hecho: correos de estado para Trámites/Tickets/Mesa de partes con cola y reintentos; reglas de documento por tipo en todos los formularios (servidor + pantalla, y copia en `assets/js/documento-identidad.js` para el portal público); usuarios con Contacto/Cuenta separados y cargos «siempre»/«por fechas» (delegación); login con mensajes por causa y límite de intentos; adjuntos de Trámites descargables; foto en Cargos; deuda automática al inscribirse a evento con costo; validaciones de pago (saldo bloqueado en la transacción).
- **Quedan fuera por decisión de Junior:** dashboards (se ven en clase). Sin definir: «constancia de registro» (el correo de confirmación con N.° de expediente hace de comprobante; si piden PDF se hace aparte), «Eventos» (sin detalle en la lista).
- Zip `pendiente_servidor_2026-10-15.zip` regenerado (ver libreta 4), sin subir. 11 migraciones SQL en orden.

## Actualización 2026-10-19: Pagos > «Reportes gráficos»
- Se quitaron los «Reportes» de Pagos y se agregó el grupo «Reportes gráficos» (8 reportes con gráfico + tabla; Excel real) portado del zip del compañero. **12.ª migración** `migracion_reportes_graficos_pagos.sql` (permiso para Economía). Tras `git pull` en laptop 1: ejecutar esa migración. El resto del zip `pagos_cpl.zip` es una copia más antigua del Pagos: nada más que adoptar.

## Actualización 2026-10-19: estados de inscripción = Inscrito / Retirado / Culminado
- Reemplaza la decisión anterior (Inscrito y Cancelado). **13.ª migración** `migracion_estados_inscripcion_retirado_culminado.sql`: «C» ahora es Culminado (cuenta y certifica) y «R» Retirado (no cuenta); las canceladas pasan a Retirado. Tras `git pull` en laptop 1: ejecutarla. Del zip de Inscripciones del compañero no se tomó código: el nuestro es más completo.

## Actualización 2026-10-19 (noche): libreta 4 cerrada, empieza la versión 3
- La versión 2 del sistema ya está subida y funcionando en el servidor (libreta 4 cerrada). Las correcciones que pide el profe (versión 3) van en `archivos_pendientes_servidor_5.md`. Las 13 migraciones SQL ya están aplicadas en el servidor.

## Actualización 2026-10-21 (laptop 1): documentos por requisito, revisión en el intranet y foto de perfil
- **14.ª migración `migracion_documentos_requisito.sql`**: tras `git pull`, ejecutarla en la BD local (repetible; D:\xampp\mysql\bin\mysql.exe). Sin ella el formulario público de colegiatura muestra «La sección de documentos se está actualizando». Detalle completo y lista de archivos en la libreta 5 (sección del 21-oct).
- Qué hay: formulario público con un campo de archivo por requisito (lo arma `core/lib/RequisitosPostulante.php` desde `REQUISITO`; extranjeros: sin DNI/CUL y con los de transitorios), validación del archivo por contenido (`core/lib/SubidaSegura.php`), pestaña **Documentos** de Incorporar colegiados con aprobar / observar / adjuntar / recibido en ventanilla, bloqueo de incorporar mientras falte un requisito, foto de perfil (`core/lib/FotoPerfil.php` -> `PERSONA.per_foto`, el mismo campo y carpeta `assets/img/perfiles/` que ya lee el portal del colegiado) y enlace de reenvío del documento observado (`portal-public/servicios_tramites/colegiatura_resubir.php`, tabla `tramite_colegiatura_resubida`, correo con botón vía `ColegiaturaMailer`).
- **Hallazgo de seguridad corregido:** el formulario público guardaba cualquier archivo con su extensión en `uploads/tramites/` y esa carpeta ejecutaba scripts. Ahora el tipo se decide por contenido, el nombre es aleatorio y `SubidaSegura::prepararCarpeta()` crea un `.htaccess` que impide ejecutar scripts (también en `uploads/`).
- Datos de ejemplo en la BD local de la laptop 1: el expediente del postulante extranjero `70000012` (tc 149) con documentos en distintos estados. Para quitarlo: «Descartar» en Incorporar colegiados.
- Pendiente (decisión de Junior): carpeta privada para DNI y títulos (hoy se abren por su dirección en `uploads/tramites/`).

## Actualización 2026-10-21 (laptop 1, tarde): registro único (propuestas 1, 4 y 5)
- **Sin migración nueva.** Tras `git pull` basta con refrescar (Ctrl+F5). Detalle y lista de archivos: libreta 5 (sección «Que un dato se registre una sola vez»).
- Aceptar en Trámites un «Reporte de pago» (tipo_tramite «Reporte de pago», `tramite.deu_id` y `fp_codigo`) registra el pago con `RegistrarPagoService` desde `TramiteService::aplicarReportePago`; marca `[PAGO #n]` en `tra_comentarios` impide repetirlo. Las constancias (oficina y portal) se cobran con `CobroConstanciaService` (concepto por nombre del tipo: «adeudo» → COL-CER-NOAD, «habilidad» → COL-CON-HAPR) y exigen el permiso `colegiado_pago:register_payment`.
- `PAGO.tra_id` es el trabajador (cajero), no el trámite; estos cobros se registran con tra_id NULL y referencia `TRM-00150`.
- Toda escritura de `COLEGIADO.esthab_id` pasa por `Services\Colegiatura\HabilitacionColegiado::cambiar()` (bitácora módulo `habilitacion`, acción `cambio_estado`); `MoraService::historialHabilitacion` junta ambas bitácoras. Levantar una sanción llama a `HabilitacionAutomatica::porColegiado`. `BaseRepository` ahora tiene `conexion()` público.
- Trampa: una deuda con vencimiento pasado cuenta como «cuota vencida» para la mora aunque sea una multa o una constancia; por eso las constancias nunca quedan como deuda pendiente (se crean y se pagan en el acto).
- No se tocó la propuesta 2 (bandeja única de Solicitudes): Junior quiere ver primero una demostración. Pendientes del análisis: 3 (incorporación → cobro del derecho), 6, 7, 8, 9, 10.
