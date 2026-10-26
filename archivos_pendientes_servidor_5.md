# Archivos pendientes de pasar al servidor del profe — LIBRETA 5 (versión 3)

Proyecto: D:\CPL_PRUEBA (repositorio; de aquí salen los zips). La copia D:\xampp\htdocs\CPL_PRUEBA es solo el espejo que sirve Apache en la laptop.

Las libretas 1 a 4 ya están corriendo en el servidor: la 4 se cerró el 2026-10-19 y con ella quedó funcionando la **versión 2** del sistema.
Esta libreta 5 recoge las **correcciones de la versión 3**, con su ruta relativa a la raíz del proyecto. Si un archivo ya figura en la lista y se
vuelve a tocar, NO se duplica la entrada. Cuando Junior confirme que ya lo pasó, se marca `[x]`.

Recordatorios para armar el zip del profe:
- Salir siempre de `D:\CPL_PRUEBA` (no de `xampp\htdocs`, que va un paso atrás y trae el `.htaccess` local).
- El `.htaccess` del servidor lleva `RewriteBase /`; el de local `RewriteBase /CPL_PRUEBA/portal-intranet/`.
- No incluir `.env` ni `uploads/`.
- El PHP del intranet en el servidor NO tiene `mbstring`: probar el código nuevo con `php -n` y cargar `mbstring_fallback.php` en todo archivo que se abra directo.
- Los zips se dejan en `C:\Users\yzgon\Downloads` (Junior los borra cuando ya los subió).

## Pendientes

### 2026-10-19 · Trámites: «Tipo de trámite» centrado como «Estado»
- El profe observó que la etiqueta del tipo de trámite (p. ej. «Colegiatura») se veía mal centrada. La regla genérica de la celda convertía la etiqueta en un bloque del ancho de la columna; ahora es una píldora que se ajusta a su texto, centrada en horizontal y vertical como la de «Estado» (el texto largo se sigue cortando con puntos suspensivos). Medido: misma altura (28 px) y centro igual al de la celda.
- [ ] portal-intranet/public/assets/css/administracion/tramites_admin.css

### 2026-10-19 · La solicitud de colegiatura va a Trámites, ya no a Mesa de partes
- El docente indicó que la solicitud de colegiatura debe atenderse en **Trámites** (antes el formulario público la creaba también en Mesa de partes y quedaba duplicada). Ahora el formulario solo crea el trámite (con su expediente y su primera etapa de seguimiento) y manda el correo de confirmación. **Trámites** pasa a hacer lo que hacía Mesa de partes con estas solicitudes: al cambiar el estado registra la etapa en el seguimiento (Trazabilidad de expedientes) y envía el correo con el texto de «solicitud de colegiatura» y su N.° de expediente (CPL-AAAA-0001). Probado: sin filas nuevas en Mesa de partes, etapas registradas y 3 correos. Las solicitudes viejas que ya estaban en Mesa de partes se quedan ahí.
- [ ] portal-public/servicios_tramites/colegiatura_formulario.php
- [ ] portal-intranet/src/Repositories/Correo/NotificacionRepository.php
- [ ] portal-intranet/src/Services/Correo/NotificadorEstadoService.php
- [ ] portal-intranet/src/Controllers/PortalWeb/GestionOperativa/TramiteController.php

### 2026-10-19 · Mesa de partes: la tabla ya no hace scroll horizontal
- La tabla hacía scroll porque reservaba un ancho mínimo grande y 8 botones de acciones en una sola línea. Se quitó la columna «Tipo persona» (sigue en el detalle y en el filtro «Tipo»), se ajustaron los anchos (mínimo 720 px) y los botones pasan a una segunda línea si la celda es angosta. Medido a 1600, 1366 y 1100 px: sin barra horizontal.
- [ ] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/mesa_partes.js
- [ ] portal-intranet/public/assets/css/portalWeb/gestion_operativa/mesa_partes.css

### 2026-10-19 · Incorporar colegiado: categoría «Ordinario» por defecto
- El combo «Categoría» de «Datos de incorporación» ya viene elegido en **Ordinario** (se busca por nombre, no por número, y se vuelve a aplicar al abrir cada postulante); se puede cambiar. Probado con un postulante de prueba.
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js

### 2026-10-19 · Datos generales del colegiado: fechas automáticas (registro y vigencia del carné)
- **Fecha de registro:** en un colegiado nuevo viene con la fecha del sistema (editable, por si se carga un colegiado antiguo); el servidor la fija si llega vacía. En un colegiado existente no se cambia si ya tiene valor; si está vacía (datos antiguos) se puede completar.
- **Vigencia del carné:** se calcula sola = registro + 2 años (Estatuto Art. 99.f; Reglamento Art. 57) y es de solo lectura (la renovación tiene su propia acción «Renovar carné»); el servidor también la calcula al crear.
- **Vencimiento de habilidad:** también automático y de solo lectura = registro + 3 meses (Art. 47: la constancia dura 3 meses desde su emisión; la primera se emite al registrar). La constancia en PDF ya calcula su propia vigencia desde la emisión.
- [ ] portal-intranet/public/assets/js/colegiatura/colegiado/informacionColegiado/datos_generales.js
- [ ] portal-intranet/public/assets/css/colegiatura/colegiado/informacionColegiado/datos_generales.css
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/InformacionColegiado/ColegiadoService.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php

