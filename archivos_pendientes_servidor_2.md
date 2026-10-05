# Archivos pendientes de pasar al servidor del profe — LIBRETA 2

Local de trabajo: D:\CPL_PRUEBA (Apache sirve el clon D:\xampp\htdocs\CPL_PRUEBA)

La libreta 1 (`archivos_pendientes_servidor.md`) ya está corriendo en el servidor.
Esta libreta 2 recoge solo las modificaciones hechas DESPUÉS, con su ruta relativa
a la raíz del proyecto. Si un archivo ya está en la lista y se vuelve a tocar, NO se
duplica la entrada. Cuando Junior confirme que ya pasó un archivo, se tacha o se quita.

## Pendientes

- [ ] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js (Agenda: (1) el botón "anterior" del calendario estaba bloqueado en el mes actual; ahora permite retroceder para consultar meses pasados. (2) en la vista Lista, al hacer clic en la imagen/adjunto daba 404 porque la URL usaba la base del intranet; ahora los archivos de uploads/ se piden a MAIN_SITE_URL (3) la foto del ambiente (Auditorio, etc.) y la miniatura del adjunto en el formulario de editar tampoco cargaban por lo mismo; ahora también usan MAIN_SITE_URL. (4) en Editar, la miniatura de un archivo recién agregado (aún sin guardar) salía rota; ahora se muestra bien. (5) la vista Lista salía de lo más antiguo a lo más reciente; ahora muestra primero lo más reciente (fecha de inicio descendente). (6) la vista Lista conserva sus tarjetas y suma el ícono en el título y la paginación estándar del sistema ("Mostrar 5/10/15 por página" + paginador) arriba, en el encabezado, y abajo, con el resumen "Mostrando X a Y de Z registros". Requiere MAIN_SITE_URL en el .env del servidor (ya puesto). Solo JS, sin cambios de BD; tras subirlo puede hacer falta Ctrl+F5 por la caché)

### Agenda: guardar / editar / eliminar (las rutas POST no existían en el intranet)

