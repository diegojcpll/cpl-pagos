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