### 2026-10-19 · Constancia de habilidad: renueva el vencimiento de la ficha
- Al emitir una constancia de **habilidad** (Estatuto Art. 47: dura 3 meses desde su emisión) se guarda en la ficha del colegiado emisión + 3 meses (`col_fecha_vencimiento_habilidad`), solo hacia adelante. La de no adeudo no lo toca. Sin cambios de base de datos. Probado con un colegiado de prueba (restaurado).
- [ ] core/constancia_pdf_render.php
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Constancias/GenerarConstanciasController.php
- [ ] portal-colegiado/habilidad/constancia_pdf.php

### 2026-10-19 · Habilitación automática por mora (Estatuto Art. 69)
- La regla ya existía en «Moras y multas / Recalcular habilitación» (3 cuotas vencidas = Inhabilitado, 7 = Suspendido; Licencia, Expulsado y sancionados no se tocan), pero solo se aplicaba al pulsar el botón. Ahora corre sola: (1) justo después de registrar un pago (se rehabilita en el acto al ponerse al día) y (2) una vez al día, con la primera visita a una pantalla del panel (marca en `storage/habilitacion_ultima_corrida.txt`, después de enviar la página). Cada cambio queda en la bitácora. Sin cambios de BD. Probado con un colegiado de prueba (3 cuotas vencidas → Inhabilitado; pagadas → Habilitado; datos de prueba borrados).
- [ ] portal-intranet/src/Services/Pagos/HabilitacionAutomatica.php (nuevo)
- [ ] portal-intranet/src/Services/Pagos/RegistrarPagoService.php
- [ ] portal-intranet/public/index.php

### 2026-10-21 · Colegiatura: un archivo por requisito, revisión documento por documento, foto de perfil y reenvío del documento observado
- Pedido: en el formulario público de colegiatura cada requisito tiene su propio campo de archivo (los que se colegian de forma virtual suben todo desde el portal); en el intranet, **Incorporar colegiados > Documentos** se revisa requisito por requisito (aprobar / observar) y al aprobarse las fotos se elige la **foto de perfil**, que pasa al portal del colegiado. Si un documento queda observado, el postulante recibe un correo con un enlace de un solo uso para volver a subir solo ese documento.
- **Antes de subir los archivos hay que correr `migracion_documentos_requisito.sql` en phpMyAdmin** (respaldar la BD; es repetible y aditiva: agrega 4 columnas a `REQUISITO` y crea `tramite_colegiatura_documento` y `tramite_colegiatura_resubida`; activa el requisito «Fotografía digital»; marca DNI y Certificado Único Laboral como «solo peruanos»). Sin la migración el formulario público muestra «La sección de documentos se está actualizando» en lugar de los campos.
- **Formulario público:** una casilla por requisito activo (los que enciende o apaga el personal en Colegiatura > Administrar > Requisitos); todos obligatorios, **validados también en el servidor**. Un extranjero (nacionalidad distinta de Perú) no necesita DNI ni Certificado Único Laboral y sí los de transitorios (pasaporte o carné, antecedentes policiales, expediente con 2 copias). Hasta 4 fotos y 1 fotografía digital (mínimo 300 px). Límite de 10 MB por archivo. El envío ahora va por `fetch`: si el servidor rechaza algo, el postulante **no pierde** lo que ya llenó. El expediente se sigue guardando en `rutas_pdf` y `tra_archivo_path` (Trámites y su descarga de adjuntos las siguen leyendo).
- **Intranet (Incorporar colegiados > Documentos):** una tarjeta por requisito con su estado (sin enviar, por revisar, aprobado, observado), «Aprobar», «Observar» (con motivo; envía el correo con el enlace de reenvío), «Adjuntar archivo» (por si el postulante lo entregó escaneado) y «Recibido en ventanilla» (trámite presencial: cuenta como cumplido sin archivo; hay un botón para marcar todos los que faltan). **No se puede incorporar mientras falte algún requisito** (lo exige también el servidor; los honorarios no presentan documentos). Al incorporar, el checklist del colegiado queda cumplido con lo aprobado y se le asigna la **foto de perfil** elegida (o la única fotografía digital aprobada), reducida a 800 px y sin metadatos, en `assets/img/perfiles/` (el mismo lugar y columna `PERSONA.per_foto` que ya usa el portal del colegiado: sin cambios allá). Las solicitudes antiguas (hechas antes de este cambio) se ven como «Archivos sin clasificar» y se pueden marcar como recibidas.
- **Reenvío:** `colegiatura_resubir.php?t=...` (el enlace del correo; sirve una vez, vence a los 15 días, se guarda solo su hash). El archivo anterior queda como historial y el nuevo pasa a «por revisar»; queda anotado en el seguimiento del expediente.
- **Seguridad (importante):** el formulario público anterior guardaba **cualquier archivo, con la extensión que trajera, sin revisar el tipo**, en `uploads/tramites/`, y esa carpeta no impedía ejecutar scripts (comprobado en local: un `.php` ahí se ejecutaba). Ahora el tipo se decide por el contenido (PDF/JPG/PNG), el nombre es aleatorio con extensión fija y la carpeta lleva un `.htaccess` que impide ejecutar scripts; ese `.htaccess` se crea solo (también en `uploads/`, que cubre sus subcarpetas) la primera vez que se sube algo. Funciona aunque el PHP no tenga `mbstring`, `fileinfo` ni `GD`. El formulario además dejó de mostrar errores técnicos al visitante (van al registro del servidor). Verificar en el servidor: que existan `uploads/.htaccess` y `uploads/tramites/.htaccess` después del primer envío (si no, crearlos con ese contenido a mano).
- **Pendiente para después (decisión de Junior):** los documentos personales (DNI, títulos) siguen en `uploads/tramites/` y se abren con su dirección; lo ideal sería una carpeta privada que el intranet sirva con permiso. No se hizo ahora para no romper los enlaces existentes.
- Ojo: al activar «Fotografía digital», el checklist de los colegiados ya existentes muestra un requisito más (como pasó con la declaración jurada). Si no se desea, se apaga en Administrar > Requisitos.
- [ ] migracion_documentos_requisito.sql (MIGRACIÓN DE BD, en la RAÍZ del proyecto: correrla ANTES de subir lo demás)
- [ ] core/lib/SubidaSegura.php (NUEVO)
- [ ] core/lib/RequisitosPostulante.php (NUEVO)
- [ ] core/lib/FotoPerfil.php (NUEVO)
- [ ] core/lib/ColegiaturaMailer.php (el correo admite un botón con enlace)
- [ ] assets/js/colegiatura-documentos.js (NUEVO)
- [ ] portal-public/servicios_tramites/colegiatura_formulario.php
- [ ] portal-public/servicios_tramites/colegiatura_resubir.php (NUEVO)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/DocumentoPostulanteRepository.php (NUEVO)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/DocumentoPostulanteService.php (NUEVO)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoRepository.php
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadosController.php
- [ ] portal-intranet/views/colegiatura/colegiatura/incorporacion/incorporar_colegiados.php
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js
- [ ] portal-intranet/public/assets/css/colegiatura/colegiatura/incorporar/incorporar_colegiados.css
- Prueba después de subir: (1) enviar el formulario público sin un documento: avisa cuál falta y no pierde los datos; (2) con todo: queda en Incorporar colegiados > Documentos con 11 tarjetas «por revisar»; (3) Observar uno: llega el correo con el botón y el enlace permite volver a subirlo una sola vez; (4) aprobar todo, elegir la foto en las fotos aprobadas e incorporar: el colegiado entra al portal y su foto aparece en el perfil; (5) intentar subir un `.php` en el formulario: lo rechaza.

