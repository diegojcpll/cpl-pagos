# Archivos pendientes de pasar al servidor del profe — LIBRETA 4

> **LIBRETA CERRADA el 2026-10-19.** Todo lo de esta libreta (217 entradas, hasta las 13 migraciones SQL, Pagos, Inscripciones, correos, login, Reportes gráficos y los arreglos del servidor) ya está subido y funcionando en el servidor: la versión 2 del sistema. Lo nuevo (versión 3) va en `archivos_pendientes_servidor_5.md`.

Proyecto: D:\CPL_PRUEBA (repositorio; de aquí salen los zips). La copia D:\xampp\htdocs\CPL_PRUEBA es solo el espejo que sirve Apache en la laptop.

Las libretas 1, 2 y 3 (`archivos_pendientes_servidor.md`, `_2.md` y `_3.md`) ya están corriendo en el servidor: la 3 se cerró el
2026-10-13 con el zip `portal-intranet_2026-10-13.zip`. Esta libreta 4 recoge solo lo que se modifique DESPUÉS, con su ruta relativa a la
raíz del proyecto. Si un archivo ya figura en la lista y se vuelve a tocar, NO se duplica la entrada. Cuando Junior confirme que ya lo
pasó, se marca `[x]`.

Recordatorios para armar el zip del profe:
- Salir siempre de `D:\CPL_PRUEBA` (no de `xampp\htdocs`, que va un paso atrás y trae el `.htaccess` local).
- El `.htaccess` del servidor lleva `RewriteBase /`; el de local `RewriteBase /CPL_PRUEBA/portal-intranet/`.
- No incluir `.env` ni `uploads/`.

## Pendientes


### Tarjetas de Convenios y Reconocimientos: un solo componente con su CSS en una hoja compartida (2026-10-13)

Pedido: uniformizar la estética de las tarjetas (sin cambiar redirecciones). Antes cada tarjeta imprimía su propio `<style>` con un nombre de clase aleatorio (`uniqid()`), por lo que un cambio no se reflejaba en las demás y el CSS no aparecía en ningún archivo; además la página de Convenios usaba otro componente (`card-principal3`) con otro aspecto.

Qué cambia: (1) el estilo de la tarjeta vive en `assets/css/card-principal.css` (clases fijas + variables CSS en el `<article>`); `card-principal2.php` ya no imprime `<style>` y enlaza esa hoja una sola vez por página. En el inicio se verificó que las medidas quedan iguales a las de antes (390 px de tarjeta, 200 px de imagen, `contain`, fondo difuminado). (2) La página de Convenios interinstitucionales usa ahora el mismo componente y los mismos valores que el inicio (borde gris, imagen completa con fondo difuminado, título sin mayúsculas forzadas), y su CSS se reescribió y simplificó: solo la rejilla (4/3/2/1 columnas) y la vista de lista. Vista cuadrícula, lista y móvil comprobadas. Sin cambios de BD ni de enlaces/redirecciones. Ctrl+F5 tras subirlo.

- [x] assets/css/card-principal.css (ARCHIVO NUEVO)
- [x] includes/public/components/card-principal2.php
- [x] portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php
- [x] portal-public/comunidad_formacion/OportunidadesBeneficios/css/conveniosInstitucionales.css

### Tarjetas: fondo liso cuando la imagen es un logo de fondo blanco (2026-10-13)

Pedido del profe: el difuminado le gusta, pero con imágenes de fondo blanco (logos como UCV o ANP) se veía raro (manchas rojas/azules a los lados del rectángulo blanco). Ahora un pequeño script mira el borde de la imagen: si es blanco o de un solo color (o un PNG transparente), el fondo de la caja se rellena liso con ese color y el logo se funde con la tarjeta; si es una foto, se conserva el difuminado. Si el navegador no puede leer la imagen, no hace nada y queda el difuminado de siempre. Probado con logo sobre blanco, foto, fondo de color liso y PNG transparente (y con el logo del CPL que toca el borde). Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] assets/js/card-principal.js (ARCHIVO NUEVO)
- [x] assets/css/card-principal.css (se une al cambio anotado arriba)
- [x] includes/public/components/card-principal2.php (se une al cambio anotado arriba)

### Detalle de Reconocimientos: la misma imagen ya no sale en el panel y en la galería (2026-10-13)

Caso visto: la foto principal (campo «Foto del colegiado») y un adjunto eran la MISMA imagen subida dos veces (nombres con distinta marca de hora: `…_221530_Logo.png` y `…_221303_Logo.png`), y la regla de no repetir comparaba rutas exactas, así que aparecía dos veces. Ahora también se reconoce por el nombre original (sin la marca de hora) y se omite de la galería. Además, en un Reconocimiento sin foto del colegiado, la imagen marcada con la estrella pasa a ser la principal (antes se tomaba la primera). Convenios no cambia. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une al cambio ya anotado en la libreta 3)
(Ajuste al cambio anterior de nota_reconocimiento.php, mismo archivo: en un convenio sin portada, que usa el logo del CPL por defecto, no se compara por nombre, para no ocultar un adjunto que se llame igual que el logo. Con portada elegida, el mismo adjunto subido dos veces tampoco se repite en la galería del convenio.)

### Página de inicio > Convenios: la vista previa muestra la portada elegida (2026-10-13)

La vista previa de Convenios en el intranet tomaba, de TODOS los adjuntos de cada convenio, la imagen de ruta alfabéticamente mayor (`MAX(med_ruta)`), así que no coincidía con lo que muestra el portal público (la imagen marcada con la estrella; sin portada, el logo del CPL). Ahora la consulta usa solo la portada marcada (si la migración de portada aún no se corrió, la primera imagen, como antes) y, si no hay portada, la vista previa muestra el logo del CPL, igual que el portal. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/src/Repositories/PortalWeb/Configuracion/PaginaInicioRepository.php
- [x] portal-intranet/public/assets/js/portalWeb/configuracion/pagina_inicio_secciones.js
(Ajuste al mismo archivo `pagina_inicio_secciones.js` de la nota anterior: también los Reconocimientos sin foto, o cuyo archivo no carga, muestran el logo del CPL en la vista previa, como el portal público; antes quedaba un ícono genérico.)
(Otro ajuste a la misma vista previa: la miniatura de Reconocimientos recortaba la imagen —`object-fit: cover`— y un logo o una foto vertical se veían desbordados; ahora usa `contain`, igual que el portal público y que Convenios.)
- [x] portal-intranet/public/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css (se une a los cambios anotados arriba)

### Detalle (convenio/reconocimiento): el logo de la imagen principal mantiene su encuadre (2026-10-15)

Pedido del profe: en el panel «Información» del detalle la imagen principal se agrandaba y se recortaba (`object-fit: cover` en un cuadro cuadrado; en el logo de la ANP quedaba cortado «UTCUBAMBA»). Ahora el cuadro usa `contain` con un margen interno y fondo blanco: el logo o la foto se ven completos y sin deformarse. Solo CSS. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une a los cambios anotados arriba)

(Ajuste, mismos archivos de las tarjetas: la descripción de la tarjeta —«El Colegio de Periodistas de Lambayeque y la ANP Utcubamba…»— queda centrada, igual que el título; en la vista de lista de Convenios se mantiene a la izquierda. Solo CSS.)

(Ajuste al detalle, mismos archivos: la imagen principal del panel «Información» ahora va en un cuadro con la propia imagen difuminada de fondo —como las tarjetas— o fondo liso si es un logo blanco, en vez de franjas blancas a los lados de una foto vertical. `nota_reconocimiento.php` carga además `assets/js/card-principal.js`, que ya está en la lista. Solo CSS/JS. Sin cambios de BD.)

### Botón «Administrador» del portal público lleva al intranet nuevo (2026-10-15)

Antes el botón (barra superior, escritorio y móvil) apuntaba al `portal-admin/dashboard.php` antiguo del dominio principal. Ahora lleva al intranet: en el servidor a `https://intranet.<dominio>/` (se arma solo a partir del dominio con que se entra: `cpplambayeque.pe` o `www.cpplambayeque.pe` → `https://intranet.cpplambayeque.pe`) y en local a `/CPL_PRUEBA/portal-intranet/`. Si el `.env` del servidor declara `INTRANET_URL=https://...`, manda ese valor. Sin cambios de BD ni de `.env` (no hace falta tocarlo). El `portal-admin/` antiguo no se borra: sigue accesible por su dirección directa. Ctrl+F5 tras subirlo.

- [x] config/basePath.php (carpeta `config/` de la RAÍZ del proyecto, no de portal-intranet; solo cambia el cálculo por defecto de `INTRANET_URL`)
- [x] includes/public/header.php (se une al cambio anotado arriba: es la misma barra superior del portal público)