Causa: `agenda.js` llamaba a `/agenda/guardar`, `/agenda/actualizar` y `/agenda/eliminar`, pero esas rutas no estaban definidas (404 "Ruta no definida"): en el intranet NO se guardaba, editaba ni eliminaba ninguna actividad. Se portó la lógica del sistema viejo (portal-admin/actions/agenda/*) a la arquitectura MVC. Sin cambios de BD. Estos 4 archivos van juntos:

- [ ] portal-intranet/routes/web.php (SOLO se agregan 3 líneas debajo de la ruta GET /agenda; si el profe tiene otros cambios propios en este archivo, que pegue solo estas líneas:
      `$router->post('/agenda/guardar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@guardar');`
      `$router->post('/agenda/actualizar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@actualizar');`
      `$router->post('/agenda/eliminar', 'PortalIntranet\Controllers\PortalWeb\Contenido\AgendaController@eliminar');`)
- [ ] portal-intranet/src/Controllers/PortalWeb/Contenido/AgendaController.php (métodos guardar/actualizar/eliminar)
- [ ] portal-intranet/src/Services/PortalWeb/Contenido/AgendaService.php (archivo NUEVO: validaciones, subida de archivos y adjuntos)
- [ ] portal-intranet/src/Repositories/PortalWeb/Contenido/AgendaRepository.php (métodos de escritura; tablas CURSO_EVENTO, CURSO_EVENTO_ARCHIVO, TIPO_CURSO_EVENTO, INSCRIPCION en MAYÚSCULAS como en el servidor)

Requisito en el servidor: la carpeta `uploads/agenda/` de la RAÍZ del dominio principal debe poder escribirse (se crea sola `adjuntos/` y `archivos/` dentro; es donde ya están las imágenes actuales).

### Agenda: paginación estándar y ícono en la vista Lista (van junto con agenda.js)

- [ ] portal-intranet/views/portalWeb/contenido/agenda.php (encabezado de la Lista con ícono + controles de paginación arriba y abajo; carga js/shared/maintenance-pagination.js, que ya existe en el servidor por Asamblea)
- [ ] portal-intranet/public/assets/css/portalWeb/contenido/agenda.css (estilos del encabezado y del pie de la Lista)

### Bolsa laboral: botón Exportar con filtros

- [ ] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php (el botón "Exportar" escapaba dos veces el enlace; con un filtro activo (estado, tipo o búsqueda) el `&` llegaba como `&amp;`, el parámetro `exportar=csv` se perdía y en vez del CSV descargaba/recargaba la página. Una sola línea: `'href' => e($urlExportar)` pasa a `'href' => $urlExportar`, porque el componente del botón ya escapa el enlace. Solo PHP, sin cambios de BD)

### Bolsa laboral y Usuarios: ícono de la flechita (chevron) de los selects daba 404

Causa: los componentes de select (`renderSelectPrincipal`, etc.) armaban la ruta del ícono con `$basePath`, que dentro de la función llega vacío en el intranet; el navegador pedía `/assets/img/chevron.down.svg` en la raíz del dominio (404) y la flechita no se veía. Ahora, si `$basePath` está vacío, usan `MAIN_SITE_URL` (que apunta a la raíz del dominio principal, donde sí está `assets/img/chevron.down.svg`). Si `$basePath` trae valor (portal-public) no cambia nada. Solo PHP, sin cambios de BD. Los 3 archivos van juntos (la línea cambiada es la de `$dropdownIcon = ...`):

- [ ] includes/public/components/select-principal.php
- [ ] includes/public/components/select-principal2.php
- [ ] includes/public/components/select-secundario.php

Nota (sin cambio de código, solo para tener en cuenta): en el formulario de Bolsa laboral el nombre de la oferta solo admite letras, espacios y `. , : ; ( ) - /` (regla del JS, `bolsa_laboral.js`: no deja poner números, `&`, comillas ni corchetes, p. ej. "Analista de datos 2" o "Redactor & Editor" se rechazan). Se dejó tal cual por ser decisión del sistema original.

### Seguridad - Bolsa laboral: permiso propio por cada acción de la API

Antes: la API de Bolsa laboral (`/api/portalweb/contenido/bolsa_laboral`) solo pedía tener sesión iniciada; cualquier usuario logueado, aunque solo pudiera "ver", podía crear, editar o eliminar ofertas llamando directo a la API. Además `eliminar` aceptaba el id por GET (se podía disparar con un simple enlace). Ahora cada acción exige su permiso (`view` para listar/obtener, `create`, `edit`, `delete`; `guardar` pide `edit` si trae `ol_id` y `create` si no), las escrituras solo se aceptan por POST y se valida que la petición venga de este mismo sitio (anti-CSRF). Solo PHP, sin cambios de BD; los permisos ya existen en la tabla `permiso` (bolsa_laboral: view/create/edit/delete/export). El administrador (cargo 1) sigue pasando siempre.

- [ ] portal-intranet/src/Controllers/PortalWeb/Contenido/BolsaLaboralController.php (método `api()`: reemplaza `requireLogin(...)` por la resolución del permiso + `requireApiPermission(...)`)

### Seguridad - revisión de SQL, XSS y subidas de archivos (portal-intranet)

Resultado de la revisión de inyección SQL: todas las consultas usan parámetros (`?`), PDO con excepciones y sin preparaciones emuladas; no se encontró ninguna inyección. Solo se dejó parametrizada la consulta de reactivación de usuario suspendido en `auth.php` (usaba el id concatenado, aunque venía de la BD).

- [ ] portal-intranet/src/Support/auth.php (una sola consulta: `UPDATE usuario SET usu_estado = 1 ... WHERE usu_id = ?` ahora con parámetro, dentro de `authLogin`)

XSS en Página de inicio: `rotationOrder`, `recognitionSource` y `convenioSource` se guardaban tal como llegaban y luego se imprimían sin escapar dentro de un `<script>`; alguien con permiso de edición podía guardar código que se ejecutaba al abrir la pantalla. Ahora el servicio solo acepta valores de una lista (aleatorio/fijo/secuencial; automatico/manual) y la vista escapa con `json_encode` y `(int)`. Sin cambios de BD. Van juntos:

- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php
- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php

XSS en JavaScript (se insertaban nombres de cargos, nacionalidades, ubigeo, ubicación y tipo de oferta en `innerHTML` sin escapar). Solo JS, sin BD; tras subirlos puede hacer falta Ctrl+F5 por la caché:

- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/usuarios.js (helper `escH` al inicio y aplicado a cargos, nacionalidades, tipos de documento y ubigeo)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/bolsa_laboral.js (helper `escaparTextoBolsa` al inicio; ubicación, tipo, mensaje del aviso y texto de búsqueda)

Bolsa laboral, validaciones del servidor y subidas: el servicio aceptaba cualquier `tipo`, nombre/ubicación con etiquetas HTML o más de 255 caracteres, un "imagen/PDF actual" enviado por el formulario (se podía apuntar a otra ruta) y cualquier archivo con extensión .png/.jpg. Ahora: `tipo` solo de la lista (Tiempo Completo, Medio Tiempo, Prácticas, Freelance, Temporal); nombre, ubicación y enlace máx. 255; nombre y ubicación no admiten `<` ni `>`; la imagen/PDF actual se toma de la BD (del formulario solo se acepta vaciarlo para quitar el archivo); las imágenes se verifican con `getimagesize` (JPG/PNG/WEBP reales); las carpetas nuevas se crean con permiso 0755. Sin cambios de BD:

- [ ] portal-intranet/src/Services/PortalWeb/Contenido/BolsaLaboralService.php

### Nueva publicación: el menú lateral se colapsaba al entrar

Causa: `NuevaPublicacionController` declaraba su subsección como `nueva_publicacion`, que no es una opción del menú; el menú abre y marca el grupo cuyo item coincide con esa subsección, así que al no coincidir ninguno, "Portal web" quedaba cerrado y sin marcar. Ahora usa `publicaciones` (Nueva cuelga de Publicaciones, igual que dice el breadcrumb), y el grupo Portal web > Contenido queda abierto con Publicaciones marcado. Solo PHP, sin cambios de BD.

- [ ] portal-intranet/src/Controllers/PortalWeb/Contenido/NuevaPublicacionController.php

### Nueva publicación: estilo unificado y tildes del formulario

El formulario de "Nueva/Editar publicación" se veía distinto al resto (contenedor propio, título suelto sin ícono, ruta de navegación incompleta) y tenía textos sin tilde. Ahora usa el mismo patrón de las demás páginas (`admin-page`, encabezado con ícono + título + subtítulo, ruta "Dashboard, Portal web, Contenido, Publicaciones, Nueva/Editar" y botón "Volver a publicaciones"), y se corrigieron las tildes de los textos que se muestran. NO se cambiaron los nombres de campo que se guardan en la BD (por ejemplo "Valor titulo", "Tipo de distincion", "Descripcion / Resena", "Mision Vision Valores"), porque otras partes los leen tal cual. Además, el JS ya no usa un selector amplio (`nav span:last-child`) que podía tocar un texto del menú lateral al editar. Sin cambios de BD; tras subirlos puede hacer falta Ctrl+F5 por la caché. Van juntos:

- [ ] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (título y subtítulo de la página por id, y breadcrumb con selector preciso)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (4 textos con tilde: confirmación al eliminar, placeholder del editor, aviso "Modo edición activo", "Sin descripción")

**Imágenes de Nueva/Editar publicación (mismos 2 archivos .js de arriba, no hay archivos nuevos):** en el servidor las imágenes de los adjuntos y fotos salían rotas porque el JS armaba la URL con la base del intranet (`/uploads/multimedia/...` en intranet.cpplambayeque.pe) en vez del dominio principal donde viven esas carpetas; ahora usan `window.__MAIN_SITE_URL` (ya definido en `admin_head.php`, que se alimenta de `MAIN_SITE_URL` del `.env`, ya puesto). Se corrigió `_getAbsoluteImageUrl` / `_gcDisplayMediaUrl`, la miniatura de "Mi multimedia", las fotos de misión/visión, junta directiva y galería de decanos, la foto del colegiado en Reconocimientos (usaba `../../`) y la ruta de los videos subidos. Además, un archivo recién agregado (etiqueta NUEVO) ahora se previsualiza con el archivo local; antes se armaba `/uploads/<nombre>`, una ruta que no existe, y salía rota también en local. No cambia lo que se guarda en la BD.


### Archivos de la raíz (PDF e imágenes) que daban 404 desde el intranet: Mesa de partes, Incorporar colegiados, Miembros vitalicios y Ambientes

Causa: el servidor armaba la URL de cada archivo con `BASE_PATH`, que en el servidor real queda vacío (relativo al subdominio del intranet), así que "Ver" abría `intranet.cpplambayeque.pe/portal-public/mesa_partes_pdf/...` (404 "Ruta no definida"). Esas carpetas viven en la raíz del dominio principal (cpplambayeque.pe). Ahora se arma con `MAIN_SITE_URL` (del `.env`, ya puesto en el servidor). En Mesa de partes e Incorporar colegiados además se codifica cada tramo de la ruta (nombres con espacios, "°", etc., por ejemplo `112_OFICIO N°.-1371-2026-DP-OD-LAMB.pdf` queda `.../112_OFICIO%20N%C2%B0.-1371-2026-DP-OD-LAMB.pdf`). No cambia lo guardado en la BD ni las rutas de los archivos que ya están en el servidor. Solo PHP, sin cambios de BD. Van juntos de dos en dos:

- [ ] portal-intranet/src/Controllers/PortalWeb/GestionOperativa/MesaPartesController.php
- [ ] portal-intranet/src/Services/PortalWeb/GestionOperativa/MesaPartesService.php (codifica cada tramo de la ruta del PDF)
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadosController.php
- [ ] portal-intranet/src/Services/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoService.php (codifica cada tramo de la ruta del PDF)
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiado/MiembrosVitalicios/MiembrosVitaliciosController.php (listar y subir_documento)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/AmbienteService.php (`imagenUrl`: imágenes de los ambientes)


### Banners y accesos rápidos: los botones (editar, eliminar, interruptor) solo aparecían al recargar con F5

Causa: la vista definía los permisos (`window.accesosPermisos`) en un `<script>` ubicado antes del `<body>`. La navegación del menú lateral (AJAX) solo vuelve a ejecutar los scripts que están DESPUÉS de `#adminLayout`, así que al llegar por el menú esos permisos no se definían y el JS asumía "sin permisos" (no dibujaba Editar/Eliminar ni el interruptor). Con F5 la página carga completa y sí funcionaba. Ahora el script de permisos va después de `#adminLayout` y antes de `Banners_AccesosRapidos.js`. Se revisaron todas las vistas: es la única con este defecto. Sin cambios de BD ni de JS; tras subirlo puede hacer falta Ctrl+F5 por la caché.

- [ ] portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php


### Botones oficiales: ✕ Cancelar + ✓ Aceptar en todos los formularios de alta/edición

Pedido del profe: todo el sistema con los botones de la primera imagen (Cancelar con ícono de X, Aceptar con ícono de check, `maintenance-secondary-button` / `maintenance-primary-button`). En el intranet seguían con otro estilo (botones grises/azules redondeados, "Guardar banner", "Guardar", "Actualizar", "Agregar", etc.). Se llevaron al estándar, con texto fijo "Aceptar" (el título del modal ya dice qué se hace): Banners y accesos rápidos (modal de banner y de acceso), Cargos (modal de cargo y de asignación), Agenda (Nuevo, Editar, selector de adjuntos; el modal de Eliminar quedó con el estilo estándar de confirmación), Bolsa laboral (formulario y modal de eliminar), Etiquetas (alta/edición y eliminar), Publicaciones (modal de estado), Ubigeo (modal de región) y Nueva publicación (tarjeta lateral, modal de valores y selector de archivos). Quedan FUERA a propósito (igual que en la convención anterior): los modales de confirmación Activar/Desactivar/Eliminar de las demás pantallas (ya usan el estilo estándar), las decisiones Aprobar/Rechazar y los botones de pantalla completa (Identidad visual, Datos generales, Página de inicio, Asignar permisos). Bolsa laboral no cargaba `mantenimientos.css`; se agregó en `admin_head.php`. Solo PHP/JS/CSS ya existente, sin cambios de BD; tras subirlos hace falta Ctrl+F5 por la caché. Archivos (los marcados "ya listado" aparecen en entradas anteriores: es el mismo archivo, basta una copia en el zip):

- [ ] portal-intranet/views/layout/admin_head.php (agrega mantenimientos.css a bolsa_laboral)
- [ ] portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php (ya listado)
- [ ] portal-intranet/views/portalWeb/configuracion/cargos.php
- [ ] portal-intranet/views/portalWeb/configuracion/etiquetas.php
- [ ] portal-intranet/views/portalWeb/contenido/agenda.php (ya listado)
- [ ] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php (ya listado)
- [ ] portal-intranet/views/portalWeb/contenido/publicaciones.php
- [ ] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php (ya listado)
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/ubigeo.php
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js (ya listado; texto que restaura el botón tras guardar)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (ya listado; textos "Guardar cambios" de Etiquetas)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (ya listado; texto de respaldo "Aceptar")
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/publicaciones.js (texto del botón del modal de estado)
- [ ] portal-intranet/public/assets/js/colegiatura/colegiado/administrar/ubigeo.js (texto del botón del modal de región)


### Modales de confirmación: ícono ✕ en el botón "Cancelar"

Para que todos los modales del intranet queden iguales (✕ Cancelar + botón de acción), se agregó el ícono de X al botón "Cancelar" de los modales de confirmación (Activar/Desactivar, Eliminar, Gestionar, Aprobar/Rechazar, etc.) que lo tenían como texto plano: 79 botones en 48 vistas. No se tocaron los botones de pantalla completa (Identidad visual, Datos generales del colegio, "Cancelar" de la barra de Asignar permisos). Solo cambia el HTML del botón (mismos ids y clases, el JS no se toca); sin cambios de BD. Tras subirlos puede hacer falta Ctrl+F5 por la caché. Archivos (varios ya figuraban antes: es el mismo archivo, basta una copia en el zip):
- [ ] portal-intranet/views/colegiatura/colegiado/MiembrosVitalicios/miembros_vitalicios.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/aseguradora.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/cdl_redes_sociales.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/centro_laboral.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/estado_civil.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/redes_sociales.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/situaciones_laborales.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/tipoGradoAcademico.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/ubigeo.php
- [ ] portal-intranet/views/colegiatura/colegiado/administrar/vinculo_familiar.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/centros_estudio.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/familiar.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/formaciones_profesionales.php
- [ ] portal-intranet/views/colegiatura/colegiado/informacionColegiado/informacion_laboral.php
- [ ] portal-intranet/views/colegiatura/colegiado/sanciones/sanciones.php
- [ ] portal-intranet/views/colegiatura/colegiatura/administrar/categorias.php
- [ ] portal-intranet/views/colegiatura/colegiatura/administrar/estados_habilitacion.php
- [ ] portal-intranet/views/colegiatura/colegiatura/administrar/nacionalidades.php
- [ ] portal-intranet/views/colegiatura/colegiatura/administrar/requisitos.php
- [ ] portal-intranet/views/colegiatura/colegiatura/constancias/generar_constancias.php
- [ ] portal-intranet/views/colegiatura/colegiatura/requisitos/establecer_requisitos.php
- [ ] portal-intranet/views/eventos/administrar/tipo_evento.php
- [ ] portal-intranet/views/eventos/asamblea/asistencias_asamblea.php
- [ ] portal-intranet/views/eventos/asamblea/convocatoria_asamblea.php
- [ ] portal-intranet/views/eventos/eventos/curso_evento.php
- [ ] portal-intranet/views/eventos/eventos/inscripcion.php
- [ ] portal-intranet/views/pagos/administrar/conceptos_cobro.php
- [ ] portal-intranet/views/pagos/administrar/formas_pago.php
- [ ] portal-intranet/views/pagos/administrar/personas.php
- [ ] portal-intranet/views/pagos/administrar/regiones.php
- [ ] portal-intranet/views/pagos/administrar/tipos_comprobante.php
- [ ] portal-intranet/views/pagos/administrar/tipos_documento_identidad.php
- [ ] portal-intranet/views/pagos/colegiado/colegiados.php
- [ ] portal-intranet/views/pagos/trabajadores.php
- [ ] portal-intranet/views/portalWeb/configuracion/etiquetas.php
- [ ] portal-intranet/views/portalWeb/configuracion/permisos.php
- [ ] portal-intranet/views/portalWeb/configuracion/usuarios.php
- [ ] portal-intranet/views/portalWeb/contenido/agenda.php
- [ ] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php
- [ ] portal-intranet/views/portalWeb/contenido/comisiones.php
- [ ] portal-intranet/views/portalWeb/contenido/documentos.php
- [ ] portal-intranet/views/portalWeb/contenido/multimedia.php
- [ ] portal-intranet/views/portalWeb/contenido/publicaciones.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tickets.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tipo_tramites.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tramites.php


### Nueva/Editar publicación: el archivo ya NO se sube al elegirlo (solo al confirmar y guardar)

Problema: en el modal "Subir archivos" (pestaña "Mi computadora"), el archivo se subía al servidor y quedaba en la Biblioteca Multimedia apenas se elegía, y además se agregaba a la lista de adjuntos de la publicación, aunque el usuario no pulsara "Aceptar" (o pulsara "Cancelar"): quedaban archivos sueltos en el servidor. Causa: `nueva_publicacion_api.js` reemplazaba la lógica original del modal (que solo preparaba el archivo) por otra que subía de inmediato. Ahora elegir un archivo solo lo PREPARA: aparece en una lista dentro del modal (con ✕ para quitarlo), "Cancelar" lo descarta sin subir nada, "Aceptar" lo agrega a la publicación (con vista previa local) y el archivo se sube recién al guardar la publicación. Si ya existía uno con el mismo nombre en la Biblioteca Multimedia se reutiliza sin subir. Para las fotos de campos especiales (ej. Reconocimiento) la subida ocurre al pulsar "Aceptar" y mientras tanto el botón queda deshabilitado. Si un archivo falla al subirse al guardar la publicación, ahora se muestra el error (antes se ignoraba en silencio y la publicación quedaba sin ese archivo). Solo JS, sin cambios de BD; tras subirlos puede hacer falta Ctrl+F5. Los 2 archivos ya figuran en entradas anteriores (basta una copia en el zip):

- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (ya listado)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (ya listado; `confirmarArchivos` deshabilita el botón mientras sube)


### Comisiones: ícono centrado en su columna

Pedido del ingeniero: en la tabla de Comisiones el ícono debe ir centrado en su columna. El título de la columna ya estaba centrado, pero el cuadro del ícono (un bloque fijo de 38 px) quedaba pegado a la izquierda porque `text-align` no centra un bloque. Se agregó `margin-inline: auto` solo para ese cuadro dentro de la tabla (el mismo cuadro se usa en el modal de detalle y ahí no cambia). Solo CSS, sin cambios de PHP/JS/BD; tras subirlo puede hacer falta Ctrl+F5 por la caché.

- [ ] portal-intranet/public/assets/css/administracion/gestion_contenido/comisiones_tabla.css


### Columnas con dinero (S/) alineadas a la derecha en todas las tablas

Pedido del ingeniero: toda columna de una tabla que muestre dinero (Precio base, Monto, Saldo, Costo, Multa, Total en los reportes de Pagos) debe ir alineada a la derecha, con su título también a la derecha. Se creó la clase `column-money` en `admin.css` (se carga en todas las pantallas del panel; usa cifras de ancho fijo para que los decimales queden en columna) y se aplicó en el título y en las celdas de: Ambientes (Precio base), Tipo de trámites (Monto), Configuración de constancias (Monto), Asambleas (Multa), Inscripción (Costo), Pagos del colegiado (Saldo pendiente, Monto original, Saldo, Monto), Pagos de eventos (Costo, Saldo, Monto) y los reportes de Pagos de colegiado y de eventos (Monto generado, Monto pagado, Total): en los reportes cada sección declara sus columnas de dinero con la clave `dinero` y `admin_reporte.php` la respeta. Para una columna nueva con dinero basta poner `class="column-money"` en el `th` y en los `td`. Sin cambios de BD; tras subirlos puede hacer falta Ctrl+F5 por la caché. Archivos (algunos ya figuraban antes: es el mismo archivo, basta una copia en el zip):
- [ ] portal-intranet/public/assets/css/shared/admin.css
- [ ] portal-intranet/public/assets/js/colegiatura/colegiatura/administrar/config_constancias.js
- [ ] portal-intranet/public/assets/js/eventos/asamblea/convocatoria_asamblea.js
- [ ] portal-intranet/public/assets/js/eventos/eventos/inscripcion.js
- [ ] portal-intranet/public/assets/js/pagos/colegiado/colegiado_pago.js
- [ ] portal-intranet/public/assets/js/pagos/eventos/gestionar_pagos_eventos.js
- [ ] portal-intranet/public/assets/js/portalWeb/configuracion/ambiente.js
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tipo_tramites.js
- [ ] portal-intranet/src/Controllers/Pagos/Colegiado/ReportesPagosColegiadoController.php
- [ ] portal-intranet/src/Controllers/Pagos/Eventos/ReportesPagosEventosController.php
- [ ] portal-intranet/views/colegiatura/colegiatura/administrar/config_constancias.php
- [ ] portal-intranet/views/eventos/asamblea/convocatoria_asamblea.php
- [ ] portal-intranet/views/eventos/eventos/inscripcion.php
- [ ] portal-intranet/views/layout/admin_reporte.php
- [ ] portal-intranet/views/pagos/colegiado/colegiados.php
- [ ] portal-intranet/views/pagos/eventos/gestionar_pagos_eventos.php
- [ ] portal-intranet/views/portalWeb/configuracion/ambiente.php
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tipo_tramites.php


### Barrido de imágenes y archivos: rutas armadas con la base equivocada en el subdominio del intranet

Revisión de todas las pantallas del intranet (JS, vistas y servicios) buscando imágenes, íconos y PDF pedidos al propio subdominio en lugar de a la raíz compartida (MAIN_SITE_URL). Cuatro arreglos: (1) Documentos institucionales: el botón Descargar abría /uploads/documentos/x.pdf en el subdominio y daba 404; ahora arma la URL con MAIN_SITE_URL (la BD no se toca, la usa el sitio público). (2) Bolsa laboral: la vista previa del logo, al editar sin URL del servidor o al cancelar el selector de imagen, usaba la base del intranet; ahora usa MAIN_SITE_URL. (3) Nueva publicación: el ícono del botón "Nuevo valor" apuntaba a /assets/img/plus_app.svg, que no existe en el intranet; ahora /public/assets/img/plus_app.svg. (4) Ambientes: el ícono del botón "Guardar Cambios" apuntaba a /assets/img/save_app.svg; ahora /public/assets/img/save_app.svg y se agrega ese SVG nuevo dentro de portal-intranet/public/assets/img/ (copia del de la raíz, que no se modifica). Sin cambios de BD; tras subirlos puede hacer falta Ctrl+F5 por la caché. Archivos (algunos ya figuraban antes: es el mismo archivo, basta una copia en el zip; el SVG es nuevo):
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/bolsa_laboral.js
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/documentos.js
- [ ] portal-intranet/views/portalWeb/configuracion/ambiente.php
- [ ] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php
- [ ] portal-intranet/public/assets/img/save_app.svg


### Tipo de trámites: breadcrumb completo

La vista de Tipo de trámites traía el breadcrumb roto desde la migración (sin el contenedor nav y sin "Dashboard > Portal web", con un separador suelto al inicio y la sección "Gestión operativa", aunque el menú la ubica en Configuración). Ahora muestra Dashboard > Portal web > Configuración > Tipo de trámites, igual que Ambientes y las demás. Se revisó el breadcrumb de las 71 páginas del intranet y no hay otra con el mismo defecto. Sin cambios de BD. Archivo (ya figuraba antes: es el mismo archivo, basta una copia en el zip):
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tipo_tramites.php


### Reportes: "Colegiado" y "Eventos" con mayúscula inicial en el breadcrumb

Los reportes de Colegiado, de Pagos del colegiado y de Pagos de eventos mostraban "colegiado" / "eventos" en minúscula en el breadcrumb (el resto del sistema usa Colegiado y Eventos). También se corrigió el encabezado de columna "colegiado / Persona", que ahora es "Colegiado / Persona". Sin cambios de BD. Archivos:
- [ ] portal-intranet/src/Controllers/Colegiatura/Colegiado/Reportes/ReporteController.php
- [ ] portal-intranet/src/Controllers/Pagos/Colegiado/ReportesPagosColegiadoController.php
- [ ] portal-intranet/src/Controllers/Pagos/Eventos/ReportesPagosEventosController.php


### Simulación del servidor real (intranet en otro origen): imágenes y archivos

Se montó una simulación local fiel al servidor: el intranet como subdominio (sin las carpetas uploads/ y assets/ de la raíz) y la raíz como dominio principal (MAIN_SITE_URL), con la misma BD. Se cargaron las 73 páginas, se abrieron los botones de ver/editar de 25 módulos y 19 publicaciones de los 13 tipos de contenido, y se revisaron todas las peticiones. Resultado: todas las páginas y APIs responden 200, sin errores de JavaScript al cargar. Fallos encontrados y corregidos: (1) Misión, Visión y Valores: los íconos de los valores (tabla y ventana Editar valor) se pedían al intranet y daban 404; ahora salen del dominio principal y lo que se guarda no cambia. (2) Nuevo valor / Editar valor lanzaban un error de JavaScript (buscaban un elemento que no existe) y la ventana no abría; ahora abre. (3) Multimedia y publicaciones: 20 rutas de la tabla multimedia traen el prefijo antiguo /portal_cpl_1 (también está en la BD del servidor); el sitio público ya lo quita al mostrarlas, el intranet no, y salían rotas; ahora se quita solo para mostrar (la BD no se toca). (4) Agenda: las rutas de la biblioteca que empiezan por assets/ se armaban con la base del intranet; ahora con el dominio principal. Sin cambios de BD; tras subirlos puede hacer falta Ctrl+F5 por la caché. Archivos (algunos ya figuraban antes: es el mismo archivo, basta una copia en el zip):
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/multimedia.js
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js



### Banners y accesos rápidos: el interruptor publica y un combo numérico ordena (pedido del profe: acabar con el "doble trabajo" con Página de Inicio)

Antes había que activar el banner aquí Y marcarlo con un check en "Página de Inicio" para que saliera en el portal público. Ahora, en "Banners y accesos rápidos": al **activar** un banner se publica al instante (entra al final del orden) y un combo numérico junto al interruptor define la posición en que sale (1 = primero; carrusel y popup se numeran por separado; un banner inactivo no tiene posición). La lista va del más nuevo al más antiguo. En Accesos rápidos, al activar un acceso toma solo el primer lugar libre (1 a 4). "Página de Inicio" ya NO muestra las secciones "Carrusel noticias" ni "Publicidad Pop-up" (se administran solo en Banners). Al apagar un banner, su tarjeta no salta en el momento; al recargar o volver a entrar, los desactivados pasan al final de la lista. Los combos de orden usan el combo estándar del sistema (cs-select, versión compacta). **Sin cambios de BD** (usa ban_orden, que ya existía). Estos archivos van juntos (los 2 últimos son nuevos respecto a la primera versión de este lote):

- [ ] portal-public/home/index.php (RAÍZ del portal público: el carrusel y el popup muestran los banners ACTIVOS ordenados por ban_orden, sin depender de las selecciones de Página de Inicio; si no se sube este archivo, el portal sigue mostrando solo lo marcado con check)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/BannerRepository.php (lista del más nuevo al más antiguo, posición de cada banner activo, renumeración al activar/desactivar/cambiar de tipo/eliminar)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/BannerService.php (método cambiarOrden)
- [ ] portal-intranet/src/Controllers/PortalWeb/Configuracion/BannerAccesoRapidoController.php (acción nueva `cambiar_orden_banner`, permiso "edit")
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/AccesoRapidoRepository.php (activar un acceso le asigna el primer lugar libre 1-4)
- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js (combo de orden en cada banner, avisos del interruptor; Ctrl+F5 tras subirlo)
- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (quita los paneles de Carrusel y Pop-up)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php (las secciones Carrusel y Pop-up ya no existen aquí)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/PaginaInicioRepository.php (sin cambios netos respecto al original; puede omitirse si el profe ya tiene el actual)
- [ ] portal-intranet/public/assets/js/shared/custom-select.js (ARCHIVO COMPARTIDO: agrega `window.CustomSelect.refrescar()` para estilizar combos pintados por JS; no cambia nada de lo que ya hacía; Ctrl+F5 tras subirlo)
- [ ] portal-intranet/public/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css (estilo compacto `.orden-combo` del combo de orden)
- (portal-public/home/index.php: además de lo anotado arriba, el carrusel y el popup ya no consultan hc_activo, porque Página de Inicio ya no tiene su interruptor)


### Banners, popups y accesos rápidos: orden DESCENDENTE (el número más alto sale primero) — actualización del lote anterior

Cambio pedido por el docente: en la lista y en el portal público sale primero el número más alto (N ... 1); al activar uno toma el número más alto y queda primero; al cambiar un número en el combo las tarjetas se reordenan solas; los desactivados pasan al final solo al recargar o volver a entrar (al apagar uno no salta). Funciona igual para banners, popups y accesos rápidos. Los accesos rápidos ya no se limitan a 4 lugares ni usan portal_home_seleccion: su orden está en `ar_orden`, igual que los banners (`ban_orden`). **Sin cambios de BD.** Importante: como el orden pasa a ser descendente, el orden que tenían hoy los accesos en el portal se invierte (antes salía el 1 primero); se acomoda con los combos. "Página de Inicio" deja también la sección de Accesos rápidos (solo conserva Reconocimientos y Convenios). Archivos de este cambio (los ya listados arriba se vuelven a subir en su versión nueva):

- [ ] portal-public/home/index.php (carrusel, popup y accesos: activos ordenados por número descendente; ya no dependen de Página de Inicio)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/BannerRepository.php
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/AccesoRapidoRepository.php (reescrito: usa ar_orden)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/AccesoRapidoService.php (cambiarOrden)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php (ya sin secciones de Carrusel, Pop-up ni Accesos)
- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (solo Reconocimientos y Convenios)
- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js (orden descendente, reordenamiento automático, desactivados fijos hasta recargar)


### Combos: todo el intranet con el mismo diseño (combo estándar cs-select)

Revisión de todos los `<select>` del intranet (65 pantallas, 262 combos): los que aún usaban un diseño propio (flecha manual, bordes distintos, selects nativos) pasan al combo estándar del sistema. Sin cambios de BD; tras subirlos hacer Ctrl+F5. Los cambios son solo de presentación; el valor y los eventos de cada combo siguen funcionando igual.

- [ ] portal-intranet/views/portalWeb/configuracion/ambiente.php (combos de Estado en Nuevo y Editar)
- [ ] portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php (3 filtros y el tipo de banner)
- [ ] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php (colegiado, tipo de distinción y periodo de gestión)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (junta, decanos y tipo de campo: se arman por código; se quita el buscador manual de colegiados porque el combo estándar ya trae buscador)
- [ ] portal-intranet/public/assets/css/portalWeb/contenido/public.css (ancho de los combos dentro de las filas de periodos y de campos)
- [ ] portal-intranet/views/portalWeb/configuracion/usuarios.php (combos del formulario con la opción `estandar`)
- [ ] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php (ídem)
- [ ] includes/public/components/select-principal.php (ARCHIVO COMPARTIDO con el sitio público, en la RAÍZ: agrega la opción `estandar` desactivada por defecto; el sitio público no cambia en nada)


### CORRECCIÓN (pedido del docente): Accesos rápidos mantiene el límite de 4 y su sección en Página de Inicio (orden 4,3,2,1)

El docente confirmó que los accesos rápidos siguen limitados a 4 lugares. Por eso, de la sección anterior ("orden descendente") **solo aplica a banners y popups**; los accesos rápidos quedan como antes: 4 lugares (1 a 4), orden en `portal_home_seleccion`, "Página de Inicio" conserva su sección de Accesos rápidos (Acceso 1 a 4) y, al activar un acceso, toma el primer lugar libre (1 a 4; si ya están los 4 llenos queda activo sin lugar). Lo que se conserva para accesos: el combo con el diseño estándar y que los desactivados pasan al final solo al recargar. Las entradas de esa sección que dicen "Accesos" y "AccesoRapidoRepository (reescrito: usa ar_orden)" ya NO aplican: los archivos de accesos son los de esta lista (versión final):

- [ ] portal-public/home/index.php (carrusel y popup: número descendente; accesos: como antes, con sus 4 lugares de Página de Inicio)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/AccesoRapidoRepository.php (activar toma el primer lugar libre 1-4)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/AccesoRapidoService.php
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php (sin Carrusel ni Pop-up; con Accesos, Reconocimientos y Convenios)
- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (ídem)
- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js

Detalle final de Accesos rápidos (reemplaza lo anterior sobre su orden): se ordenan 4, 3, 2, 1 — el lugar MÁS ALTO sale primero, en la lista y en el portal público (que respeta el orden de los combos). Máximo 4 lugares. Elegir un número en el combo recorre a los demás; activar un acceso le da el lugar más alto (primero) si hay lugar libre; con los 4 llenos queda activo sin lugar ("-"); el "-" quita el lugar sin desactivarlo. En "Página de Inicio" los selects de Acceso 1 a 4 usan el combo estándar (Acceso 1 = lugar 1 = el último en salir en el portal). Archivos adicionales de este ajuste (además de los 6 de arriba):

- [ ] portal-intranet/public/assets/js/shared/custom-select.js (versión final: además de `window.CustomSelect.refrescar()`, el combo respeta las opciones con el atributo `hidden`)


### Banners: con "Todos los tipos" también los desactivados van carrusel primero y luego popup

Orden completo de la lista: activos carrusel → activos popup → desactivados carrusel → desactivados popup (dentro de cada grupo, activos por número descendente y desactivados del más nuevo al más antiguo). Solo cambió una línea del ordenamiento en:

- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/BannerRepository.php (ya listado arriba; se vuelve a subir en su versión final)

### Nueva / Editar publicación: "Fecha de programación *" visible en TODOS los estados

Antes el campo solo aparecía con el estado "Programado". Ahora se muestra con Borrador, Publicado y Programado; se completa solo con la fecha y hora actuales y se puede cambiar a mano (si el usuario la cambia, ya no se vuelve a reemplazar al cambiar de estado). Al editar muestra la fecha guardada (si no hay, la actual). Borrador y Publicado ahora guardan la fecha indicada en `pub_fecha_pub`; Programado conserva su validación (debe ser futura). Para los eventos, la fecha del evento solo se usa si el usuario no tocó la fecha. Sin cambios de BD; Ctrl+F5 tras subir:

- [ ] portal-intranet/views/portalWeb/contenido/nueva_publicacion.php (ya listado; el bloque de fecha ya no está oculto y su texto de ayuda cambia según el estado)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (ya listado)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (ya listado)

Ajuste a lo anterior (mismos 2 archivos .js, no hay archivos nuevos): (1) con "Programado" la fecha se sugiere 1 hora después de la actual (editable) para que no dé el error de "debe ser futura" si no se toca; (2) "Publicado" con fecha futura se bloquea con un aviso que indica usar "Programado" (el portal público no filtra por fecha y lo mostraría ya, fijado arriba); (3) el texto de ayuda del campo cambia según el estado y, si el tipo es Evento, avisa que se usa la fecha del evento si no se cambia la fecha.
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (ya listado)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (ya listado)