### 2026-10-21 · Que un dato se registre una sola vez: cobro de reportes y constancias en Pagos, y un solo lugar que cambia la habilitación
- Pedido: que la secretaria no anote dos veces lo mismo. **Sin cambios de base de datos** (no hay migración nueva).
- **1) Reporte de pago del colegiado → Pagos.** Cuando el colegiado sube su voucher en «Mis pagos», se crea un trámite «Reporte de pago» enlazado a su deuda. Antes, al aceptarlo en **Trámites** solo cambiaba el estado y había que registrar el pago aparte en Pagos. Ahora **aceptar el reporte registra el pago en la deuda** (mismo registrador de Pagos: pago + detalle + saldo + habilitación automática). Se aplica lo reportado sin pasar del saldo actual; si la deuda ya se había cancelado en caja, el trámite se aprueba sin pagar otra vez; un reporte ya aplicado no se puede aceptar, observar ni rechazar de nuevo (si fue un error, se extorna en Pagos). El modal avisa de qué pago se va a registrar. Referencia del pago: `TRM-00150` (el N.º del trámite).
- **4) Constancias y certificados con su cobro.** Antes se emitían o aceptaban sin tocar Pagos (el trámite nacía con costo 0 o sin deuda), así que el cobro no salía en caja ni en los reportes. Ahora: (a) **Generar constancias** (oficina) pide la **forma de pago** y el N.º de operación (opcional) y registra el cobro en el mismo paso, con el concepto «Constancia de habilitación profesional» o «Certificado de no adeudo» según el tipo; si el colegiado pagó el año completo (Art. 48) es gratuita y no se cobra; si falla el cobro no queda ninguna constancia a medias. (b) Las que el colegiado **pide desde el portal con voucher**: al **aceptarlas en Trámites** aparece «Forma de pago del voucher» y el cobro se registra solo. El tipo «Constancia de adeudo» que crea el portal sin monto toma el monto del «Certificado de no adeudo». El comprobante (boleta/factura) se sigue emitiendo desde Pagos.
- **Permiso:** aceptar un reporte o cobrar una constancia registra un pago, así que se exige además el permiso **Pagos > Registrar pago** (`colegiado_pago:register_payment`). Quien tenga solo «Aprobar» en Trámites verá el aviso y no podrá hacerlo.
- **5) Un solo lugar que cambia la habilitación.** Sanciones, Renuncias, Traslados y la mora escribían `COLEGIADO.esthab_id` cada uno por su lado y solo la mora dejaba rastro. Ahora todos pasan por `HabilitacionColegiado::cambiar()`, que además anota cada cambio en la bitácora; el **Historial de habilitación** (Pagos > Recalcular habilitación) ya muestra también esos cambios, con una columna «Origen». Corrección real: **al levantar una sanción el colegiado ya no quedaba «Habilitado» aunque debiera cuotas**; ahora la mora decide (queda Inhabilitado o Suspendido si corresponde). Comprobado con 4 cuotas vencidas: suspensión → Suspendido → se levanta → Inhabilitado; expulsión → Expulsado → se levanta → Inhabilitado.
- [ ] portal-intranet/src/Services/Colegiatura/HabilitacionColegiado.php (NUEVO)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/CobroConstanciaService.php (NUEVO)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/GenerarConstanciaService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/Sanciones/SancionService.php
- [ ] portal-intranet/src/Services/Pagos/HabilitacionAutomatica.php
- [ ] portal-intranet/src/Services/Pagos/MoraService.php
- [ ] portal-intranet/src/Services/PortalWeb/GestionOperativa/TramiteService.php
- [ ] portal-intranet/src/Repositories/BaseRepository.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/Renuncias/RenunciaOrdenRepository.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/Sanciones/SancionRepository.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Constancias/GenerarConstanciaRepository.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionRepository.php
- [ ] portal-intranet/src/Repositories/Pagos/Colegiado/ColegiadoPagoRepository.php
- [ ] portal-intranet/src/Repositories/PortalWeb/GestionOperativa/TramiteRepository.php
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Constancias/GenerarConstanciasController.php
- [ ] portal-intranet/src/Controllers/PortalWeb/GestionOperativa/TramiteController.php
- [ ] portal-intranet/views/colegiatura/colegiatura/constancias/generar_constancias.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tramites.php
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/constancias/generar_constancias.js
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tramites.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/recalcular_habilitacion.js
- Prueba después de subir (Ctrl+F5): (1) un colegiado reporta un pago con voucher; en Trámites, «Aceptar» dice qué pago se registra; al aceptar, la deuda queda pagada y el pago aparece en Pagos del colegiado; (2) Generar constancias sin forma de pago avisa y no crea nada; con forma de pago, el cobro aparece en Pagos; (3) una solicitud de certificado del portal: «Aceptar» pide la forma de pago del voucher; (4) registrar y levantar una sanción a un colegiado con cuotas vencidas: queda Inhabilitado, y su historial muestra cada paso.