### Ambientes: botones de los modales Nuevo/Editar estandarizados (2026-10-15)

Los dos modales de Ambientes eran los únicos de Portal web que usaban los botones antiguos del portal público (`renderBotonSecundario/Principal`): «Cancelar» gris sin ícono y «Guardar Cambios» con un ícono de disquete (el de «Nuevo» decía «✓ Aceptar» como texto). Ahora llevan los del resto del sistema: «✕ Cancelar» (secundario) y «✓ Aceptar» (primario), manteniendo los mismos `id`, así que el JS no cambia. Revisado el resto de Portal web: Contenido, Configuración y Gestión operativa ya usan ese patrón; quedan a propósito con su texto propio los botones de pantalla (Identidad visual, Datos generales, Permisos) y los modales «Gestionar» de Tickets y Mesa de partes, cuyo botón cambia según la acción (convención de la libreta anterior). Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/views/portalWeb/configuracion/ambiente.php

### Modales: el fondo difuminado es el mismo en todo Portal web (2026-10-15)

El oscurecido con desenfoque que se ve al abrir un modal estaba solo en algunas pantallas: Ambientes (Nuevo/Editar), Página de inicio (banner y acceso rápido), Etiquetas (2 modales), Agenda (fecha, eliminar y subir archivos) y Nueva publicación (subir archivos y valor institucional) tenían un fondo negro plano sin desenfoque. Se creó la clase `modal-overlay-blur` en `admin.css` (la hoja que se carga siempre; mismo `rgba(15,23,42,.58)` + `blur(2px)` de los modales estándar `maintenance-modal`) y se agregó a esos 9 overlays. Cargos, Bolsa laboral y el resto ya lo tenían. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/css/shared/admin.css
- [x] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php
- [x] portal-intranet/views/portalWeb/configuracion/etiquetas.php
- [x] portal-intranet/views/portalWeb/contenido/agenda.php
- [x] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php
- [x] portal-intranet/views/portalWeb/configuracion/ambiente.php (se une al cambio anotado arriba)

### Textos con solo la inicial en mayúscula (2026-10-15)

Títulos y etiquetas de Portal web y otras pantallas del intranet que estaban en «Title Case» pasan a oración: «Nueva oferta laboral», «Editar oferta laboral», «Nuevo ambiente», «Precio base», «Crear curso o evento», «Seleccionar ambiente», «Datos del colegiado», «Estado civil», «Detalle del ticket», «Detalle de mesa de partes», «Horario de atención», «Galería de decanos», etc. No se tocaron valores guardados en BD (tipos de contenido, estados, cargos) ni nombres propios. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/js/eventos/asamblea/asistencias_asamblea.js
- [x] portal-intranet/public/assets/js/portalWeb/configuracion/ambiente.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/bolsa_laboral.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js
- [x] portal-intranet/views/colegiatura/colegiado/MiembrosVitalicios/miembros_vitalicios.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/requisitos.php
- [x] portal-intranet/views/colegiatura/colegiatura/incorporacion/trazabilidad_expedientes.php
- [x] portal-intranet/views/eventos/asamblea/asistencias_asamblea.php
- [x] portal-intranet/views/inicio.php
- [x] portal-intranet/views/portalWeb/configuracion/ambiente.php
- [x] portal-intranet/views/portalWeb/configuracion/cargos.php
- [x] portal-intranet/views/portalWeb/configuracion/datos_generales_colegio.php
- [x] portal-intranet/views/portalWeb/configuracion/identidad_visual.php
- [x] portal-intranet/views/portalWeb/contenido/agenda.php
- [x] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php
- [x] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/tickets.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/tramites.php

### Sesiones: carpeta de respaldo si la de PHP no existe (2026-10-15)

En el servidor, tras cambiar a PHP 8.2 (alt-php82), `session_start()` mostraba «open(/var/cpanel/php/sessions/alt-php82/…) failed: No such file or directory» en `config/basePath.php` y la sesión no se guardaba. Ahora, antes de iniciar la sesión, se comprueba que la carpeta de sesiones exista y sea escribible; si no, se usa `storage/sessions` (con `.htaccess` «Require all denied», se crea sola) o, en último caso, la carpeta temporal del sistema. Si la de PHP es válida no cambia nada. Sin cambios de BD. Nota: la causa real es de cPanel (falta la carpeta de la versión); esto es solo la protección.

- [x] config/basePath.php (se une al cambio de INTRANET_URL anotado arriba)

### Colegiatura alineada al Estatuto 2024 (2026-10-15)

Revisión de Colegiatura contra el Estatuto/Reglamento (con el cuaderno de NotebookLM y el PDF). Cambios:

- **BD (ejecutar `migracion_estatuto_colegiatura.sql` ANTES de subir los archivos; es repetible):** `REQUISITO.req_cat_id` (a qué categoría aplica), 4 fotos en vez de 5 (Art. 13.f), se activan «Ficha de inscripción» y «Formato de firma digital», nuevo «Declaración jurada» (Art. 13.b), requisitos de transitorios (pasaporte/carné, expediente con 2 copias, antecedentes policiales: Art. 14), `SANCION.sanc_fecha_hecho`, y `CONFIG_MORA` (multa S/ 82.50 = 1.5 % UIT, suspensión desde la 7.ª cuota, límite 24 cuotas). Solo toca valores que seguían en el default anterior.
- **Requisitos por categoría:** el checklist de cada colegiado muestra solo los que le aplican (ordinario/transitorio); «Aplica a» en Administrar requisitos; totales por colegiado.
- **Sanciones:** suspensión mínimo 6 meses y máximo 2 años (4 si es reincidente) (Art. 88.b); nueva «Fecha de los hechos» obligatoria al registrar, prescripción a los 2 años (Art. 89).
- **Mora:** multa 1.5 % UIT y suspensión con «más de 6» cuotas (Reglamento Art. 70); a las 24 cuotas (2 años sin cotizar) se marca «pierde la condición» (Art. 24.b).
- **Constancias:** el certificado de habilidad vence a los 3 meses de la emisión (Art. 47) y no se emite si hay cuotas vencidas (Art. 45).
- **Incorporación:** el carné nace con vigencia de 2 años (`col_fecha_vigencia`, Art. 99.f). Los colegiados existentes quedan sin dato (no hay forma de saber cuándo se emitió su carné).
- **Portal público:** el texto de requisitos del formulario de colegiatura menciona las 4 fotos, la declaración jurada, la ficha y la firma digital.

- [x] core/constancia_pdf_render.php
- [x] portal-intranet/public/assets/js/colegiatura/colegiado/sanciones/sanciones.js
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/administrar/requisitos.js
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/requisitos/establecer_requisitos.js
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/requisitos/ver_requisitos.js
- [x] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Administrar/RequisitoController.php
- [x] portal-intranet/src/Dto/Colegiatura/Colegiatura/Administrar/RequisitoDto.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/Sanciones/SancionRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Administrar/RequisitoRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Constancias/GenerarConstanciaRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/ExpedienteColegiado/ExpedienteRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/RequisitoColegiadoRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/VerRequisitosRepository.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/Sanciones/SancionService.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Administrar/RequisitoService.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Constancias/GenerarConstanciaService.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Requisitos/RequisitoColegiadoService.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Requisitos/VerRequisitosService.php
- [x] portal-intranet/src/Services/Pagos/MoraService.php
- [x] portal-intranet/views/colegiatura/colegiado/sanciones/sanciones.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/requisitos.php
- [x] portal-public/servicios_tramites/colegiatura_formulario.php
- [x] migracion_estatuto_colegiatura.sql

### Incorporar colegiados: al aceptar vuelve a la lista de postulantes (2026-10-17)

Al pulsar «Aceptar» la incorporación se guardaba bien, pero la pantalla se quedaba en el formulario: `cerrarVistaIncorporar()` no cierra mientras el botón siga deshabilitado («Guardando…») y el botón solo se soltaba después, en el `finally`. Ahora se suelta antes de cerrar, así vuelve a la tabla (ya sin ese postulante) y muestra el aviso con el número de colegiatura. Además, cuando el servidor rechaza la incorporación (p. ej. «Ya existe una persona registrada con ese mismo documento»), el mensaje real ya no lo tapa el genérico «Revisa los campos señalados» y sale en un cuadro del sistema (`cplAvisar`, variante peligro) y ya no se repite en el banner del formulario; los errores de un campo concreto se ven solo junto al campo (ya no hay banner genérico «Revisa los campos señalados»; el foco pasa al primer campo con error). Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js

### Incorporar colegiados: «Descartar solicitud» (2026-10-17)

