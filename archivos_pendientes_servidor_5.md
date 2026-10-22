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