### 2026-10-21 · Incorporar colegiados > Documentos: una pestaña por requisito, con vista previa y descarga (a pedido del docente)
- La pestaña «Documentos» ya no lista tarjetas una debajo de otra (dejaba mucho espacio en blanco): ahora es como Identidad visual, con **una pestaña por requisito** a la izquierda (con su estado: aprobado, por revisar, observado, sin enviar) y, a la derecha, el **visor** del archivo (PDF o imagen dentro de la pantalla), la **lista de sus archivos con «Descargar» y «Abrir en pestaña nueva» por cada uno**, la observación y los botones Aprobar / Observar / Adjuntar / Recibido en ventanilla. Las flechas del teclado cambian de requisito; en pantallas angostas las pestañas pasan a una tira horizontal. Si hay solicitudes antiguas, aparece una pestaña «Archivos sin clasificar» solo para consultarlas.
- Los archivos se entregan por un visor del propio intranet (`/api/colegiatura/colegiatura/incorporar/documento_postulante`): exige el permiso de **ver** Incorporar colegiados, solo sirve archivos de ese expediente dentro de las carpetas de subidas y funciona aunque la carpeta pública del sitio principal esté en otro dominio. Sin cambios de base de datos.
- Archivos de esta mejora (los demás ya figuran arriba en esta libreta): **portal-intranet/routes/api.php** (ruta nueva) · `IncorporarColegiadosController.php` · `DocumentoPostulanteService.php` · `DocumentoPostulanteRepository.php` · `incorporar_colegiados.js` · `incorporar_colegiados.css`.
- [ ] portal-intranet/routes/api.php
- Prueba después de subir (Ctrl+F5): abrir un postulante > Documentos: cambiar de requisito en la lista de la izquierda, ver el PDF o la foto, descargar un archivo suelto, aprobar y volver a revisar.