Una solicitud pendiente que no se puede o no se quiere incorporar (p. ej. el documento ya existe como persona, duplicada, de prueba) se quedaba para siempre en la lista. Ahora cada fila tiene un botón de papelera (rojo) → cuadro de confirmación → acción `descartar` de la API: deja el trámite general como «Rechazados» con un comentario y **conserva** el expediente (`TRAMITE_COLEGIATURA`), porque Portal web > Trámites toma de ahí el nombre y el documento del solicitante (si se borrara, el trámite rechazado saldría como «Postulante Público» sin documento). La lista de postulantes ahora excluye los trámites Rechazados (también los rechazados desde Trámites). Solo si el expediente no tiene trámite vinculado se elimina (con sus etapas). No toca los archivos subidos. No se puede descartar a quien ya fue incorporado (409). Usa el mismo permiso que incorporar (`incorporar_colegiados` / create); no hay permiso nuevo ni cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadosController.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php (se une al cambio anotado arriba)
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoRepository.php (se une al cambio anotado arriba)
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/incorporacion/incorporar_colegiados.js (se une al cambio anotado arriba)

### Honorarios: sin checklist de requisitos ni evaluación de mora (2026-10-17)

Estatuto Art. 15: el miembro honorario es una distinción honorífica (no se incorpora por expediente, no cotiza, no habilita para ejercer). Por eso los colegiados de categoría 3 (Honorario) ya no aparecen en «Establecer requisitos» ni «Ver requisitos», su expediente no lista requisitos, no se les puede marcar requisitos (422) y la pantalla de mora no los evalúa (antes «Recalcular todos» los habría pasado a Habilitado). Los vitalicios (que fueron ordinarios) conservan su checklist. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/RequisitoColegiadoRepository.php (se une al cambio de Estatuto)
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/VerRequisitosRepository.php (se une al cambio de Estatuto)
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/ExpedienteColegiado/ExpedienteRepository.php (se une al cambio de Estatuto)
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Requisitos/RequisitoColegiadoService.php (se une al cambio de Estatuto)
- [x] portal-intranet/src/Repositories/Pagos/Colegiado/ColegiadoPagoRepository.php

### Datos del colegiado: la categoría Honorario oculta N° de registro, vencimiento y estado de habilitación (2026-10-17)

Al elegir «Honorario» en el formulario de colegiado se ocultan (y se vacían) «N° de registro CPP», «Vencimiento de habilidad» y «Estado de habilitación» (Estatuto Art. 15: distinción honorífica); la cuadrícula reacomoda el resto sin huecos y aparece una nota bajo la categoría. Con cualquier otra categoría todo vuelve a verse y a ser obligatorio como antes. El servidor lo respalda: para un honorario no exige esos campos y los guarda en NULL (el N° de registro y el estado siguen siendo obligatorios para el resto). Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/js/colegiatura/colegiado/informacionColegiado/datos_generales.js
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/InformacionColegiado/ColegiadoService.php

### Vigencia del carné: campo editable y columna en Datos del colegiado (2026-10-17)

Estatuto Art. 99.f: el carné vale 2 años y se renueva. Hasta ahora `col_fecha_vigencia` solo se escribía al incorporar y se veía en el expediente. Ahora: (1) «Vigencia del carné» es un campo del formulario de colegiado (crear/editar; opcional; al elegir la fecha de registro se sugiere +2 años si está vacío; se oculta para Honorarios); (2) la tabla de Datos del colegiado tiene la columna «Vigencia del carné» con la fecha y un color: Vigente, Por vencer (60 días o menos) o Vencido; sin fecha muestra un guion; (3) el servidor valida la fecha. Además, el contador «Postulantes por incorporar» del dashboard de Colegiatura ya no cuenta las solicitudes descartadas (trámite Rechazado), igual que la lista. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/js/colegiatura/colegiado/informacionColegiado/datos_generales.js (se une al cambio de Honorarios)
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php (se une al cambio de Honorarios)
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/InformacionColegiado/ColegiadoService.php (se une al cambio de Honorarios)
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/InformacionColegiado/ColegiadoRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/DashboardRepository.php

### Datos del colegiado: botón «Renovar carné» y columna Acciones centrada (2026-10-17)

(1) Botón «Renovar carné» (ícono de carné) en la columna Acciones de Colegiado > Datos del colegiado: pide confirmación mostrando la vigencia actual y la nueva (hoy + 2 años, Estatuto Art. 99.f y Reglamento Art. 57), y al aceptar actualiza `col_fecha_vigencia` y recarga la tabla. Solo para quien puede editar colegiados (permiso `colegiados`/`edit`) y no para Honorarios (no tienen carné; el servidor también los rechaza). La acción nueva `renovar_carne` se registró en el guardián `requireApiColegiatura` (`auth.php`) como escritura (`edit`); sin eso habría quedado protegida solo por el permiso de lectura. (2) Los íconos de Acciones quedaron descentrados al agregar la columna «Vigencia del carné»: las reglas de ancho/alineación del CSS son por posición (`nth-child`) y estaban hechas para 8 columnas; ahora son 9, con ancho mínimo de tabla (1100 px) para que 3 botones no se aplasten. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/src/Support/auth.php
- [x] portal-intranet/src/Controllers/Colegiatura/Colegiado/InformacionColegiado/ColegiadoController.php
- [x] portal-intranet/public/assets/css/colegiatura/colegiado/informacionColegiado/datos_generales.css
- [x] portal-intranet/public/assets/js/colegiatura/colegiado/informacionColegiado/datos_generales.js (se une a los cambios anteriores)
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php (se une a los cambios anteriores)
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/InformacionColegiado/ColegiadoService.php (se une a los cambios anteriores)
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/InformacionColegiado/ColegiadoRepository.php (se une a los cambios anteriores)

### Sanciones a un honorario: sin suspensión; la expulsión se mantiene como «Expulsado» (2026-10-17)

Estatuto Art. 15 y 54: el honorario es una distinción que no confiere derechos ni habilita, así que no hay derechos que suspender. Ahora: (1) a un honorario no se le ofrece el tipo «Suspensión» en el combo y el servidor también la rechaza (422 con explicación); sí admite amonestación y separación/expulsión (retiro de la distinción); (2) la Expulsión de un honorario sigue dejándolo «Expulsado» (igual que al resto); (3) si se revoca o elimina esa sanción, un honorario vuelve a «Sin estado» (antes habría quedado «Habilitado», que no le corresponde); el resto de colegiados se comporta como siempre. Sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/Sanciones/SancionRepository.php (se une al cambio de Estatuto)
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/Sanciones/SancionService.php (se une al cambio de Estatuto)
- [x] portal-intranet/public/assets/js/colegiatura/colegiado/sanciones/sanciones.js (se une al cambio de Estatuto)

### Módulo nuevo: Traslados de adscripción (Estatuto/Reglamento Art. 49 a 52) (2026-10-17)

Pantalla nueva en Colegiatura → Incorporación → «Traslados de adscripción» (`/traslados_adscripcion`) para el colegiado que cambia su registro de un Consejo Departamental a otro. **Requiere BD: ejecutar `migracion_traslado_adscripcion.sql` ANTES de subir los archivos** (tabla `traslado_adscripcion`, estado de habilitación «Trasladado» (TRL) y los 4 permisos del módulo `traslados_adscripcion`: view/create/edit/delete; el Decano tiene acceso total, al resto se le asigna en Gestión de permisos).

- **Saliente** (un colegiado de Lambayeque pide irse): el sistema verifica los requisitos del Art. 49 con sus propios datos (cuotas vencidas, sanciones, multas/otras deudas, estado inhabilitado/expulsado; el 49.d se acredita con la declaración jurada). No se puede aprobar si alguno falla.
- **Entrante** (llega de otra sede): se registran sus datos y, al completar, se crea la persona y el colegiado (ordinario, Habilitado) con el N° de registro que ya tenía (registro único nacional, Art. 7 y 49).
- **Flujo:** Solicitado → Aprobado → Completado (o Rechazado con motivo). Para aprobar deben estar los 8 documentos del Art. 50 y el N° de recibo. Solo se edita en «Solicitado»; aprobado/completado no se elimina (historial).
- **Completar saliente:** el colegiado queda «Trasladado» (la mora no lo evalúa más). **Aviso al Consejo Directivo Nacional** (Art. 52, entrantes): vence a los 2 días hábiles del traslado (lunes a viernes; no se consideran feriados) y se marca en la pantalla.
- El derecho de traslado se registra a mano (la resolución anual fija el monto; reparto 50 % / 50 % mostrado, Art. 51). Los **pagos adelantados** (Art. 52) se calculan desde Pagos para un traslado saliente (lo ya pagado de cuotas con vencimiento futuro) y se proponen en el formulario, ajustables; en un entrante se escriben a mano.
- Honorarios no pueden pedir traslado (no tienen registro, Art. 15). Eliminar un colegiado con traslados ahora avisa que tiene traslados asociados.
- Las acciones nuevas (`aprobar_traslado`, `rechazar_traslado`, `completar_traslado`, `registrar_aviso_traslado`) se registraron en el guardián `requireApiColegiatura` como escrituras (`edit`).