- Se agregó el botón **«Descargar documentos»** (arriba de las pestañas, junto al avance): baja un ZIP con todos los archivos del postulante, una carpeta por requisito (mismos archivos de esta sección, sin archivos nuevos; en el servidor requiere la extensión ZIP de PHP, igual que Trámites).
### 2026-10-21 · Incorporar colegiados cobra el derecho de incorporación en Pagos (propuesta 3)
- Antes, al incorporar a un colegiado no se registraba ninguna deuda ni pago: el derecho se cobraba aparte. Ahora el formulario «Datos de incorporación» trae el bloque **«Registrar ahora el cobro del derecho de incorporación»** (marcado por defecto): **monto** (se sugiere lo que costó el trámite de colegiatura, hoy S/ 1000; editable), **forma de pago** y **N.º de operación** (opcional). Al aceptar se crea la deuda «Derecho de incorporación» (concepto COL-DER-INSC) y se paga en el acto: queda en Pagos del colegiado, en caja y en los reportes. El comprobante (boleta/factura) se sigue emitiendo desde Pagos.
- **Todo o nada:** el colegiado y su cobro se guardan en una sola transacción; si falla el cobro, tampoco queda incorporado. Para eso `RegistrarPagoService` ahora se une a una transacción ya abierta en vez de abrir otra.
- **Honorarios** (categoría 3): no pagan derechos (Art. 15), el bloque se oculta y nunca se cobra. Si ya se cobró antes o hay exoneración, se desmarca «Registrar ahora el cobro».
- Exige además el permiso **Pagos > Registrar pago** (`colegiado_pago:register_payment`), como el resto de cobros en el acto. Sin cambios de base de datos.
- **Pregunta abierta para el profe/secretaría:** el monto del derecho (S/ 1000) sale del tipo de trámite «Colegiatura»; el Estatuto no fija la cifra. Si cambia, se corrige en Tipo de trámites (monto de «Colegiatura») o se edita en el formulario al incorporar.
- [ ] portal-intranet/src/Services/Pagos/RegistrarPagoService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/CobroConstanciaService.php (ya listado arriba; ahora admite cualquier concepto)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php (ya listado)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoRepository.php (ya listado)
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadosController.php (ya listado)
- [ ] portal-intranet/views/colegiatura/colegiatura/incorporacion/incorporar_colegiados.php (ya listado)
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js (ya listado)
- Prueba después de subir (Ctrl+F5): incorporar a un postulante con todos los documentos aprobados: el bloque de cobro aparece con S/ 1000 y las formas de pago; sin forma de pago avisa; con forma de pago, el colegiado queda incorporado y su pago aparece en Pagos > Gestionar pagos del colegiado.

### 2026-10-21 · Las cuotas respetan a quien deja de cotizar (propuesta 6)
- **Quién recibe la cuota de un mes** (generación de cuotas mensuales y cuotas extraordinarias, que comparten la regla): no la reciben honorarios, vitalicios, trasladados, retirados ni, **desde ahora, expulsados**. Una **exoneración otorgada** cuenta desde el primer día del mes en que rige (antes se comparaba con la fecha de hoy, no con el mes de la cuota).
- **Cuotas ya generadas:** cuando alguien deja de cotizar —**renuncia aceptada, traslado completado, expulsión, exoneración otorgada o pase a Miembro Vitalicio**— sus cuotas **ordinarias sin ningún pago ni comprobante** de los meses siguientes se quitan solas (si el hecho es del 15 de junio, junio sigue siendo suyo y julio ya no). Así no quedan como deuda en «Por cobrar», ni cuentan como mora, ni estorban a futuras constancias. Nunca se toca lo ya pagado, lo pagado en parte ni las cuotas extraordinarias. Cada limpieza queda en la bitácora (`liberar_cuotas`).
- Si una exoneración se revoca o se anula una renuncia, las cuotas faltantes se vuelven a generar desde «Generación de cuotas» (que no duplica).
- **Para decidir con el profe:** el criterio de la exoneración «No tener deudas pendientes» cuenta **cualquier** deuda con saldo, incluso la cuota del mes corriente que aún no vence. Dejé la regla como estaba; si debe contar solo las vencidas, es un cambio de una línea.
- [ ] portal-intranet/src/Services/Pagos/LiberarCuotas.php (NUEVO)
- [ ] portal-intranet/src/Repositories/Pagos/CuotaAnualRepository.php
- [ ] portal-intranet/src/Services/Pagos/CuotaAnualService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/Renuncias/RenunciaOrdenService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/Sanciones/SancionService.php (ya listado)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiado/MiembrosVitalicios/MiembroVitalicioService.php
- Sin cambios de base de datos. Prueba: aceptar una renuncia a alguien con cuotas de meses futuros: esas cuotas desaparecen de su deuda; en Generación de cuotas, un expulsado ya no entra en «faltan».

- **Exoneración, criterio «no adeudo» (Art. 78.b):** ahora cuenta solo deudas **vencidas** o sin fecha de vencimiento; la cuota del mes que aún no vence ya no bloquea la exoneración (decisión recomendada; confirmar con el profe el texto del Art. 78.b). Archivos: `portal-intranet/src/Repositories/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaRepository.php`, `portal-intranet/public/assets/js/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.js` (el servicio ya figura arriba).
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaRepository.php
- [ ] portal-intranet/public/assets/js/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.js
### 2026-10-21 · Certificados de cursos y eventos automáticos (propuesta 7)
- Antes había que marcar la asistencia, registrar el pago y luego pulsar «Emitir» (o «Emitir todos») por cada curso. Ahora **el certificado se emite solo** cuando se cumple lo que ya exigía el sistema: **asistió, el curso ya terminó y la inscripción está pagada** (gratis también cuenta). Las reglas son las mismas de antes; solo se vuelven a intentar en los momentos en que algo cambia:
  - **Al marcar la asistencia** (una o «marcar a todos»): el mensaje avisa cuántos certificados se emitieron.
  - **Al registrar un pago** (en Pagos del colegiado o de eventos) que deja pagada la inscripción de alguien que ya asistió.
  - **Una vez al día**, con la primera visita al panel: certifica a quienes ya cumplían y solo esperaban a que el curso terminara (sin esto, un curso que termina mañana no certificaría a nadie).