- [x] migracion_traslado_adscripcion.sql
- [x] portal-intranet/routes/api.php
- [x] portal-intranet/routes/web.php
- [x] portal-intranet/src/Support/auth.php
- [x] portal-intranet/views/layout/admin_head.php
- [x] portal-intranet/views/layout/admin_menu.php
- [x] portal-intranet/views/layout/admin_sidebar.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/InformacionColegiado/ColegiadoRepository.php
- [x] portal-intranet/src/Repositories/Pagos/Colegiado/ColegiadoPagoRepository.php
- [x] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionController.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionService.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionRepository.php
- [x] portal-intranet/views/colegiatura/colegiatura/traslados/traslados_adscripcion.php
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/traslados/traslados_adscripcion.js
- [x] portal-intranet/public/assets/css/colegiatura/colegiatura/traslados/traslados_adscripcion.css

### Módulo nuevo: Exoneración de cuotas (Reglamento, Título VIII, Art. 76 a 79) (2026-10-17)

Pantalla nueva en Colegiado → «Exoneración de cuotas» (`/exoneraciones_cuotas`) para el colegiado que no puede ejercer y pide no pagar la cuota ordinaria. **Requiere BD: ejecutar `migracion_exoneracion_cuotas.sql` ANTES de subir los archivos** (tabla `exoneracion_cuota` y los 4 permisos del módulo `exoneraciones_cuotas`: view/create/edit/delete; el Decano tiene acceso total, al resto se le asigna en Gestión de permisos).

- **Solicitud (Art. 76 y 77):** causal (salud; ausencia del país de más de 6 meses, con fechas validadas; otra norma interna con detalle obligatorio), quién la presenta (el colegiado o un representante acreditado, con sus datos) y por qué medio (escrito o plataforma virtual).
- **Documentos (Art. 78):** a) sustento, b) constancia de no adeudos, c) recibo de la tasa, d) recibo de la aportación mensual adelantada (con sus N°). El sistema comprueba solo el 78.b: el colegiado no debe tener deudas pendientes.
- **Resolución (Art. 79):** se registra el N° y la fecha de la resolución del Consejo Directivo Departamental y desde cuándo rige; luego se registra su publicación.
- **Flujo:** Solicitada → Otorgada → Revocada (o Rechazada con motivo). Para otorgar deben estar los 4 documentos, los 2 recibos, la resolución, la fecha de inicio y no tener deudas. Solo se edita en «Solicitada»; otorgada/revocada no se elimina (historial). **Revocar** = el colegiado vuelve al régimen de aportes regulares (Art. 79).
- **Efecto en Pagos:** mientras una exoneración está otorgada y ya iniciada, el colegiado no entra en la generación de cuotas (`CuotaAnualRepository::personasQueCotizan`; si la tabla aún no existe, se genera como siempre). Su estado de habilitación no cambia (exonerado de cotizar, no inhabilitado): **decisión a confirmar con el ingeniero**.
- No pueden pedirla los honorarios (no cotizan, Art. 15), los vitalicios (ya exonerados, Art. 17 y 44) ni los trasladados. Las acciones nuevas (`otorgar_exoneracion`, `rechazar_exoneracion`, `registrar_publicacion_exoneracion`, `revocar_exoneracion`) se registraron en el guardián `requireApiColegiatura` como escrituras (`edit`).

- [x] migracion_exoneracion_cuotas.sql
- [x] portal-intranet/routes/api.php (se une a los cambios de Traslados)
- [x] portal-intranet/routes/web.php (se une a los cambios de Traslados)
- [x] portal-intranet/src/Support/auth.php (se une a los cambios de Traslados)
- [x] portal-intranet/views/layout/admin_head.php (se une a los cambios de Traslados)
- [x] portal-intranet/views/layout/admin_menu.php (se une a los cambios de Traslados)
- [x] portal-intranet/views/layout/admin_sidebar.php (se une a los cambios de Traslados)
- [x] portal-intranet/src/Repositories/Pagos/CuotaAnualRepository.php
- [x] portal-intranet/src/Controllers/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaController.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaService.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaRepository.php
- [x] portal-intranet/views/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.php
- [x] portal-intranet/public/assets/js/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.js
- [x] portal-intranet/public/assets/css/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.css

### Módulo nuevo: Renuncias a la Orden (Estatuto Art. 24.a y 88.d) (2026-10-17)

Pantalla nueva en Colegiado → «Renuncias a la Orden» (`/renuncias_orden`): el colegiado que renuncia, de forma definitiva, a la Orden Profesional y es retirado de inmediato del registro. Antes no había dónde registrarlo (la renuncia no es una sanción y se había dejado fuera de Sanciones). **Requiere BD: ejecutar `migracion_renuncia_orden.sql` ANTES de subir los archivos** (tabla `renuncia_orden`, estado de habilitación «Retirado» (RET) y los 4 permisos del módulo `renuncias_orden`: view/create/edit/delete; el Decano tiene acceso total, al resto se le asigna en Gestión de permisos).

- **Flujo:** Solicitada → Aceptada (o Rechazada con motivo). Para aceptar debe estar marcada la carta de renuncia firmada (Art. 24.a: solicitud de parte y definitiva); el N° y fecha de resolución y la devolución del carné (Art. 9) son opcionales. Al aceptar el colegiado pasa a «Retirado» (fecha de retiro = hoy). **Es irrevocable:** una renuncia aceptada no se edita, no se elimina ni se deshace.
- **Avisos antes de aceptar (no bloquean, la renuncia es un derecho):** deudas pendientes (el retiro no las extingue), sanciones vigentes y cargo directivo vigente (los cargos son irrenunciables salvo causas justificadas, Art. 90; se vacan aparte, Art. 92).
- **Efecto en otros módulos:** un colegiado Retirado (y también uno Trasladado: **corrección de un hueco del módulo de Traslados**) ya no entra en la generación de cuotas (`CuotaAnualRepository::personasQueCotizan`), no se evalúa en mora (`ColegiadoPagoRepository`) y no puede pedir traslado ni exoneración. No pueden renunciar los honorarios (sin registro, Art. 15) ni quienes ya no figuran (trasladados, retirados, expulsados).
- No toca su cuenta de acceso (usuario del portal del colegiado): se administra en Usuarios. Un retirado que quisiera volver tendría que reincorporarse (decisión a confirmar con el ingeniero). Las acciones nuevas (`aceptar_renuncia`, `rechazar_renuncia`) se registraron en el guardián `requireApiColegiatura` como escrituras (`edit`).

- [x] migracion_renuncia_orden.sql
- [x] portal-intranet/routes/api.php
- [x] portal-intranet/routes/web.php
- [x] portal-intranet/src/Support/auth.php
- [x] portal-intranet/views/layout/admin_head.php
- [x] portal-intranet/views/layout/admin_menu.php
- [x] portal-intranet/views/layout/admin_sidebar.php
- [x] portal-intranet/src/Repositories/Pagos/CuotaAnualRepository.php
- [x] portal-intranet/src/Repositories/Pagos/Colegiado/ColegiadoPagoRepository.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionRepository.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiatura/Traslados/TrasladoAdscripcionService.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaRepository.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/Exoneraciones/ExoneracionCuotaService.php
- [x] portal-intranet/src/Controllers/Colegiatura/Colegiado/Renuncias/RenunciaOrdenController.php
- [x] portal-intranet/src/Services/Colegiatura/Colegiado/Renuncias/RenunciaOrdenService.php
- [x] portal-intranet/src/Repositories/Colegiatura/Colegiado/Renuncias/RenunciaOrdenRepository.php
- [x] portal-intranet/views/colegiatura/colegiado/renuncias/renuncias_orden.php
- [x] portal-intranet/public/assets/js/colegiatura/colegiado/renuncias/renuncias_orden.js
- [x] portal-intranet/public/assets/css/colegiatura/colegiado/renuncias/renuncias_orden.css

### Eventos → Asamblea General alineada al Estatuto y al Reglamento (2026-10-18)