- Los emitidos por el sistema figuran con «emitido por: Automático». Los botones «Emitir» y «Emitir todos» siguen disponibles. Sin cambios de base de datos.
- Se crea un archivo de control `storage/certificados_ultima_corrida.txt` (como el de la habilitación); no hay que subirlo.
- [ ] portal-intranet/src/Services/Eventos/Eventos/CertificadoAutomatico.php (NUEVO)
- [ ] portal-intranet/src/Services/Eventos/Eventos/AsistenciaEventoService.php
- [ ] portal-intranet/src/Services/Pagos/RegistrarPagoService.php (ya listado)
- [ ] portal-intranet/public/index.php
- Prueba después de subir: en un curso terminado, marcar asistencia a alguien con el pago al día: el certificado aparece con el código; y si falta el pago, aparece al registrarlo.

### 2026-10-21 · Datos personales: validación y constancia de quién cambió qué (propuesta 8)
- **Portal del colegiado > Perfil:** el servidor ahora valida lo que se guarda (correo con formato válido, celular y teléfono solo números de 6 a 20 caracteres, longitudes, estado civil permitido) y responde con un mensaje claro en vez de guardar cualquier cosa. La **foto** se verifica por su contenido (un archivo falso con extensión .jpg se rechaza), se reduce a 800 px, se guarda como JPG sin metadatos (EXIF) y la foto anterior se borra para no acumular archivos.
- **Constancia de cambios:** cada dato personal que cambia (correo, celular, teléfono, dirección, estado civil, contacto de emergencia, foto, y nombres/documento cuando los edita el personal) queda en la bitácora con el valor anterior y el nuevo, quién lo hizo y desde dónde: *Portal del colegiado*, *Pagos > Personas* o *Usuarios*. Guardar sin cambiar nada no anota nada.
- **Dónde se ve:** en el intranet, **Colegiado > Expediente del colegiado**, nueva pestaña **«Cambios de datos»**.
- Los datos personales viven en una sola tabla (PERSONA) que escriben varias pantallas, así que no hay «datos distintos en dos sitios»; lo que faltaba era saber quién los cambió. No se pide aprobación: lo editable por el colegiado es dato de contacto, no identidad (el nombre y el DNI no se pueden cambiar desde su portal). Sin cambios de base de datos (usa la bitácora de Pagos).
- [ ] core/lib/CambiosPersona.php (NUEVO)
- [ ] portal-colegiado/perfil/procesar_perfil.php
- [ ] portal-intranet/src/Repositories/Pagos/Administrar/PersonaRepository.php
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/UsuarioRepository.php
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/ExpedienteColegiado/ExpedienteRepository.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/ExpedienteColegiado/ExpedienteService.php
- [ ] portal-intranet/views/colegiatura/colegiatura/expedienteColegiado/expediente.php
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/expedienteColegiado/expediente.js
- Prueba después de subir (Ctrl+F5): un colegiado cambia su correo en su perfil (uno inválido es rechazado); en el intranet, Expediente del colegiado > «Cambios de datos» muestra el antes y el después.

### 2026-10-21 · Avisos por correo en todos los módulos y aviso de seguridad al cambiar el correo (propuesta 9)
- Ya existían los correos por cambio de estado de **trámites, tickets, Mesa de Partes y colegiatura**. Ahora, con el mismo diseño y la misma cola de correo, el Colegio también avisa:
  - **Pago registrado:** al registrar un pago (en Pagos, en caja o al incorporar), el colegiado recibe un comprobante simple por correo (monto, deudas cubiertas, lo que queda pendiente, forma de pago y referencia). No reemplaza al comprobante SUNAT. Solo se envía si el pago sigue vigente (no si se extornó o se revirtió). Al aceptar un voucher o una constancia del portal **no se duplica**: ya recibe el correo de «trámite aceptado».
  - **Constancia lista:** al emitirla en oficina («Documento listo: …»).
  - **Pagos por vencer:** una vez al día se avisa a cada colegiado con pagos que vencen en los próximos 3 días, **una sola vez por deuda** (no a honorarios, retirados, trasladados ni expulsados). Corre con la primera visita al panel de cada día y, si el hosting tiene cron, también con `core/procesar_correos.php`.
  - **Cambio de correo (seguridad):** al cambiar el correo de una persona —desde su portal, Pagos > Personas o Usuarios— se avisa al correo **anterior**, con el nuevo enmascarado (`o******@example.com`), para que reaccione si no fue ella. Si el correo anterior estaba vacío o no cambió, no se envía nada.
- Los envíos salen al terminar la petición, para no hacer esperar a quien usa la pantalla. Si el SMTP no está configurado, quedan en `storage/mail/` como siempre (modo prueba). Sin cambios de base de datos; se crea `storage/recordatorios_ultima_corrida.txt` (no subir).
- **Cron recomendado en el hosting** (cada 15 minutos o a diario): `php /ruta/al/proyecto/core/procesar_correos.php` (reintenta fallidos y envía los recordatorios del día).
- [ ] core/lib/AvisosCorreo.php (NUEVO)
- [ ] core/lib/ColegiaturaMailer.php (nuevo método `aviso`)
- [ ] core/lib/CambiosPersona.php (ya listado; ahora avisa del cambio de correo)
- [ ] core/procesar_correos.php
- [ ] portal-intranet/src/Services/Pagos/RegistrarPagoService.php (ya listado)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/CobroConstanciaService.php (ya listado)
- [ ] portal-intranet/src/Services/PortalWeb/GestionOperativa/TramiteService.php (ya listado)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/GenerarConstanciaService.php (ya listado)
- [ ] portal-intranet/public/index.php (ya listado)
- Prueba después de subir (con el SMTP configurado): registrar un pago a un colegiado con correo: le llega el aviso; cambiar el correo de un colegiado de prueba: llega el aviso al anterior.

### 2026-10-21 · Una sola persona en todo el sistema (propuesta 10)
- **Traslados de adscripción:** el traslado guardaba su propia copia del nombre, documento, correo y celular del colegiado, que quedaba desactualizada si luego cambiaban. Ahora, mientras el traslado esté enlazado a un colegiado, **lo que se muestra sale de PERSONA** (la copia solo se usa si la persona todavía no existe).
- **Traslado entrante de alguien que ya está en el sistema** (por ejemplo registrado en Pagos como deudor o inscrito a un evento): antes se bloqueaba con «ya existe una persona con ese documento; revisa manualmente». Ahora **se reutiliza esa persona** (igual que en Incorporar colegiados) y se le crea su registro de colegiado; solo se rechaza si esa persona **ya es colegiada**.
- **Mesa de Partes:** el detalle de cada solicitud tiene un campo nuevo **«Condición en el Colegio»**: si el documento de quien escribe coincide con un colegiado, muestra «Colegiado N.° … · Habilitado/Inhabilitado»; así no hay que buscarlo a mano.
- **Exoneraciones:** no repetían datos del colegiado (solo guardan los del representante, que es otra persona); no necesitaron cambio.
- Sin cambios de base de datos.
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionRepository.php (ya listado)
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionService.php (ya listado)
- [ ] portal-intranet/src/Repositories/PortalWeb/GestionOperativa/MesaPartesRepository.php
- [ ] portal-intranet/src/Services/PortalWeb/GestionOperativa/MesaPartesService.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/mesa_partes.js
- Prueba después de subir (Ctrl+F5): abrir el detalle de una solicitud de Mesa de Partes de un colegiado: aparece «Colegiado N.° …»; completar un traslado entrante de una persona ya registrada en Pagos: ya no se bloquea.