Revisión cruzada con el Estatuto (Art. 43.a, 52-58) y el Reglamento (Art. 13-23 y 65) usando el cuaderno de NotebookLM. **Requiere BD: ejecutar `migracion_asamblea_estatuto.sql` ANTES de subir los archivos** (agrega a `asamblea`: `asam_fecha_segunda`, `asam_fecha_tercera`, `asam_citacion_realizada`, `asam_acta_numero`, `asam_acta_enlace`). Cambios:

- **Padrón (Art. 56.a, 15, 54):** «Generar padrón» ya no agrega a todos los colegiados: solo los directivos vigentes a la fecha de la asamblea y los ordinarios y vitalicios hábiles. Quedan fuera honorarios, trasladados, retirados y expulsados. Al volver a generar, se depuran los que no corresponden (solo si siguen en Falta, sin multa ni deuda), lo que corrige padrones generados antes con todos.
- **Anticipación (Art. 54 y 58):** una asamblea «Convocada» exige 8 días entre la convocatoria y la asamblea (ordinaria) o 5 (extraordinaria); solo se permite el mismo día con un único punto de agenda. Si no se indica fecha de convocatoria, al crear se toma hoy.
- **Margen entre extraordinarias (Reglamento Art. 18):** 30 días entre una y otra.
- **Citaciones y quórum (Reglamento Art. 18):** segunda y tercera citación (validadas en orden) y «Citación en la que se realiza». La pantalla de Asistencias muestra el quórum: en la extraordinaria 2/3 de los hábiles (1.ª), 20 % (2.ª) o los presentes (3.ª); en la ordinaria usa el «Quórum mínimo» opcional (el Estatuto no fija uno departamental).
- **Multa (Reglamento Art. 65):** S/ 10.00 por defecto en la inasistencia (sigue sugiriendo el último monto usado, reajustable).
- **Tardanza (Reglamento Art. 65):** solo hasta 30 minutos de iniciada la asamblea; si se toma la asistencia el día de la asamblea y ya pasaron más, se pide confirmar (el servidor lo exige salvo con confirmación).
- **Frecuencia (Art. 57.d, Reglamento 16):** aviso en Convocatoria con las ordinarias del año (mínimo 2).
- **Acta (Art. 43.a):** N.° de acta y enlace opcional a la digitalizada.

- [x] migracion_asamblea_estatuto.sql
- [x] portal-intranet/src/Dto/Eventos/Asamblea/AsambleaDto.php
- [x] portal-intranet/src/Repositories/Eventos/Asamblea/AsambleaRepository.php
- [x] portal-intranet/src/Validators/Eventos/Asamblea/AsambleaValidator.php
- [x] portal-intranet/src/Services/Eventos/Asamblea/ConvocatoriaAsambleaService.php
- [x] portal-intranet/src/Repositories/Eventos/Asamblea/AsistenciaAsambleaRepository.php
- [x] portal-intranet/src/Services/Eventos/Asamblea/AsistenciaAsambleaService.php
- [x] portal-intranet/src/Controllers/Eventos/Asamblea/AsistenciasAsambleaController.php
- [x] portal-intranet/views/eventos/asamblea/convocatoria_asamblea.php
- [x] portal-intranet/views/eventos/asamblea/asistencias_asamblea.php
- [x] portal-intranet/public/assets/js/eventos/asamblea/convocatoria_asamblea.js
- [x] portal-intranet/public/assets/js/eventos/asamblea/asistencias_asamblea.js

## 2026-10-18 · Ceremonias oficiales (Reglamento Art. 22, 23 y 65) + catálogo de permisos
- **Menú:** «Convocatoria» y «Asistencias» pasan a llamarse **Convocatoria asamblea** y **Asistencias asamblea**; nuevo grupo **Ceremonias oficiales** con **Asistencias ceremonias** y **Convocatoria ceremonias** (misma pantalla/flujo, módulos y permisos propios; usa la tabla `asamblea` con tipo «C»).
- **BD:** `migracion_ceremonias_oficiales.sql` (amplía el CHECK `ck_asam_tipo` a O/E/C). Va DESPUÉS de `migracion_asamblea_estatuto.sql`.
- **Permisos:** `PermisoCatalogoService` ahora incluye convocatoria_ceremonia, asistencias_ceremonia, trazabilidad_expedientes, traslados_adscripcion, exoneraciones_cuotas y renuncias_orden (antes no se podían asignar a cargos distintos del Decano).

- [x] migracion_ceremonias_oficiales.sql
- [x] portal-intranet/routes/web.php
- [x] portal-intranet/src/Controllers/Eventos/Asamblea/ConvocatoriaCeremoniaController.php
- [x] portal-intranet/src/Controllers/Eventos/Asamblea/AsistenciasCeremoniaController.php
- [x] portal-intranet/src/Controllers/Eventos/Asamblea/ConvocatoriaAsambleaController.php
- [x] portal-intranet/src/Controllers/Eventos/Asamblea/AsistenciasAsambleaController.php
- [x] portal-intranet/src/Services/Eventos/Asamblea/ConvocatoriaAsambleaService.php
- [x] portal-intranet/src/Services/Eventos/Asamblea/AsistenciaAsambleaService.php
- [x] portal-intranet/src/Repositories/Eventos/Asamblea/AsambleaRepository.php
- [x] portal-intranet/src/Repositories/Eventos/Asamblea/AsistenciaAsambleaRepository.php
- [x] portal-intranet/src/Validators/Eventos/Asamblea/AsambleaValidator.php
- [x] portal-intranet/src/Services/PortalWeb/Configuracion/PermisoCatalogoService.php
- [x] portal-intranet/views/eventos/asamblea/convocatoria_asamblea.php
- [x] portal-intranet/views/eventos/asamblea/asistencias_asamblea.php
- [x] portal-intranet/public/assets/js/eventos/asamblea/convocatoria_asamblea.js
- [x] portal-intranet/views/layout/admin_menu.php
- [x] portal-intranet/views/layout/admin_sidebar.php
- [x] portal-intranet/views/layout/admin_head.php
- Ceremonias: el padrón incluye a **todos los colegiados hábiles** (Reglamento Art. 22 y 23); la asamblea sigue con directivos + ordinarios/vitalicios hábiles. Archivos ya listados arriba (AsistenciaAsambleaRepository.php y AsistenciaAsambleaService.php).
- Ceremonias: textos de la pantalla de asistencias hablan de «ceremonia» (título, ayuda, selector, confirmaciones) y el aviso de «Generar asistencia» ya no dice «todos los colegiados» en asambleas. Archivos ya listados: asistencias_asamblea.php y asistencias_asamblea.js.
- Ceremonias: la pantalla Convocatoria ceremonias también habla de «ceremonia» en todo el texto visible (listado, formulario, modales, placeholders). Archivos ya listados: convocatoria_asamblea.php y convocatoria_asamblea.js.
- Ceremonias: los mensajes del servidor (avisos al crear/editar/eliminar/cerrar y errores) también hablan de «ceremonia».
- [x] portal-intranet/src/Support/RespondeJsonPorFamilia.php (NUEVO)

## 2026-10-18 · Inscripción a cursos y eventos: costo automático (Estatuto Art. 99.h; Reglamento Art. 40)
- El costo ya no se escribe: lo fija el curso (costo colegiado si la persona es colegiada hábil u honoraria; costo externo si no es colegiada o no está hábil). Campo de solo lectura que se calcula al elegir persona y curso; al editar solo se recalcula si cambia la persona o el curso.
- No se puede inscribir en un curso inactivo ni inscribir dos veces a la misma persona en el mismo curso.
- Sin cambios de BD. Los costos se registran en Curso evento (Costo colegiado / Costo externo).

- [x] portal-intranet/src/Repositories/Eventos/Eventos/InscripcionRepository.php
- [x] portal-intranet/src/Services/Eventos/Eventos/InscripcionService.php
- [x] portal-intranet/src/Controllers/Eventos/Eventos/InscripcionController.php
- [x] portal-intranet/views/eventos/eventos/inscripcion.php
- [x] portal-intranet/public/assets/js/eventos/eventos/inscripcion.js

## 2026-10-18 · Certificados de cursos y eventos (Estatuto Art. 43.b, 95.a, 99.h)
- **BD:** `migracion_certificados_cursos.sql` (columna INSCRIPCION.ins_asistio + tabla certificado_curso con código único CPL-CE-AAAA-NNNNN). Va DESPUÉS de las demás. Sin ella la pantalla Inscripción falla.
- **Inscripción:** columnas Asistió y Certificado; acciones «Marcar que asistió», «Emitir certificado» y «Descargar certificado» (PDF A4 horizontal firmado por Decano y Director Secretario, tomados del Consejo vigente).
- **Reglas al emitir:** asistió + el curso ya terminó + inscripción pagada (si tiene costo). Un certificado emitido bloquea quitar la asistencia, eliminar la inscripción y cambiar persona o curso.
- Permisos: usa los de Inscripción (editar = marcar y emitir; ver = descargar).