### 2026-10-23 · Pagos: cambios del docente (cuotas automáticas, pago adelantado, voucher, menú)
- **BD primero:** respaldo + ejecutar `migracion_pagos_voucher.sql` en phpMyAdmin (agrega `PAGO.pago_voucher`, repetible). Sin ella todo funciona salvo adjuntar el voucher.
- **Cuotas automáticas:** la cuota ordinaria del mes vigente se genera sola para todos los que cotizan (primera visita del día al panel; el día 1 nace la del mes nuevo) y al incorporar un colegiado (en su transacción). «Generación de cuotas por año» se rehízo como «Generación de cuotas»: estado de cada mes y un botón «Generar cuotas faltantes de todos» (ya no se genera mes por mes ni uno por uno). Quien ya tiene la cuota (p. ej. pagada por adelantado) no se duplica.
- **Pago adelantado:** en Registrar pago, para colegiados, «Pagar por adelantado» (1 a 12 meses): crea y paga las cuotas de los meses siguientes al vigente. Las cuotas de meses futuros sin pagar no se muestran como deuda (Registrar deuda / Registrar pago).
- **Registrar pago:** «Registrado por» es siempre el usuario con la sesión abierta (se enlaza al trabajador por documento o por nombre; si no existe, se crea); voucher opcional (PDF/JPG/PNG, 5 MB) guardado en `uploads/vouchers/` y visible desde el estado de cuenta. Filtro «Tipo» (Todos / Colegiados / Externos) en Registrar deuda y Registrar pago.
- **Menú Pagos:** se ocultó «Gestionar pagos del colegiado» (código intacto), además de «Comprobantes» y «Moras y multas». «Reportes gráficos» pasa a llamarse «Reportes» y «Moras y multas» es ahora el reporte 9.
- [ ] migracion_pagos_voucher.sql (NUEVO; se ejecuta en phpMyAdmin, no se sube)
- [ ] portal-intranet/src/Services/Pagos/CuotasAutomaticas.php (NUEVO)
- [ ] portal-intranet/src/Services/Pagos/TrabajadorActual.php (NUEVO)
- [ ] portal-intranet/src/Services/Pagos/CuotaAnualService.php
- [ ] portal-intranet/src/Services/Pagos/RegistrarPagoService.php (ya listado)
- [ ] portal-intranet/src/Services/Pagos/ReporteGraficoService.php
- [ ] portal-intranet/src/Services/Pagos/Colegiado/GestionPagosColegiadoService.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php (ya listado)
- [ ] portal-intranet/src/Repositories/Pagos/CuotaAnualRepository.php
- [ ] portal-intranet/src/Repositories/Pagos/DeudaRepository.php
- [ ] portal-intranet/src/Repositories/Pagos/DeudorRepository.php
- [ ] portal-intranet/src/Repositories/Pagos/PagoRepository.php
- [ ] portal-intranet/src/Dto/Pagos/PagoDto.php
- [ ] portal-intranet/src/Controllers/Pagos/Colegiado/ColegiadoPagoController.php
- [ ] portal-intranet/src/Controllers/Pagos/Colegiado/CuotaAnualController.php
- [ ] portal-intranet/src/Controllers/Pagos/ReporteGraficoController.php
- [ ] portal-intranet/public/index.php (ya listado)
- [ ] portal-intranet/views/layout/admin_menu.php
- [ ] portal-intranet/views/layout/admin_head.php
- [ ] portal-intranet/views/layout/admin_sidebar.php
- [ ] portal-intranet/views/pagos/colegiado/cuotas_anio.php
- [ ] portal-intranet/views/pagos/colegiado/registrar_deuda.php
- [ ] portal-intranet/views/pagos/colegiado/registrar_pago.php
- [ ] portal-intranet/views/pagos/reportes_graficos.php
- [ ] portal-intranet/public/assets/js/pagos/colegiado/cuotas_anio.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/registrar_deuda.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/registrar_pago.js
- [ ] portal-intranet/public/assets/js/pagos/reportes_graficos.js
- [ ] portal-intranet/public/assets/css/pagos/colegiado/pagos_deudores.css
- Prueba después de subir (Ctrl+F5): entrar al panel (genera la cuota del mes), abrir Generación de cuotas; Registrar pago a un colegiado con «1 mes» por adelantado y un voucher; ver el voucher en el estado de cuenta.
- **Vencimiento y mora automáticos:** toda cuota nueva vence el último día de su mes; el cron diario (`core/procesar_correos.php`, ya programado en cPanel) crea la cuota del mes el día 1 y recalcula la habilitación por mora. Además, la multa por mora se genera sola **una vez por caída en mora** (solo al pasar de Habilitado a Inhabilitado/Suspendido; no se repite mientras siga en mora).
- [ ] core/procesar_correos.php (ya listado)
- [ ] portal-intranet/src/Services/Pagos/MoraService.php
- [ ] CONFIGURACION_CORREO.md (solo documentación)
- **Fecha de nacimiento obligatoria** al agregar una persona (Pagos > Personas y «Nuevo deudor externo» de Registrar deuda); no se pide a las personas jurídicas. Usa la columna que ya existe (`PERSONA.per_fecha_nacimiento`): **sin cambios de base de datos**.
- [ ] portal-intranet/src/Validators/Pagos/Administrar/PersonaValidator.php
- [ ] portal-intranet/src/Services/Pagos/Administrar/PersonaService.php
- [ ] portal-intranet/src/Repositories/Pagos/Administrar/PersonaRepository.php
- [ ] portal-intranet/src/Dto/Pagos/Administrar/PersonaDto.php
- [ ] portal-intranet/views/pagos/administrar/personas.php
- [ ] portal-intranet/public/assets/js/pagos/administrar/persona.js
- [ ] portal-intranet/views/pagos/colegiado/registrar_deuda.php (ya listado)
- [ ] portal-intranet/public/assets/js/pagos/colegiado/registrar_deuda.js (ya listado)
- **Registrar deuda > Nueva deuda:** el modal es más ancho y, al elegir «Cuota ordinaria» para un colegiado, aparece «Cuota del mes» (mes vigente + 24 meses; los ya generados salen deshabilitados) para generar a mano la cuota de ese mes (adelantar cuotas). Vence el último día de ese mes. Sin cambios de BD.
- [ ] portal-intranet/src/Repositories/Pagos/CatalogoRepository.php
- [ ] portal-intranet/src/Services/Pagos/CuotaAnualService.php (ya listado)
- [ ] portal-intranet/src/Services/Pagos/Colegiado/GestionPagosColegiadoService.php (ya listado)
- [ ] portal-intranet/src/Controllers/Pagos/Colegiado/ColegiadoPagoController.php (ya listado)
- [ ] portal-intranet/views/pagos/colegiado/registrar_deuda.php (ya listado)
- [ ] portal-intranet/public/assets/js/pagos/colegiado/registrar_deuda.js (ya listado)
- **Tablas de Pagos sin «S/» en las cifras:** el símbolo pasó al encabezado de la columna («Saldo pendiente (S/)»). Registrar deuda, Registrar pago (y su estado de cuenta), Gestionar pagos de eventos, Cierre de caja, Comprobantes, Moras y multas, Gestionar pagos del colegiado y los Reportes.
- [ ] portal-intranet/public/assets/js/pagos/colegiado/colegiado_pago.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/comprobante_pago.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/cierre_caja.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/moras_multas.js
- [ ] portal-intranet/public/assets/js/pagos/eventos/gestionar_pagos_eventos.js
- [ ] portal-intranet/views/pagos/colegiado/colegiados.php
- [ ] portal-intranet/views/pagos/colegiado/comprobantes.php
- [ ] portal-intranet/views/pagos/colegiado/cierre_caja.php
- [ ] portal-intranet/views/pagos/colegiado/moras_multas.php
- [ ] portal-intranet/views/pagos/eventos/gestionar_pagos_eventos.php
- (registrar_deuda/registrar_pago .php/.js y reportes_graficos.js ya figuran arriba)