- [x] migracion_certificados_cursos.sql (NUEVO)
- [x] core/certificado_curso_pdf.php (NUEVO)
- [x] portal-intranet/src/Repositories/Eventos/Eventos/InscripcionRepository.php
- [x] portal-intranet/src/Services/Eventos/Eventos/InscripcionService.php
- [x] portal-intranet/src/Controllers/Eventos/Eventos/InscripcionController.php
- [x] portal-intranet/views/eventos/eventos/inscripcion.php
- [x] portal-intranet/public/assets/js/eventos/eventos/inscripcion.js

## 2026-10-18 · Módulo «Asistencias eventos» (menú Eventos > Eventos)
- Nueva pantalla para marcar la asistencia de los inscritos a cursos y eventos (uno por uno, «Marcar a todos» / «Quitar a todos») y emitir certificados (uno por uno o «Emitir certificados» en bloque, informando cuántos se omiten y por qué). Descarga del PDF. Reglas y BD: las de `migracion_certificados_cursos.sql` (sin migración nueva).
- Inscripción queda solo para registrar: las acciones de asistencia/certificado pasaron al módulo nuevo; en la tabla quedan las columnas «Asistió» y «Certificado» solo para consulta.
- Permisos nuevos asignables (Asignar permisos): `asistencias_evento` = ver / marcar asistencia / emitir certificados.

- [x] portal-intranet/src/Controllers/Eventos/Eventos/AsistenciasEventoController.php (NUEVO)
- [x] portal-intranet/src/Services/Eventos/Eventos/AsistenciaEventoService.php (NUEVO)
- [x] portal-intranet/views/eventos/eventos/asistencias_evento.php (NUEVO)
- [x] portal-intranet/public/assets/js/eventos/eventos/asistencias_evento.js (NUEVO)
- [x] portal-intranet/public/assets/css/eventos/asistencias_evento.css (NUEVO)
- [x] portal-intranet/public/assets/css/eventos/inscripcion.css
- [x] portal-intranet/src/Repositories/Eventos/Eventos/InscripcionRepository.php
- [x] portal-intranet/src/Controllers/Eventos/Eventos/InscripcionController.php
- [x] portal-intranet/public/assets/js/eventos/eventos/inscripcion.js
- [x] portal-intranet/routes/web.php · views/layout/admin_menu.php · admin_sidebar.php · admin_head.php · src/Services/PortalWeb/Configuracion/PermisoCatalogoService.php

## 2026-10-18 · Inscripción rediseñada en dos niveles (maestro/detalle por curso o evento)
- **Vista 1:** lista de los cursos y eventos de Gestionar eventos (nombre, tipo, inicio, costo colegiado/externo, nº de inscritos, estado), con búsqueda, filtros por tipo y estado y paginación. Botón «Ver inscritos» por fila. Ya no hay «Nueva inscripción» en esta vista.
- **Vista 2:** inscritos del evento elegido (persona, documento, costo, fecha, estado) con «Nueva inscripción» ya ligada al evento (el selector de curso se oculta), editar, duplicar y eliminar; «Volver a cursos y eventos». También abre directo con `?ce_id=N`.
- Se quitaron de esta tabla las columnas Asistió/Certificado (viven en Asistencias eventos). Sin cambios de BD.
- Archivos (ya listados salvo el CSS): inscripcion.php, inscripcion.js, inscripcion.css, InscripcionRepository/Service/Controller.

## 2026-10-18 · Orden de los listados de cursos y eventos (Inscripción y Gestionar eventos)
- Orden mixto: primero lo próximo o en curso (el más cercano arriba) y después lo pasado, del último registrado al más antiguo. Antes Gestionar eventos salía por orden alfabético y Inscripción por fecha.
- [x] portal-intranet/src/Repositories/Eventos/Eventos/CursoEventoRepository.php
- [x] portal-intranet/src/Repositories/Eventos/Eventos/InscripcionRepository.php

## 2026-10-18 · Gestionar eventos: columnas de costo e inscritos; «Gratis» en los costos en 0
- Gestionar eventos: nuevas columnas «Costo col. / ext.» e «Inscritos». Si ambos costos son 0 se muestra «Gratis» (también en Inscripción y Asistencias eventos).
- [x] portal-intranet/src/Repositories/Eventos/Eventos/CursoEventoRepository.php · src/Services/Eventos/Eventos/CursoEventoService.php
- [x] portal-intranet/views/eventos/eventos/curso_evento.php · public/assets/js/eventos/eventos/curso_evento.js · public/assets/css/eventos/eventos/curso_evento.css
- [x] portal-intranet/views/eventos/eventos/inscripcion.php · public/assets/js/eventos/eventos/inscripcion.js · asistencias_evento.js
- Gestionar eventos: fecha arriba y hora abajo en Fecha inicio/fin y columna Acciones con ancho para los 4 botones (sin barra de desplazamiento horizontal). Archivos ya listados: curso_evento.js y curso_evento.css.
- Inscripción: la fecha de inscripción se pone sola (la del registro), no se escribe ni se modifica al editar (campo de solo lectura en el modal). Archivos ya listados: InscripcionRepository/Service, inscripcion.php, inscripcion.js.

## 2026-10-18 · Estados de la inscripción (combo) y colores de etiquetas
- **BD:** `migracion_estado_inscripcion.sql` (tabla estado_inscripcion con I Inscrito, L En lista de espera, C Cancelado; banderas «cuenta» y «vigente»; inscripciones sin estado pasan a «I»). Va al final del orden (8.ª migración). Sin ella la pantalla Inscripción falla.
- El campo «Código de estado» pasó a combo «Estado de la inscripción» (Inscrito por defecto). Solo «Inscrito» cuenta (contadores, Pagos de eventos, asistencia, certificados, tablero de Eventos); «Lista de espera» y «Cancelado» no. Cancelado no bloquea inscribirse de nuevo; lista de espera sí bloquea duplicados. No se cancela una inscripción con certificado, deuda o pago.
- Corregido: las etiquetas de «Asistencias eventos» e «Inscripción» usaban clases de color inexistentes (`--success`/`--danger`); ahora usan las del sistema.
- [x] migracion_estado_inscripcion.sql (NUEVO) · EventoPagoRepository · PagoReporteRepository · DashboardRepository · CursoEventoRepository · InscripcionRepository/Service/Controller · inscripcion.php · inscripcion.js · asistencias_evento.js

## 2026-10-18 · Cancelar una inscripción NO devuelve lo pagado (se descartó el mantenimiento de estados)
- **Decisión:** no hay pantalla «Estados de inscripción» (se probó y se retiró). Los estados son solo **Inscrito** y **Cancelado** (la lista de espera se descartó: el Estatuto no la prevé). `migracion_estado_inscripcion.sql` crea la tabla con esos dos y retira «En lista de espera» si una versión anterior la hubiera creado.
- **Regla de cancelar (Inscripción):** el Colegio ya hizo el gasto del evento, así que no se devuelve el dinero: una deuda ya pagada se conserva tal cual en Pagos. Una deuda SIN pagos se anula (la persona nunca pagó). Con un pago PARCIAL se conserva lo pagado y se anula el saldo pendiente (la deuda queda por el monto efectivamente pagado, con la nota «saldo anulado por cancelación de la inscripción»). Con certificado emitido no se puede cancelar. Al cancelar sale una confirmación que explica estas consecuencias.
- Solo «Inscrito» cuenta (contadores, Pagos de eventos, asistencia, certificados, tablero); «Cancelado» no cuenta y no bloquea volver a inscribirse.
- [x] migracion_estado_inscripcion.sql · InscripcionRepository/Service/Controller · inscripcion.php · inscripcion.js · asistencias_evento.js · EventoPagoRepository · PagoReporteRepository · DashboardRepository · CursoEventoRepository
- Corregido: Asistencias eventos (`asistencias_evento.js`) quedaba con el combo en «Cargando…» al entrar por el menú por segunda vez, porque el sistema navega sin recargar y el script (sin envolver en función) se volvía a ejecutar y fallaba. Ahora va envuelto en una función propia, igual que los demás.

## 2026-10-18 · Sin avisos verdes en línea (no desplazan la página)
- Se quitaron los avisos verdes de éxito que empujaban la página hacia abajo: Asistencias eventos, Asistencias de asamblea y de ceremonias, Asignar permisos, Datos generales del colegio y el detalle de Requisitos (la lista ya muestra el cambio).
- Lo que sí necesita explicación va en un cuadro (generar padrón y cerrar asamblea/ceremonia; emisión de certificados en bloque con omitidos). Los guardados sin cambio visible (Asignar permisos, Datos generales del colegio) usan un aviso flotante `cplToast` (nuevo en `shared/utils.js`) abajo a la derecha, que no ocupa espacio. Los errores siguen visibles.
- Archivos: utils.js, asistencias_evento.js, asistencias_asamblea.js, permisos.js, datos_generales_colegio.js, establecer_requisitos.js.
- Asistencias eventos: la tabla de inscritos ahora tiene paginación (5/10/15 por página, arriba y abajo, resumen «Mostrando X a Y de Z»), con el componente compartido. Al marcar o emitir se conserva la página; «Marcar/Quitar a todos» y «Emitir certificados» actúan sobre el curso completo. Archivos ya listados: asistencias_evento.php y .js.

## 2026-10-18 · Pagos alineado al Estatuto (COMPLETO: 9.ª migración)
- **Hecho:** (a) pantalla «Parámetros económicos» (Pagos > Administrar): UIT, inflación anual y ratificación de la cuota por año; (b) la multa por mora es el 1.5 % de la UIT del año (Moras y multas, campo de solo lectura cuando hay UIT); (c) Registrar deuda precarga y bloquea el monto cuando el Estatuto lo fija como % de la UIT (apelación 10 %, reincorporación 1.5 %) y el servidor lo exige; (d) Generación de cuotas por año: tope por inflación sobre el año anterior (Reglamento 40) y aviso si falta la ratificación de la Asamblea.
- **Migración 9.ª:** `migracion_pagos_estatuto.sql` (parametro_economico, concepto_regla, cuota_extraordinaria, concepto «Renovación de carné»). Va al final del orden.
- **También hecho:** Cuotas extraordinarias genéricas (Pagos > Colegiado; exigen acta y fecha del acuerdo de la Asamblea; generan una deuda por colegiado que cotiza) y pago anual adelantado = una constancia de habilidad gratis por colegiado y año si pagó las 12 cuotas del año (Reglamento 48; en Colegiatura > Generar constancias).
- [x] migracion_pagos_estatuto.sql · ParametroEconomicoController/Service/Repository · parametros_economicos.php/.js · MoraService · moras_multas.js · CatalogoRepository · GestionPagosColegiadoService · registrar_deuda.js · CuotaAnualService · cuotas_anio.php/.js · routes/web.php · admin_menu/sidebar/head · PermisoCatalogoService (incluidos en el zip de 164 entradas)
- **Hecho también:** «Informe económico» (Pagos > Colegiado): ingresos y cuentas por cobrar por concepto, reparto entre Consejos (30 % incorporación, 40 % carné, 50 % traslado, 100 % apelación para el Nacional), informe Art. 104 y colegiados por estado, por año o semestre, con exportación a CSV. Solo ingresos (el sistema no registra egresos). Permiso nuevo `informe_economico`.
- [x] InformeEconomicoController/Service/Repository · informe_economico.php/.js/.css (incluidos en el zip de 164 entradas)

## 2026-10-18 · Todas las exportaciones pasan de CSV a Excel (.xlsx)
- Nuevo ayudante `src/Support/ExcelExport.php` (PhpSpreadsheet): una o varias hojas, encabezado rojo, filtro, fila fija, columnas autoajustadas, montos con 2 decimales y textos que empiezan con = + - @ nunca se interpretan como fórmula. Requiere la extensión `zip` de PHP en el servidor (ya la usa la exportación de habilitación).
- Convertidos: Informe económico (nuevo endpoint `/informe_economico/exportar`, una hoja por bloque), Miembros vitalicios, Usuarios y Bolsa laboral (`?exportar=excel`). Ya no queda ninguna exportación a CSV.
- Sin cambios de BD.

## 2026-10-18 · Pagos: renovación de carné con cobro y tope de inflación a la cuota de incorporación
- **Renovar carné (Reglamento Art. 57):** ahora genera una deuda con el concepto «Renovación de carné» por la tarifa del año, que se carga en Parámetros económicos (columna nueva «Carné (S/)»: `pe_carne`, incluida en `migracion_pagos_estatuto.sql`). Sin tarifa cargada renueva igual y avisa que no se generó cobro. El reparto 60/40 sale en el Informe económico.
- **Cuota de incorporación (Reglamento Art. 40):** en Tipos de trámite, el trámite «Colegiatura» no puede subir más que la inflación anual cargada en Parámetros económicos (sobre el monto vigente). Bajar siempre se permite; sin inflación cargada no se controla.
- Archivos: ColegiadoRepository/Service, datos_generales.js, TipoTramiteRepository/Service, parámetros económicos (repositorio, servicio, vista, js, css) y la migración.

## 2026-10-18 · Colegiatura → Mesa de partes con correos de estado (PHPMailer) y ZIP de adjuntos (10.ª migración)
- Se incorporó el avance del compañero con correcciones: el formulario público de colegiatura ahora también registra la solicitud en Mesa de partes (enlazada por `tra_id`) y su primera etapa de seguimiento; al cambiar el estado en Mesa de partes (En revisión, Observado, Aceptado, Rechazado, Derivado) se envía un correo con el diseño del CPL y se anota la etapa. Estado nuevo «En revisión» con su permiso (`mesa_partes.review`, ya en Asignar permisos). Descarga de todos los adjuntos de una solicitud en un ZIP.
- El envío usa **PHPMailer 6.9.3** (`vendor/phpmailer/phpmailer`), con verificación TLS activa y respaldo en `storage/mail/` si no hay SMTP o falla. Los datos van en el `.env` (MAIL_*, ver `CONFIGURACION_CORREO.md`); vacíos = modo prueba.
- Correcciones sobre lo del compañero: nombres de tabla con el caso real de la BD (`MESA_PARTES`, `TRAMITE_COLEGIATURA`), la etapa respeta los ENUM de `tramite_colegiatura_etapa` (Completado / Observado / En trámite), permiso agregado al catálogo, nº de expediente en un solo lugar.
- **Migración 10.ª:** `migracion_colegiatura_mesa_partes.sql` (repetible; va al final del orden). Necesita la extensión PHP `zip` en el hosting (el ZIP y las exportaciones a Excel).
- [x] migracion_colegiatura_mesa_partes.sql · core/lib/Mailer.php · core/lib/ColegiaturaMailer.php · storage/mail/.htaccess · vendor/phpmailer/phpmailer (carpeta nueva) · CONFIGURACION_CORREO.md · MesaPartesController/Service/Repository · mesa_partes.php/.js · PermisoCatalogoService · routes/api.php · colegiatura_formulario.php

## 2026-10-18 · Login, menú del usuario, Trámites y ofertas laborales
- **Login:** el CSS en línea pasó a `public/assets/css/login.css` y el script a `login.js`; el campo contraseña tiene el «ojito» para verla u ocultarla.
- **Menú del usuario (barra superior):** ahora muestra foto o iniciales, nombre, correo y cargo activo, y —si el usuario tiene más de un cargo— «Cambiar de rol» sin cerrar sesión (ruta nueva `POST /cuenta/cambiar_rol`; solo permite roles ya asignados, aplica los permisos del rol elegido).
- **Trámites:** se quitó la columna «Asunto» (repetía el tipo; sigue en el detalle y en la búsqueda) y la columna de Acciones ya no queda tapada.
- **Oportunidades laborales (portal público):** sin ofertas muestra «Por el momento no hay ofertas laborales.».
- [x] login_admin.php · login.css (NUEVO) · login.js (NUEVO) · admin_topbar.php · admin.css · admin-menu.js · routes/web.php · auth.php · CuentaController.php (NUEVO) · tramites.php/.js · tramites_admin.css · OportunidadLaboral.php

## 2026-10-18/19 · Lista de pendientes del intranet: correos, documentos, usuarios, login, trámites y pagos (11.ª migración)
- **Migración 11.ª:** `migracion_mejoras_intranet.sql` (repetible; al final del orden): largo mínimo/máximo y «solo números» por tipo de documento, vigencia por fechas de los cargos de un usuario y tabla `correo_cola`.
- **Correos de estado** para Trámites, Tickets y Mesa de partes (no solo colegiatura): mismo diseño del CPL, se responde primero y el correo sale después; cada envío queda en `correo_cola` y los fallidos se reintentan (hasta 5) al siguiente envío o con `core/procesar_correos.php` (cron opcional). Archivos: `core/lib/ColegiaturaMailer.php`, `CorreoCola.php`, `core/procesar_correos.php`, `NotificadorEstadoService`, `NotificacionRepository`, `RespuestaTemprana`, TramiteController/TicketController/MesaPartesController y MesaPartesService.
- **Tipo de documento de identidad** (Pagos > Administrar): ahora con largo mínimo/máximo y «solo números». Esas reglas las leen TODOS los formularios (`core/lib/DocumentoIdentidad.php` en el servidor; `documento-identidad.js` en pantalla; copia para el portal público en `assets/js/documento-identidad.js`): Usuarios, Personas de Pagos (jurídica = RUC, natural = sin RUC, campos según el tipo), Familiar, Incorporar colegiado, formulario público de Colegiatura y Mesa de partes pública (antes tenían códigos fijos que no coincidían con los reales).
- **Usuarios:** «Contacto» y «Cuenta de acceso» en secciones separadas; **disponibilidad de cada cargo** («Siempre disponible» o «Por fechas»: delegación, p. ej. el Decano delega en la Secretaria) respetada por el login y por la sesión abierta; validación de documento, correo, celular y contraseña mínima (8). Cargos > «Sincronizar cargos» ya no reinicia la disponibilidad. Cargos muestra la foto del personal.
- **Login:** mensajes por causa (cuenta inactiva/suspendida solo si la contraseña es correcta; sin cargo vigente) y límite de intentos (5 fallos = 5 min; guarda contadores en `storage/login_intentos`).
- **Trámites:** descarga de adjuntos uno por uno o todos en ZIP (`/api/portalweb/gestionoperativa/tramites_adjuntos`, valida permiso y carpetas).
- **Pagos:** la inscripción a un evento con costo **genera su deuda sola** (queda el botón manual de respaldo); validaciones de pago: una deuda repetida en el mismo pago, saldo releído con la fila bloqueada (dos cajeros o doble clic no pagan dos veces), 2 decimales y tope en deudas.
- [x] migracion_mejoras_intranet.sql · core/lib/{ColegiaturaMailer,CorreoCola,DocumentoIdentidad}.php · core/procesar_correos.php · core/Insercion_datos/insert_mesapartes.php · assets/js/documento-identidad.js · portal-intranet/src (Correo, Support/LoginThrottle, AdjuntosFisicos, RespuestaTemprana, Tipo de documento, Usuarios, Cargos, Pagos, validadores) · views de usuarios, personas y tipos de documento · usuarios.js, usuario_vigencia.js/.css, persona.js, tipo_documento_identidad.js · portal-public (mesa_partes.php, colegiatura_formulario.php)

## 2026-10-19 · Pagos: se quitan los «Reportes» (Colegiado y Eventos)
- Pedido de Junior: eliminar «Reportes» del menú de Pagos. Se quitó del menú, de las rutas, del catálogo de permisos y se borraron sus archivos. Sin cambios de BD. (El zip `pagos_cpl.zip` del compañero es una copia aparte del módulo, más antigua que nuestro Pagos: no trajo cambios que adoptar; su «Reportes gráficos» no se incorporó.)
- [x] admin_menu.php · admin_head.php · admin_sidebar.php · routes/web.php · PermisoCatalogoService.php
- [x] BORRAR en el servidor: ReportesPagosColegiadoController.php · ReportesPagosEventosController.php · PagoReporteRepository.php · reportes_pagos_colegiado.php · reportes_pagos_eventos.php

## 2026-10-19 · Pagos: «Reportes gráficos» (8 reportes) en lugar de «Reportes» (12.ª migración)
- Junior pidió agregar el grupo «Reportes gráficos» (debajo de Colegiado) del zip del compañero y quitar los «Reportes» viejos. Portado a nuestra estructura: ReporteGraficoController/Service/Repository, una vista para los 8 reportes (`?r=1..8`), JS con Chart.js, CSS y API `/api/pagos/reportes_graficos`. **Cambio sobre lo del compañero:** «Exportar a Excel» ahora genera un .xlsx de verdad en el servidor (antes bajaba un CSV con nombre de Excel); montos como números.
- **Migración 12.ª:** `migracion_reportes_graficos_pagos.sql` (permiso `reportes_graficos_pagos`; el SQL del compañero usaba `cargo` en minúscula y fallaría en Linux, se corrigió a `CARGO`).
- [x] migracion_reportes_graficos_pagos.sql · ReporteGraficoController/Service/Repository · reportes_graficos.php/.js/.css · admin_menu/head/sidebar · routes web y api · PermisoCatalogoService
- [x] BORRAR en el servidor: ReportesPagosColegiadoController · ReportesPagosEventosController · PagoReporteRepository · reportes_pagos_colegiado.php · reportes_pagos_eventos.php
- Arreglo (2026-10-19): al navegar entre los 8 reportes con el menú (navegación AJAX) se marcaban los 8 ítems y el reporte no arrancaba (el JS esperaba `DOMContentLoaded`). `admin-ajax-nav.js` ahora distingue ítems que comparten ruta por su `?r=N` y `reportes_graficos.js` arranca de inmediato si la página ya cargó.
- [x] public/assets/js/shared/admin-ajax-nav.js · public/assets/js/pagos/reportes_graficos.js

## 2026-10-19 · Inscripción: estados Inscrito, Retirado y Culminado (13.ª migración)
- Pedido de Junior (el compañero también los usaba): los estados de la inscripción pasan de Inscrito/Cancelado a **Inscrito, Retirado y Culminado**. Inscrito (I) y Culminado (C) cuentan (cobro, asistencia, certificado); Retirado (R) no cuenta, libera el cupo, no devuelve lo pagado y anula la deuda sin pagar. **La letra «C» cambia de significado** (antes Cancelado): la migración convierte primero las canceladas en Retirado.
- **Migración 13.ª:** `migracion_estados_inscripcion_retirado_culminado.sql` (repetible, va después de `migracion_estado_inscripcion.sql`). Textos «cancelar» → «retirar» en el servicio, el repositorio, la vista y el JS.
- Del zip `CPL_INSCRIPCIONES_MODIFICADO` del compañero NO se tomó nada más: nuestro Inscripción ya tiene costo automático (Art. 40), deuda automática, certificados y detalle por evento.
- [x] migracion_estados_inscripcion_retirado_culminado.sql · InscripcionService.php · InscripcionRepository.php · inscripcion.php · inscripcion.js
- Inscripción (2026-10-19, 2.ª parte): el estado se elige con **botones de opción** (al crear solo «Inscrito»; Retirado y Culminado se ven apagados y se eligen únicamente al editar) y la lista de inscritos de cada evento ganó la columna «Asistió», el botón de asistencia por fila y «Marcar a todos / Quitar a todos», con la **misma asistencia** de «Asistencias eventos» (mismos endpoints y permiso `asistencias_evento.mark`; ambas pantallas se mantienen al día). No aplica a retirados ni a quien ya tiene certificado.
- [x] InscripcionController.php · inscripcion.php · inscripcion.js · inscripcion.css (se suman a los de arriba)

## 2026-10-19 · Arreglo: login en blanco por falta de `mbstring` en el servidor
- El `error_log` del servidor mostró `Call to undefined function mb_strtolower()` en `LoginThrottle.php`: el PHP del intranet no tiene `mbstring` y `login_admin.php` se abre directo (sin pasar por el router, que es quien carga el respaldo). `LoginThrottle` ya no usa `mb_*`; `login_admin.php` carga `mbstring_fallback.php`; las librerías `core/lib` nuevas (DocumentoIdentidad, CorreoCola, ColegiaturaMailer) lo cargan solas. Probado simulando PHP sin mbstring (`php -n`).
- [x] LoginThrottle.php · login_admin.php · core/lib/DocumentoIdentidad.php · CorreoCola.php · ColegiaturaMailer.php
- Regla a recordar: en este hosting `mbstring` puede faltar según la versión de PHP; todo archivo que se abra directo (login, portal público, core/lib) debe cargar `mbstring_fallback.php` o evitar `mb_*`.

## 2026-10-19 · Incorporar colegiado: reutiliza a la persona si ya existe sin ser colegiada
- Junior vio «Ya existe una persona registrada con ese mismo documento… Revisa manualmente» al incorporar. Era la regla anti-duplicados (Art. 13), pero bloqueaba también a personas registradas solo como persona (p. ej. deudores creados desde Pagos). Ahora: si la persona existe y **no es colegiada**, se reutiliza (no se duplica ni se bloquea); si **ya es colegiada**, se bloquea con «Esta persona ya es colegiada (N.° …)». Si ya tenía usuario, no se crea otro (se le asegura el cargo de colegiado).
- [x] IncorporarColegiadoService.php · IncorporarColegiadoRepository.php
