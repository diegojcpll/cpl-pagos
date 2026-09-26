# Auditoría de Unificación — Panel Administrativo (Fase 2)

Basada en [GUIA_DISENO_INTRANET.md](GUIA_DISENO_INTRANET.md). Revisión hecha por código (grep sobre todo `portal-admin/`
y sus CSS), no visual — antes de tocar cada página, ábrela y confirma contra el checklist de la guía.

---

## U. `tramites.php` (Gestión Operativa) — conversión estructural completa a la arquitectura de

`categorias.php` (completado)

Tercera página convertida fuera de "Contenido" (después de Mesa de Partes y Tickets, secciones S y T). **Diferencia
clave con esas dos**: `assets/css/tramites.css` (1387 líneas) SÍ es un archivo verdaderamente compartido — confirmado
por grep, `tipo_tramites.php` (el CRUD de tipos de trámite) reutiliza la misma arquitectura vieja (`.tramites-page`,
`.modal-backdrop`, `.tramite-chip`, `.tramites-table`, etc.) para sí mismo. Por eso, a diferencia de `mesa_partes.css`/
`tickets.css` (que sí se pudieron eliminar), **`tramites.css` se dejó completamente intacto** — `tipo_tramites.php` lo
sigue cargando sin ningún cambio. El nuevo `assets/css/tramites_admin.css` es la única hoja que carga
`portal-admin/views/portalWeb/gestionOperativa/tramites.php` de aquí en adelante. Verificado en vivo después de la
conversión:
`tipo_tramites.php` sigue
funcionando exactamente igual.

**Qué cambió (mismo patrón que Mesa de Partes/Tickets):**

- Era 100% server-render clásico: `<form method="POST">` con recarga completa para las 5 acciones
  (en_revision/aceptar/rechazar/observar/eliminar), `onclick="..."` inline, **todo su JS embebido inline en el propio
  archivo PHP** (no en un `.js` separado — `assets/js/tramites.js` ya existía pero era código muerto, confirmado por
  grep: nadie lo cargaba), un endpoint AJAX de detalle (`?action=obtener_detalle`) embebido en el mismo archivo, y sin
  paginación real. Se reemplazó por el mismo patrón AJAX del resto del panel: `api/tramites.php` (nuevo) sirve `listar`/
  `detalle`/`gestionar`/`eliminar`, y `assets/js/tramites.js` pasó de ser código muerto al JS real de la página.
- Las 5 tarjetas de indicadores (Pendiente/En revisión/Observados/Rechazados/Aprobados) se conservaron y se agregó una
  sexta ("Total"), mismo criterio que Tickets. Son un atajo sobre el `<select>` "Estado", igual patrón que Mesa de
  Partes/Tickets.
- El modal "Ver detalle" trae la lógica SQL más compleja de las 3 conversiones: distingue entre un postulante de
  colegiatura (`TRAMITE_COLEGIATURA`), un colegiado ya registrado (`usuario`+`PERSONA`) o un cliente (`CLIENTE`),
  mostrando una de dos tarjetas condicionales según el caso — esa lógica se migró tal cual del endpoint embebido
  original a `api/tramites.php`, sin alterarla.
- La grilla clave-valor del detalle reutiliza `.maintenance-detail-*`, ya subida a `mantenimientos.css` en la conversión
  de Tickets — ninguna duplicación nueva.

**Dos bugs de seguridad reales, encontrados y corregidos, en
`portal-public/servicios_tramites/colegiatura_formulario.php`** (formulario público, sin autenticación):

- [x] **Unrestricted file upload**: no había ninguna validación de extensión ni tipo MIME en la subida de documentos de
  colegiatura — solo se validaba el tamaño. Cualquier visitante podía subir un `.php` (u otro ejecutable) directo a
  `uploads/tramites/`, una carpeta servible por URL — acceso directo a ese archivo es RCE. Se agregó una whitelist de
  extensión (jpg/jpeg/png/gif/webp/pdf) + verificación cruzada del MIME real, mismo patrón ya usado en
  `api/multimedia.php`.
- [x] **XSS almacenado**, mismo patrón ya corregido en `insert_mesapartes.php` (sección S): el nombre de archivo solo
  pasaba por `basename()` + reemplazo de espacios, sin limpiar caracteres HTML/JS. Se sanitiza con el mismo regex
  `[^a-zA-Z0-9_-]` → `_` ya usado en `documentos.php`/`multimedia.php`/el otro flujo de subida de trámites
  (`portal-colegiado/tramites/index.php`, que ya estaba bien). Probado en vivo con el payload
  `"><img src=x onerror=alert(1)>.pdf` insertado directo en la BD: el modal de detalle lo muestra como texto inerte.

**Dos bugs del propio trabajo de conversión, encontrados en las mismas pruebas y corregidos antes de comitear**
(documentados por transparencia, no por generar ruido — ambos se detectaron y arreglaron en la misma sesión, antes de
que llegaran a `main`): la tarjeta "Total" nunca se actualizaba (variable JS olvidada); `.field-hidden` (usada por el
loader y las 2 tarjetas condicionales del modal de detalle) no tenía ninguna regla CSS en los archivos que la página
nueva carga — se agregó al final de `tramites_admin.css` para que gane la cascada sobre `.tramite-resumen-card` (misma
especificidad, la que se declara después gana).

Verificado en vivo con 2 trámites de prueba (uno normal con usuario registrado, uno de colegiatura con el payload XSS —
ambos eliminados de la BD al terminar, sin tocar el único trámite real existente): listado, búsqueda, filtro por Estado,
las 6 tarjetas sincronizadas, Limpiar, aceptar con comentario persistido, eliminar (incluido el registro hijo de
`TRAMITE_COLEGIATURA`), las 2 tarjetas condicionales alternándose correctamente, paginación Todos/5/10/15, combo box en
rojo institucional; `tipo_tramites.php` retested después, sin cambios; sin errores de consola; `php -l`/`node --check`
sin errores.

---

## T. `tickets.php` (Gestión Operativa) — conversión estructural completa a la arquitectura de

`categorias.php` (completado)

Segunda página convertida fuera de "Contenido" (después de Mesa de Partes, sección S) — a diferencia de lo anotado en
D-bis/D-ter ("Tickets es hermano real de Bolsa Laboral/Trámites, no se convierte"), esa nota quedó desactualizada en
cuanto se decidió extender la conversión completa también a Mesa de Partes: mismo criterio, mismo alcance. Igual que en
esa sección, tenía una intervención previa (línea vieja de este mismo archivo) con solo fixes de seguridad puntuales
sobre la arquitectura original — este trabajo va un paso más allá y la convierte del todo.

**Qué cambió (mismo patrón que Mesa de Partes):**

- Era 100% server-render clásico: `<form method="POST">` con recarga completa para las 5 acciones
  (aceptar/observar/rechazar/derivar/eliminar), `onclick="..."` inline con IDs de PHP interpolados para abrir modales y
  el menú "···", y **sin paginación real** — se pintaban TODOS los tickets de una sola vez y el filtrado (búsqueda + 2
  `<select>`) era 100% client-side con `row.style.display`. Se reemplazó por el mismo patrón AJAX del resto del panel:
  `tickets.php` es solo marcado, `api/tickets.php` (nuevo) sirve `listar`/`gestionar`/`eliminar` vía `fetch()`, con el
  mismo motor de paginación client-side de `categorias.js`.
- Las 4 tarjetas de indicadores (Total/Pendientes/Aceptados/Observados) se conservaron y se completaron a 6, agregando
  Derivados/Rechazados — el CSS original ya tenía `.ticket-stat-card__icon--derivado`/`--rechazado` definidos pero nunca
  llegaron a usarse en el HTML (el grid de `repeat(6, ...)` quedaba con 2 huecos vacíos). Igual que en Mesa de Partes,
  las tarjetas ahora son un atajo real: al hacer clic fijan el `<select>` "Estado" y disparan `change` para que el combo
  institucional (`custom-select.js`) se sincronice también.
- El menú "···" desplegable por fila se migró a los mismos íconos en línea (`.row-actions--inline`) que el resto del
  panel.
- Los 3 modales (ver detalle, y los 2 formularios de acción — antes uno genérico reusado por JS para las 4 acciones de
  estado, y otro aparte para eliminar) se migraron a `.maintenance-modal`, mismo modal "Gestionar" unificado que ya usa
  Mesa de Partes.
- `assets/css/tickets.css` (629 líneas, exclusivo de esta página — confirmado por grep) se eliminó por completo; lo
  específico que sigue vivo (las 6 tarjetas) se movió a `assets/css/tickets_admin.css`, mucho más corto.
- La grilla clave-valor del modal "Ver detalle" (`.mesa-detail-grid`/`__field`/`__label`, hasta ahora solo en
  `mesa_partes_admin.css`) se subió a `mantenimientos.css` como `.maintenance-detail-*` — es genérica, no específica de
  Mesa de Partes, y Tickets ya la necesitaba también. `mesa_partes.php`/`mesa_partes_admin.css` se actualizaron a los
  nombres nuevos para no duplicar la regla.

**Dos bugs funcionales reales, encontrados y corregidos:**

- [x] El modal "Gestionar ticket" ya pedía **Observación** y **Área destino** en el formulario, pero `ticket_soporte` no
  tenía columnas para guardarlos — el `UPDATE` original solo tocaba `tic_estado`, así que lo que el usuario escribía se
  perdía en silencio en cada envío. Se agregaron `observacion` (text) y `area_destino` (varchar), igual que ya tiene
  `MESA_PARTES` (confirmado con el usuario antes de tocar el esquema).
- [x] `tic_categoria` guarda el **nombre** de la categoría, no su id (`portal-colegiado/soporte/index.php` arma el
  `<option value="...">` con `cat_tic_nombre`, no `cat_tic_id`) — pero tanto el código original como mi primer borrador
  de la API hacían `LEFT JOIN categoria_ticket c ON c.cat_tic_id = t.tic_categoria`, comparando un entero contra un
  texto. Esa condición nunca es verdadera, así que **todo** ticket mostraba "Sin categoría" sin importar cuál hubiera
  elegido el usuario en el formulario público — un bug silencioso en producción desde que existe la página. Corregido
  usando `t.tic_categoria` directo, sin el join roto.

**Mejora de paso:** el solicitante mostraba solo `Usuario #123` (el `usu_id` crudo). Se agregó
`LEFT JOIN usuario u ON u.usu_id = t.usu_id LEFT JOIN persona p ON p.per_id = u.per_id` para mostrar el nombre real, con
el mismo fallback a `Usuario #123` si la persona no tiene nombre cargado.

Verificado en vivo con 3 tickets de prueba (creados y eliminados de la base de datos al terminar, distintas
categorías/estados): listado real con nombre de solicitante y categoría correctos, búsqueda, filtro por Estado y por
Categoría, las 6 tarjetas sincronizadas con el `<select>` Estado en ambos sentidos, Limpiar, aceptar (observación
confirmada en la BD), derivar (con su propia validación — no deja confirmar sin área destino — y área destino confirmada
en la BD), eliminar (confirmado en la BD), paginación Todos/5/10/15, combo box en rojo institucional en los 5 `<select>`
de la página; sin errores de consola; `php -l`/`node --check` sin errores.

---

## S. `mesa_partes.php` (Gestión Operativa) — conversión estructural completa a la arquitectura de

`categorias.php` (completado)

Primera página convertida fuera de "Contenido" — pertenece a "Gestión Operativa" y compartía clases visuales
(`.tramite-chip`, `.tramites-table`) con dos páginas hermanas (`tramites.php`, `tipo_tramites.php`), pero cada una carga
su **propio** archivo CSS (confirmado con grep antes de tocar nada), así que convertir esta no afecta a las otras. A
pedido explícito del usuario, se conservaron las 3 tarjetas de indicadores de arriba (Total solicitudes / Persona
natural / Persona jurídica) — todo lo demás (header, filtros, tabla, paginación, modales) se migró al sistema
`maintenance-*`.

**Qué cambió:**

- La página era 100% server-render clásico: consultaba la BD, paginaba (`LIMIT`/`OFFSET` vía `?pagina=`) y procesaba las
  acciones (aceptar/observar/rechazar/derivar/eliminar) con un `<form method="POST">` que recargaba la página entera. Se
  reemplazó por el mismo patrón AJAX del resto del panel: `mesa_partes.php` ahora es solo marcado, y un
  `api/mesa_partes.php` nuevo (no existía) sirve `listar`/`gestionar`/`eliminar` vía `fetch()`, con paginación
  client-side igual que categorias.js.
- Las 3 tarjetas de indicadores se mantuvieron (a pedido del usuario) pero además se les **arregló una función que nunca
  llegó a conectarse**: tenían `cursor:pointer`, efecto hover y un atributo `data-tipo`/`.is-active` claramente pensados
  para filtrar por tipo de persona al hacer clic — pero ningún script las escuchaba. Se les agregó el listener real; de
  paso se quitó el `<select>` de "Tipo de persona" que hacía exactamente lo mismo de forma redundante.
- Las acciones de fila (antes un botón "Ver" + un menú "···" con 5 opciones) se migraron a hasta 6 íconos en línea
  (`.row-actions--inline`), mismo patrón que Categorías/Comisiones/Documentos/Publicaciones.
- Los 3 modales (accionar, eliminar, y el modal de detalle que ya existía) se migraron a `.maintenance-modal`. Los 4
  flujos de acción (aceptar/observar/rechazar/derivar) — antes con su propia lógica cada uno — se unificaron en un solo
  modal "Gestionar solicitud" que cambia título/descripción/botón/campos según la acción (igual al modal de estado de
  `publicaciones.php`).
- `assets/css/mesa_partes.css` (1295 líneas, exclusivo de esta página — confirmado que ninguna otra la carga) se eliminó
  por completo; lo que sigue vivo (tarjetas de indicadores, visor de PDFs adjuntos) se movió a un archivo nuevo y mucho
  más corto, `assets/css/mesa_partes_admin.css`.
- Se agregó a `mantenimientos.css` una regla para `<textarea>` dentro de `.maintenance-form__group` — no existía ninguna
  (ni aquí ni en ningún archivo CSS compartido), así que el textarea de "Descripción general" en `comisiones.php`
  llevaba desde su conversión sin el mismo estilo que sus campos vecinos. Corregido de paso.

**Hallazgo de seguridad serio, encontrado y corregido (con la autorización general del usuario para este tipo de
casos):**

- [x] **XSS almacenado real, explotable por cualquier visitante sin cuenta**: el formulario público de Mesa de Partes
  (`portal-public/servicios_tramites/mesa_partes.php` → `core/Insercion_datos/insert_mesapartes.php`) guardaba el nombre
  del PDF adjunto tal como lo mandó el navegador — solo con `basename()`, que quita la ruta pero no limpia el nombre en
  sí. Un archivo subido con un nombre como `"><img src=x onerror=alert(1)>.pdf` quedaba guardado así, tanto en el disco
  como en `MESA_PARTES.rutas_pdf`. El modal de detalle del panel admin insertaba ese nombre directo en `innerHTML` sin
  escapar — cualquier admin que abriera el detalle de esa solicitud ejecutaba el script del atacante en su propia
  sesión. Corregido en dos capas: (1) `insert_mesapartes.php` ahora limpia el nombre del archivo igual que
  `documentos.php`/`multimedia.php` (solo letras, números, `_` y `-`); (2) el nuevo `mesa_partes.js` escapa todo con
  `escaparHtml()` antes de insertarlo en el HTML, como defensa adicional aunque el nombre ya venga limpio. **Probado en
  vivo**: se insertó un registro de prueba con ese payload exacto directo en la base de datos (simulando un archivo
  subido antes de la corrección) y se confirmó que el modal de detalle lo muestra como texto inerte, sin ejecutar nada.
- [x] **Path traversal en el borrado de archivos**: al eliminar una solicitud, el código borraba el PDF físico usando
  `ltrim($ruta, '/')` — eso solo quita barras al inicio, no secuencias `../`, así que una ruta manipulada podría haber
  borrado archivos fuera de la carpeta de subidas. La nueva `api/mesa_partes.php` resuelve la ruta con `realpath()` y
  verifica que quede *dentro* de `portal-public/mesa_partes_pdf/` antes de borrar cualquier archivo.
- [x] **Mismo patrón ya visto en `api/publicaciones.php`**: los permisos se comprobaban con `requireLogin()`, que
  **redirige** (no responde JSON) a quien no tiene sesión — para un endpoint AJAX eso rompe el `fetch()` del cliente con
  la página de login en HTML en vez de un error legible. Se corrigió acá y, de paso, se encontró y corrigió el mismo bug
  ya en producción en `api/multimedia.php` (no se había notado porque nunca se probó esa API sin sesión).

Verificado en vivo: listado real, búsqueda, filtro por tipo de persona (ahora funcional desde las tarjetas), las 4
acciones de gestión (aceptar/observar/rechazar/derivar, incluyendo el campo "Área destino" que solo aparece para
derivar) probadas con una solicitud de prueba, eliminación (con limpieza real del archivo en disco), paginación con
selector de tamaño sincronizado; `php -l`/`node --check` sin errores; petición sin sesión a `api/mesa_partes.php` y a
`api/multimedia.php` verificada con `curl` (ambas devuelven JSON limpio, no un redirect).

---

## R. `publicaciones.php` — conversión estructural completa a la arquitectura de `categorias.php` (completado)

Mismo criterio que las secciones O, P y Q. Esta era la página con más deuda técnica acumulada de "Contenido": la lógica
del listado vivía repartida en 3 archivos JS distintos que se pisaban entre sí (`contenido.js` con funciones "de
ejemplo" originales, `publicaciones_api.js` con una segunda versión que sí conecta a la API y sobreescribe `onclick` de
botones en `DOMContentLoaded`, y `publicaciones_fixes.js` con una tercera versión de `pubAbrirModalEstado`/
`pubCerrarModalEstado`/`pubGuardarEstadoModal` que apuntaba a un modal (`#pub-modal-estado`) que **ya no existe en el
HTML actual** — código muerto que ganaba por orden de carga sobre la versión de `contenido.js` sin que nadie lo notara
porque las filas reales nunca la invocan). `public.css` tenía además todo un bloque duplicado tres veces, literalmente
pegado como `/* publicaciones_fixes.css — Agregar al final de public.css */`.

**Qué cambió:**

- Toda la lógica del listado se consolidó en un único archivo nuevo y limpio, `assets/js/publicaciones.js`, con el mismo
  motor de paginación de `categorias.js`/`comisiones.js`/`documentos.js`/`multimedia.js` (antes el listado no paginaba:
  traía hasta 60 filas fijas por un `LIMIT 60` en el PHP y las pintaba todas). `publicaciones.php` ya no consulta la
  base de datos directamente — igual que el resto de páginas convertidas, es solo marcado y la JS trae los datos reales
  vía `api/publicaciones.php?action=listar`.
- Se eliminó la **vista de tarjetas**, que llevaba tiempo completamente muerta: tenía su propio botón de alternar vista
  (`setVista()`) pero ningún elemento del HTML lo llamaba, y su CSS la fijaba en `display:none` de forma permanente
  (`#vista-tarjetas { display: none; }`, sin ninguna regla que la revirtiera). Nadie podía llegar a verla.
- Header, buscador, filtros (tipo/estado/orden, antes con un dropdown personalizado `cselect` propio de esta página) y
  tabla migrados al sistema `maintenance-*`. El filtro de tipo ahora se llena dinámicamente desde
  `api/tipo_contenido.php` en vez de tener una lista fija — de paso destapó que el mapa de íconos/colores por tipo
  estaba desactualizado: tenía `"Historia y Resena"` y `"Junta Directiva"` (nombres viejos) y `"Cursos"` (que ya ni
  existe), pero la base de datos real usa `"Historia"`, `"Consejo Directivo"` y tiene 5 tipos más sin ningún ícono/color
  asignado (`Pronunciamientos`, `Videos`, `Opinión`, `Simbología Institucional`, `Tribunal de honor`) que caían todos en
  el chip morado genérico de "Noticias". Se corrigió el mapa completo contra los 15 tipos reales de la tabla
  `tipo_contenido`.
- El menú "···" desplegable por fila se migró a los mismos íconos en línea (`.row-actions--inline`) que usan
  Categorías/Comisiones/Documentos — hasta 4 acciones (Editar, Duplicar, Cambiar estado, Eliminar), cada una mostrada
  solo si el usuario tiene el permiso correspondiente (Publicaciones tiene 5 permisos independientes:
  view/create/edit/duplicate/change_status/delete, más granular que el resto de módulos).
- El modal de "Cambiar estado" (antes 2 modales separados — uno para uno, otro para varios, ambos con lógica duplicada)
  se unificó en un solo modal `.maintenance-modal` con un `<select>` real (Publicado/Borrador/Programado — "Programado"
  se dejó deshabilitado en el `<select>`, tal como ya estaba marcado "Propuesta - No disponible" en el código original;
  no es un bug, es una función pendiente real). El modal de "Eliminar" (antes también 2 modales separados) se unificó
  igual, mismo patrón que en Comisiones/Documentos/Multimedia.
- `assets/css/public.css` (2674 líneas, compartido con `nueva_publicacion.php`) quedó reducido a lo que **esa otra
  página** todavía usa (`.cselect*`, `.modal-overlay`, `.toggle-*`, `.tag-item`, campos por tipo, etc. — confirmado con
  grep antes de tocar nada). Todo lo que solo usaba el listado viejo (`.pub-table`, `.chip`/`.chip-tipo`/`.chip-*`,
  `.avatar`, `.view-btn`, `.btn-dots`, `.sel-bar`, `.btn-sm`, `.dropdown-pub`/`.dd-item`/`.dd-sep`, y el bloque
  triplicado de `.modal-overlay-pub`) se eliminó — más de 600 líneas muertas. Lo específico de esta página que sigue
  vivo (chip de tipo con color, avatar, barra de selección múltiple) se movió a un archivo nuevo,
  `assets/css/publicaciones_admin.css`.

**Mejoras de calidad aplicadas de paso en `api/publicaciones.php`** (solo en las acciones que usa el listado — `crear`/
`editar`/`obtener` son de `nueva_publicacion.php` y no se tocaron, para no arriesgar esa página que queda pendiente de
su propia revisión):

- [x] **Hallazgo de seguridad real: `cambiar_estado_multiple` no tenía ninguna verificación de permisos** — a diferencia
  de su versión individual (`cambiar_estado`, que sí exigía `change_status`), la acción masiva quedó sin ese chequeo
  cuando se agregó al final del archivo. Cualquier visitante sin sesión podía cambiar el estado de cualquier publicación
  del sitio público con una sola petición POST. Corregido.
- [x] **Bug real de estructura en el `switch`**: el caso `default` (acción no reconocida) no tenía `break` y caía
  directo dentro de `case 'cambiar_estado_multiple'` — cualquier acción inválida o mal escrita devolvía **dos o tres
  respuestas JSON concatenadas** en vez de una, rompiendo cualquier cliente que intentara parsear la respuesta. Se
  reordenó el `switch` dejando `default` al final, con su `break`.
- [x] **Otro hallazgo real, ya en el código original**: los permisos se verificaban con `throw new Exception(...)`, pero
  el único `catch` del archivo es `catch (PDOException $e)` — una `Exception` genérica nunca es atrapada por eso, así
  que cualquier intento sin permisos terminaba en un error fatal de PHP sin capturar (página en blanco o traza de error)
  en vez de la respuesta JSON `{ok:false}` esperada. Se cambió al mismo patrón usado en el resto de módulos
  (`http_response_code(403)` + `echo` + `exit` antes de entrar al `try`), probado en vivo con una petición sin sesión.
- [x] `eliminar`: se agregó verificación de existencia (404) y de `rowCount()` tras el `DELETE` (409), mismo patrón que
  el resto de módulos.
- [x] `eliminar_multiple` y `cambiar_estado_multiple`: ahora informan la cantidad *realmente* afectada (`rowCount()`) en
  vez de simplemente devolver `count($ids)`, que podía mentir si algún id ya no existía.
- [x] Mensaje de error crudo al cliente (`'Error BD: ' . $e->getMessage()`) reemplazado por mensaje genérico +
  `error_log()`.

**Encontrado pero fuera de alcance de esta tarea (anotado para una futura revisión de `nueva_publicacion.php`):** esa
página no llama a `requirePermission()` en absoluto — solo exige sesión iniciada (`requireLogin()`), sin comprobar que
el usuario tenga permiso de crear/editar publicaciones. La API sí lo comprueba correctamente (y ahora ya no se cae si
falla), así que no hay una vulnerabilidad real de datos, pero un usuario sin permisos podría abrir el formulario
completo antes de que la API rechace el guardado. No se tocó `nueva_publicacion.php` en esta pasada.

Verificado en vivo: listado real (161 publicaciones), búsqueda, filtro por tipo (incluyendo los 5 tipos que antes no
tenían ícono/color propio), filtro por estado, 5 criterios de ordenamiento, paginación con selector de tamaño
sincronizado arriba/abajo, cambio de estado individual y masivo, duplicar, eliminación individual y por lote
(publicaciones de prueba creadas vía API, confirmadas eliminadas de la base de datos al final), enlace "Editar"
verificado contra `nueva_publicacion.php` real; `php -l`/`node --check` sin errores; petición sin sesión a
`cambiar_estado_multiple` y a una acción inexistente verificadas con `curl` para confirmar ambos bugs de la API
corregidos.

**Ajuste post-entrega (reporte del usuario: la tabla obligaba a hacer scroll horizontal):** causa real:
`.maintenance-data-table` (compartida por todos los mantenimientos) usa `table-layout: auto` — con 8 columnas y dos de
texto variable (título, autor), el navegador ignoraba por completo los anchos por porcentaje ya definidos y expandía
cada columna al ancho completo de su contenido sin cortar, forzando la tabla entera a ~2500px. Se agregó
`table-layout: fixed` **solo** a `.maintenance-data-table--publicaciones` (sin tocar la regla base, para no arriesgar
las tablas ya probadas de Categorías/Comisiones/Documentos) más truncado real con "..." y tooltip nativo (`title`) en
título, tipo y autor — las 3 columnas con contenido de longitud variable. Verificado en vivo: la tabla ahora mide
exactamente el ancho de su contenedor (antes 2509px, ahora 1000px en una ventana de 1280px) sin scroll horizontal, con
los textos largos cortados y el texto completo disponible al pasar el mouse; búsqueda, filtros y paginación siguen
funcionando igual después del cambio.

---

## Q. `multimedia.php` — conversión estructural completa a la arquitectura de `categorias.php` (completado)

Mismo criterio que las secciones O y P, aplicado a la página más atípica de "Contenido": es una **biblioteca de solo
lectura** (los archivos se suben desde cada publicación, no desde aquí), con dos vistas (lista/tarjetas), filtro por
etiqueta y selección múltiple — funcionalidad real sin equivalente en `categorias.php`. Se mantuvo esa funcionalidad tal
cual y se migró todo lo demás (header, buscador+filtro, tarjeta de listado, paginación, modales) al sistema
`maintenance-*`.

**Qué cambió:**

- Antes, toda la página vivía en un solo archivo: ~386 líneas de `<style>` y ~600 líneas de `<script>` inline dentro de
  `multimedia.php`, con el listado renderizado a puro Tailwind utilitario. Se separó en 3 archivos, igual que el resto
  del panel: `multimedia.php` (solo marcado), `assets/css/multimedia_admin.css` (nuevo, solo lo específico: chips de
  etiqueta, filas/tarjetas, menú "···", modal de detalle) y `assets/js/multimedia.js` (nuevo).
- Header, breadcrumb, buscador y filtro de tipo migrados a `.maintenance-header`/`.maintenance-filter-bar`/
  `.maintenance-search`/`.maintenance-filter` (reemplazando el `<select>` personalizado `.med-custom-select`). El total
  de archivos pasó de un badge suelto a `.maintenance-header__actions`, igual patrón que usa el botón "Nuevo X" en las
  demás páginas.
- El listado (antes sin ninguna paginación — cargaba y pintaba los cientos de archivos de una sola vez) ahora vive en
  `.maintenance-list-card` con el mismo motor de paginación de `categorias.js`/`comisiones.js`/`documentos.js`
  (`paginaActualMed`, `registrosPorPaginaMed`, etc.) y selector "Mostrar X por página" arriba y abajo, iniciando en
  "todos" igual que el resto de mantenimientos. (Primer intento: partir en 24 por página en vez de "todos", por los ~500
  archivos reales de la base de datos de prueba — corregido a pedido del usuario tras el fix de `loading="lazy"` de más
  abajo, que resolvió la causa real del problema; con eso ya no hacía falta la excepción y se volvió al mismo
  comportamiento de siempre.)
- Los 3 modales (detalle, eliminar uno, eliminar varios) migrados a `.maintenance-modal`; el modal de eliminar ahora es
  uno solo que sirve tanto para un archivo como para una selección múltiple (antes eran dos flujos separados). Las
  notificaciones "toast" que usaba la página (sin equivalente en ningún otro módulo del panel) se quitaron a favor del
  mismo patrón que usa el resto: mensaje de error dentro del modal si falla, cierre + recarga del listado si tiene
  éxito.
- Los 4 íconos de acción por fila (ver, copiar enlace, eliminar) migrados de `onclick="fn(${id})"` con strings
  interpolados a delegación por `data-action`/`data-id` (mismo motivo que en las secciones O/P: cierra la clase de bug
  de XSS por comillas sin escapar en atributos inline).
- **XSS real corregido**: la vista lista insertaba `m.med_nombre` (nombre del archivo, texto libre) directo en el
  `innerHTML` de la fila y en el `alt`/`data-nombre` sin escapar — un archivo subido con un nombre como
  `"><img src=x onerror=...>` se habría ejecutado en el navegador de cualquier admin que abriera la biblioteca. Ahora
  todo pasa por `escaparHtml()` (la misma función completa, con comillas simples, usada en `categorias.js`).

**Mejoras de calidad aplicadas de paso en `api/multimedia.php`:**

- [x] **Subida de archivos sin restricción de tipo (hallazgo de seguridad serio)**: cualquier extensión no reconocida
  caía en un tipo genérico `"other"`, pero el archivo se guardaba en el servidor **igual**, sin ningún rechazo. Como las
  acciones `subir`/`vincular`/`desvincular` tampoco tenían ninguna verificación de permisos (ver siguiente punto),
  cualquier usuario con sesión activa podía subir un `.php`/`.phtml`/`.htaccess` directo a `uploads/multimedia/` — un
  archivo ejecutable ahí es una vía directa de ejecución remota de código. Se agregó una lista blanca estricta (se
  rechaza cualquier extensión fuera de imagen/video/documento/audio) más una verificación de que el MIME real del
  archivo (detectado por el servidor) corresponda a esa categoría, para que un archivo renombrado con una extensión
  falsa tampoco pase.
- [x] **Acciones `subir`, `vincular` y `desvincular` sin ninguna verificación de permisos** — solo `listar` (view) y
  `eliminar`/`eliminar_multiple` (delete) estaban protegidas; las 3 restantes solo exigían tener sesión iniciada, sin
  importar el rol. La base de datos ya tenía sembrados los permisos `multimedia:create` ("Subir Archivo Multimedia") y
  `multimedia:edit` ("Editar Multimedia") — estaban definidos pero nunca se comprobaban en el código. Se agregaron los
  `hasPermission()` correspondientes.
- [x] Mensaje de error crudo al cliente (`'Error BD: ' . $e->getMessage()`) — reemplazado por mensaje genérico +
  `error_log()`, mismo patrón que el resto de módulos.

**Descubrimiento del entorno local (no es un bug de producción, documentado para que el equipo no se confunda al
probar):** al subir un archivo de prueba en esta máquina, la ruta guardada en `med_ruta` salió como una ruta absoluta de
Windows (`D:\OneDrive - ...\uploads\multimedia\...`) en vez de una URL relativa (`/uploads/multimedia/...`). Causa:
`core/db.php` calcula `BASE_URL` restando `$_SERVER['DOCUMENT_ROOT']` del `realpath()` de la carpeta del proyecto — pero
`realpath()` resuelve el symlink local `htdocs/CPL -> OneDrive/.../CPL` (el mismo symlink ya documentado en la sección
de hallazgos de `documentos.php`) hacia la ruta física real, que ya no contiene `DOCUMENT_ROOT` como substring, así que
la resta no encuentra nada que quitar y deja la ruta completa. Esto **solo pasa en este entorno local por el symlink**;
en el servidor real (sin symlink) `realpath()` y `DOCUMENT_ROOT` coinciden y la URL sale bien — confirmado no tocar
`core/db.php` porque es código compartido por todos los módulos y el problema no existe fuera de esta máquina. Cualquier
archivo subido en pruebas locales con esta ruta rota sigue siendo eliminable sin problema (la limpieza probada en vivo
lo confirma), solo no se vería la miniatura hasta subirlo al servidor real.

Verificado en vivo: carga de la biblioteca real (504 archivos), cambio de vista lista ↔ tarjetas, búsqueda por nombre,
filtro por etiqueta, filtro por tipo, paginación con selector de tamaño sincronizado arriba/abajo, modal de detalle con
etiquetas/publicaciones vinculadas/enlace copiable, selección múltiple ("Todo"/deseleccionar), eliminación de un archivo
y eliminación por lote (3 archivos de prueba subidos vía API para la prueba, verificados eliminados de la base de datos
**y** del disco al final, sin dejar rastro); `php -l`/`node --check` sin errores.

**Ajuste post-entrega (reporte real del usuario: "el filtro donde está todos no me funciona correctamente" / "iba en
negro"):** al elegir "Mostrar → Todos" con los 504 archivos reales, el navegador intentaba descargar de golpe las ~450
miniaturas de imagen sin ningún límite — en una red real (a diferencia de este localhost) eso se sentía como que la
página se quedaba en negro/sin responder. Se agregó `loading="lazy"` + `decoding="async"` a las miniaturas en
`crearFilaMed()`/`crearTarjetaMed()`: el navegador ahora solo carga las que están cerca del viewport y difiere el resto
según se hace scroll, sin cambiar ningún comportamiento de búsqueda/filtros/paginación. Con eso resuelto, se quitó
también la excepción de partir en "24 por página" (agregada preventivamente antes de encontrar la causa real) y la
página volvió a iniciar en "todos", igual que el resto de mantenimientos — a pedido explícito del usuario una vez
confirmado que el problema real ya no estaba.

---

## P. `comisiones.php` — conversión estructural completa a la arquitectura de `categorias.php` (completado)

Mismo criterio que la sección O (Documentos): instrucción explícita del usuario de quedarse siempre con `categorias.php`
como plantilla base. La sección M ya había dejado Comisiones libre de bugs de seguridad/XSS pero con su arquitectura de
tarjeta/tabla propia intacta (anotado en esa misma sección como pendiente de migración futura); esta pasada hace esa
migración completa. Bolsa Laboral se deja explícitamente fuera — instrucción del usuario: "en bolsa laboral ya habiamos
hecho las correcciones, la tabla no la cambies porque esa si es distinta a las demás".

**Qué cambió:**

- `comisiones.php` reescrito por completo: header (`.maintenance-header` con el botón "Nueva comisión"), barra de
  filtros (`.maintenance-search` + un `.maintenance-filter` de Estado, reemplazando el dropdown personalizado
  `.com-cselect`), listado (`.maintenance-list-card` con paginación numerada arriba y abajo + selector "Mostrar X por
  página" — Comisiones **no paginaba nada** antes, quedó anotado como hueco real en la sección M), tabla
  (`.maintenance-data-table--comisiones`, 7 columnas con su propio ancho registrado en `mantenimientos.css`), y 4
  modales `.maintenance-modal` (crear/editar, cambiar estado, eliminar, **ver detalle**) en vez de `.com-modal-overlay`.
- Se conservó el modal "Ver detalle" (`#modalVerComision`) aunque `categorias.php` no tiene equivalente — es
  funcionalidad real que Comisiones necesita (descripción larga + lista de funciones no caben en la fila de la tabla);
  se construyó con las mismas clases `.maintenance-modal`/`.maintenance-modal__dialog` que el resto, solo con contenido
  propio.
- `comisiones.js` reescrito por completo con el mismo motor de paginación ya usado en `centros_estudio.js`/
  `requisitos.js`/`documentos.js`, delegación de clics vía `data-action`/`data-id` (cierra de raíz la misma clase de XSS
  por `onclick` inline con strings interpolados que ya se había corregido puntualmente en la sección M), y
  `escaparHtml()` que sí escapa comillas simples (igual que `categorias.js`/`documentos.js`).
- Acciones por fila: del menú "···" desplegable se pasó a 4 íconos en línea (`.row-actions-button`) — Ver detalle
  (siempre visible), Editar y Cambiar estado (si hay permiso de editar), Eliminar (si hay permiso de eliminar) — mismo
  patrón visual que Categorías.
- Estado de la tabla migrado de los chips propios `.com-chip-activo`/`.com-chip-inactivo` al sistema compartido
  `.status-badge`/`.status-badge--active`/`--inactive` que ya usa Categorías.
- El toggle "Comisión activa" del formulario, antes un interruptor visual personalizado (`.com-toggle-*`), pasó a ser un
  checkbox real (`.maintenance-form__checkbox`), igual que Categorías.
- `comisiones.css` reducido a solo lo que estiliza las páginas **públicas**
  `portal-public/institucional/comisiones/{index,detalle}.php` (`.cm-grid`, `.cm-card*`, `.cm-detail*`, etc. —
  confirmado por grep antes de tocar el archivo que estas clases se usan ahí y no deben tocarse); todo lo admin
  (`#csel-com-estado`, `#com-search`, `#btnNuevaComision.com-btn-secondary--filter`, `#com-modal .form-actions`) se
  eliminó por quedar reemplazado por las clases `maintenance-*` compartidas.
- `comisiones_admin.css` reescrito de cero, dejando solo lo específico de esta página que sigue vivo (subida de icono
  con `.is-dragover`, lista dinámica de funciones, thumbnail de icono en tabla, y el contenido nuevo del modal "Ver
  detalle"); se eliminó todo lo demás (modal propio, inputs/textarea propios, toggle, tabla, dropdown "···",
  `.com-cselect`, botones píldora) por quedar reemplazado por `mantenimientos.css`.
- `$cssSectionMap['comisiones']` en `admin_head.php` ahora también carga `mantenimientos.css` (mismo patrón ya usado por
  `documentos`).

**Mejoras de calidad aplicadas de paso en `api/comisiones.php` (mismo rigor que el resto de módulos esta sesión):**

- [x] `editar` y `cambiar_estado`: se agregó verificación de existencia antes de escribir en la base de datos (404 si la
  comisión ya no existe), en vez de reportar éxito silencioso sobre 0 filas.
- [x] `eliminar`: se agregó verificación de `rowCount()` tras el `DELETE` (409 si otra persona ya la había borrado) y,
  hallazgo nuevo, **el icono subido nunca se borraba del disco** al eliminar una comisión — quedaba huérfano en
  `uploads/comisiones/` para siempre. Ahora se elimina el archivo físico junto con el registro.

**Bugs propios de esta pasada, encontrados y corregidos antes de dar por cerrada la conversión:**

- [x] Un `style="flex:1"` inline en el primer borrador del formulario — viola la regla explícita del proyecto de no
  llenar el HTML de estilos inline; se reemplazó por una clase real (`.com-icon-titulo-row__campo`).
- [x] Dos clases inventadas sin definición en ningún CSS (`.maintenance-form__group-label`,
  `.maintenance-form__optional`) — se reemplazaron por marcado real (`.maintenance-form__group` para que aplique el
  estilo de `<label>` ya existente, `.com-label-opt` reutilizada, y una nueva `.com-ver-etiqueta` para el modal de
  detalle).
- [x] Un `<td class="column-count">` sin definición en ningún CSS — quitado; el centrado ya lo cubre el CSS por columna
  de `.maintenance-data-table--comisiones`.
- [x] **El modal de eliminar se quedaba abierto para siempre después de borrar con éxito** — `cerrarModalEliminar()` se
  negaba a cerrar mientras el botón de confirmar seguía `disabled` (estado que la propia función de guardado deja activo
  hasta su `finally`, que corre *después* de intentar cerrar el modal). `categorias.js` ya resuelve esto con un
  parámetro `forzarCierre` que se pasa en `true` solo tras un borrado exitoso; se aplicó el mismo patrón aquí. **Se
  encontró exactamente el mismo bug, ya en producción, en `documentos.js` (sección O)** — corregido también ahí de paso,
  con el mismo cambio.

Verificado en vivo con datos reales (5 comisiones existentes intactas): creación de una comisión de prueba con función
asociada, edición, cambio de estado (con verificación de que el ícono de la fila cambia de "Desactivar" a "Activar" tras
el toggle), eliminación completa (registro + función asociada) confirmando que el modal ahora sí se cierra solo; filtro
de búsqueda y de estado; selector de tamaño de página sincronizado con paginación en 2 páginas; modal "Ver detalle";
`php -l`/`node --check` sin errores; sin datos de prueba ni archivos huérfanos al terminar. Los 404 de
`uploads/comisiones/*.png` que aparecen en consola son datos preexistentes del entorno local (esos archivos nunca
existieron en esta máquina) y no una regresión de esta conversión.

---

## O. `documentos.php` — conversión estructural completa a la arquitectura de `categorias.php` (completado)

A diferencia de la revisión de la sección N (solo bugs/seguridad), esta pasada convierte `documentos.php` a la **misma
arquitectura exacta** de `categorias.php` — instrucción explícita del usuario: "siempre se va a hacer como
categorias.php ya que es nuestra plantilla base". Bolsa Laboral y Comisiones se dejaron tal cual (su tabla/tarjetas son
legítimamente distintas y comparten familia con sus hermanos reales de Contenido) — este cambio es específico de
Documentos.

**Qué cambió:**

- `documentos.php` reescrito por completo: header (`.maintenance-header`), barra de filtros (`.maintenance-filter-bar`
  con búsqueda + 2 `<select>`: Categoría y Estado, reemplazando la fila de 9 chips de categoría), listado
  (`.maintenance-list-card` con paginación numerada arriba y abajo + selector "Mostrar X por página", igual que
  Categorías), tabla (`.maintenance-data-table--documentos`, con su propio ancho de columnas registrado en
  `mantenimientos.css`), y 3 modales `.maintenance-modal` (crear/editar, cambiar estado, eliminar) en vez de
  `.doc-modal-overlay`.
- `documentos.js` reescrito por completo con el mismo motor de paginación ya usado en `centros_estudio.js`/
  `requisitos.js`, delegación de clics vía `data-action`/`data-id` (en vez de `onclick="..."` inline con strings
  interpolados — cierra de raíz la misma clase de XSS que se encontró y corrigió en `comisiones.js`), y `escaparHtml()`
  que sí escapa comillas simples (copiado de `categorias.js`, más estricto que el `_docEsc`/`_comEsc` usado en otros
  módulos de Contenido).
- Acciones por fila: de un menú "···" desplegable con 5 opciones se pasó a 4 íconos en línea (`.row-actions-button`) —
  Editar, Descargar (si tiene permiso y archivo), Cambiar estado, Eliminar — mismo patrón visual que Categorías. Se dejó
  fuera "Copiar enlace" (era la opción menos usada) para no saturar la fila; confirmar con el usuario si se necesita de
  vuelta.
- `documentos.css` reducido a solo lo específico de esta página (colores de categoría, chips de estado, zona de subida
  de PDF con drag-and-drop real) — todo lo demás (botones, selects, dropdown, chips de filtro, modal) se eliminó por
  quedar reemplazado por las clases `maintenance-*` compartidas.
- `$cssSectionMap['documentos']` en `admin_head.php` ahora carga `mantenimientos.css` además de `documentos.css` (mismo
  patrón ya usado por `comisiones`/`ambientes` para reutilizar 2 hojas de estilo).

**Mejoras de calidad aplicadas de paso en `api/documentos.php` (mismo rigor que el resto de módulos esta sesión):**

- [x] Lista blanca de categorías válidas ahora también se valida en el servidor (`crear` y `editar`) — antes solo la
  restringía el `<select>` del cliente; una petición directa a la API podía guardar cualquier texto en `di_categoria`.
- [x] `editar`: se agregó verificación de existencia antes del `UPDATE` (mismo patrón que otros módulos) y se dejó de
  sobrescribir `di_orden` a un valor por defecto en cada edición (el nuevo formulario, como el de Categorías, no pide
  ese campo — antes lo reseteaba a 1 sin querer en cada guardado).
- [x] `cambiar_estado`: ahora responde 404 si el documento no existe, en vez de "éxito" silencioso sobre 0 filas.
- [x] `eliminar`: se agregó verificación de `rowCount()` tras el `DELETE` (mismo patrón ya aplicado en
  `centros_estudio.php`/`requisitos.php`/`formaciones_profesionales.php`) para no reportar "eliminado" si otra persona
  ya lo había borrado.

Verificado en vivo con datos reales (2 documentos existentes intactos): creación de un documento de prueba con
arrastrar-y-soltar de un PDF real, edición, cambio de estado, eliminación completa (registro + archivo físico) sin dejar
rastro; filtros por categoría y por estado; cambio de tamaño de página sincronizado entre ambos selectores; `php -l`/
`node --check` sin errores; grep confirmando que ninguna clase CSS eliminada de `documentos.css` era usada por otra
página.

---

## N. `documentos.php` (Contenido) — revisión adicional de bugs/seguridad (completado)

Mismo alcance que la sección M (Comisiones): revisión de bugs/seguridad contra `categorias.php`, sin migrar su
arquitectura de tarjetas/tabla propia (`documentos.css`) al `.maintenance-data-table` de `mantenimientos.css` —
pertenece a la familia real de "Contenido" (mismo criterio ya aplicado a Bolsa Laboral y Comisiones).

**Seguridad (corregido):**

- [x] **`api/documentos.php` no tenía absolutamente ninguna verificación de sesión ni de permisos** — igual que se
  encontró en `api/comisiones.php` y `api/bolsa_laboral_api.php`. Cualquiera, con o sin sesión, podía
  crear/editar/eliminar documentos y **subir archivos PDF de hasta 50 MB directamente al servidor** por `fetch()`. Se
  agregó `isLoggedIn()` + `hasPermission('documentos', 'view'/'create'/'edit'/'delete'/'download')` por acción.
  **Probado en vivo:** una petición `action=eliminar` sin cookie de sesión ahora responde 401 sin tocar la base de datos
  ni el archivo.
- [x] Mensajes de error crudos al cliente (`'Error de base de datos: ' . $e->getMessage()` /
  `'Error inesperado: ' . $e->getMessage()`) → mensaje genérico + `error_log()`.

**Bug funcional real, de portabilidad (corregido):** `documentos.js` definía `const DOC_API = '/api/documentos.php'` —
una ruta **absoluta sin `basePath`**. En este equipo "funcionaba" solo porque existe un symlink local no documentado
(`htdocs/api -> htdocs/CPL/api`, confirmado con `readlink`); en cualquier otra máquina o servidor donde el sitio no viva
en la raíz del dominio (como toda la config real: `BASE_PATH=/CPL`), esta ruta da 404 y la página **completa** deja de
poder listar/crear/editar/eliminar documentos. Se cambió a `` `${window.basePath}/api/documentos.php` ``, igual que el
resto del panel. Esto probablemente explica fallos que un compañero sin ese symlink ya habría visto en esta página
específica.

**Limpieza:**

- [x] Clase `doc-btn-primary--filter` en el botón "Nuevo documento" — no tiene **ninguna** definición en
  `documentos.css` ni en ningún otro archivo del repo (confirmado por grep); se quitó del `extraClass` por ser una
  referencia fantasma que no hace nada y confunde a quien la lea después.
- [x] Mismo bug de `.com-btn-nuevo-44` encontrado en Comisiones, aquí en `.doc-btn-nuevo-44`: traía
  `font-size:16px !important; font-weight:450 !important` sin relación con su propósito real (forzar 44px de alto),
  pisando el `text-[15px] font-medium` que ya trae el componente compartido `boton-principal.php`. Quitadas ambas
  líneas — el botón "Nuevo documento" ahora mide 15px/500/44px (antes 16px/450/44px), muy cerca del patrón de Categorías
  (14px/600) igual que quedó Comisiones (13px/500).
- [x] Bloque `<script>` completo (~54 líneas: `toggleCselect()`/`setCselect()`) que operaba sobre ids
  (`csel-cat-dropdown`, `csel-cat-btn`, `csel-cat-val`, etc.) que **no existen en ningún lado del HTML actual** —
  confirmado por grep: la categoría del modal usa el componente real `renderSelectPrincipal()` (un `<select>` normal),
  no el dropdown personalizado que este script asumía. Código muerto de un rediseño anterior del modal, eliminado.
  Probado en vivo: el modal "Nuevo documento" sigue abriendo con la categoría correcta preseleccionada.

**Revisado y sin hallazgos:** subida de PDF valida extensión **y** MIME real (`mime_content_type()`, no solo la
extensión), nombre de archivo saneado con regex antes de guardarlo (sin riesgo de path traversal), todas las consultas
SQL parametrizadas (incluida la búsqueda `MATCH...AGAINST`). El escape de HTML en la tabla (`_docEsc`) sí se aplica de
forma consistente a todos los campos de texto libre (a diferencia de lo que se encontró en Comisiones) — no se encontró
XSS almacenado aquí. El modal de eliminar usa una clase distinta (`modal-overlay`/Tailwind directo) a la del modal de
crear/editar (`doc-modal-overlay`) — es una implementación diferente pero funcional, verificada en vivo, no un bug.

Verificado en vivo: carga normal de la página (2 documentos reales), `php -l`/`node --check` sin errores, petición sin
sesión bloqueada con 401, apertura de los 3 modales sin regresión.

---

## M. `comisiones.php` (Contenido) — revisión adicional de bugs/seguridad (completado)

La limpieza de estilos inline de esta página ya se había hecho en D-bis; esta pasada fue una revisión de bugs/seguridad
más profunda contra `categorias.php`, sin tocar su arquitectura de modales `.com-modal-overlay`/`onclick` inline
(consistente con sus hermanos reales de "Contenido", igual razonamiento que en Bolsa Laboral).

**Seguridad (corregido):**

- [x] **`api/comisiones.php` no tenía absolutamente ninguna verificación de sesión ni de permisos** — a diferencia de la
  página (`comisiones.php`, que sí exige `requirePermission('comisiones','view')` para cargar), el endpoint AJAX real
  que crea/edita/cambia estado/elimina comisiones no comprobaba nada. Cualquiera que conociera la URL, con o sin sesión,
  podía borrar o modificar comisiones directamente por `fetch()`. Mismo patrón crítico ya corregido antes en
  `api/banners_accesos.php`, `guardar_home_config.php` y `api/etiquetas.php`. Se agregó `isLoggedIn()` +
  `hasPermission('comisiones', 'view'/'create'/'edit'/'delete')` por acción. **Probado en vivo:** una petición
  `action=eliminar` sin cookie de sesión ahora responde 401 sin tocar la base de datos (antes habría borrado el
  registro).
- [x] **XSS almacenado real vía el campo "Descripción general"**: `comisiones.js` insertaba `c.desc` (texto libre
  guardado en la BD) directo en el `innerHTML` de la tabla sin escapar — un `<img src=x onerror=...>` guardado como
  descripción de una comisión se habría ejecutado en el navegador de **cualquier otro admin** que abriera la lista. Se
  envolvió con la función de escape que el archivo ya usa en los demás campos (`_comEsc`). **Probado en vivo:** se creó
  una comisión de prueba con ese payload exacto — ya no se ejecuta, se muestra como texto literal.
- [x] **XSS vía comilla simple sin escapar en un `onclick` inline**: la función de escape del archivo (`_comEsc`) no
  escapa comillas simples; el botón "Eliminar" del menú de tres puntos insertaba el título de la comisión directo dentro
  de un `onclick="comPedirEliminar(id,'TÍTULO')"` — un título con una comilla simple rompía el string de JavaScript y
  permitía inyectar código que se ejecutaba con el clic de cualquier admin. Se cambió para que `comPedirEliminar(id)`
  busque el título en memoria (mismo patrón que ya usa `comVerDetalle`) en vez de recibirlo como argumento del
  `onclick`. **Probado en vivo:** con un título con comilla simple y un payload de prueba, el modal de confirmación
  muestra el texto correcto sin ejecutar nada.
- [x] **Mensaje de error crudo al cliente** (`'Error BD: ' . $e->getMessage()`) — mismo patrón de otros módulos,
  reemplazado por mensaje genérico + `error_log()`.

**Bug de permisos (corregido):** `window._comPermisos.view` en la página tomaba el valor de `$canEditComision`
(copy-paste) en vez de un permiso de "ver" real — un hipotético rol con permiso de ver pero no de editar habría perdido
la opción "Ver detalle" del menú. Se agregó `$canViewComision = true` (ya se exige
`requirePermission('comisiones','view')` para llegar a cargar la página) y se corrigió la referencia.

**Sin tocar (evaluado, riesgo visual real):** `<main class="flex-1 p-8">` usa 32px de padding (Tailwind `p-8`); la clase
estándar `.admin-page` de `admin.css` solo define 16px — cambiarla habría reducido el padding visible a la mitad. No es
un bug, es solo una diferencia real de valor, así que se dejó tal cual.

Verificado en vivo: carga normal de la página (5 comisiones reales), `php -l`/`node --check` sin errores, prueba de
creación/eliminación con payloads maliciosos (título y descripción) limpiada al final sin dejar datos de prueba.

**Análisis de estilos contra `categorias.php`** (medición de estilos computados en vivo, no solo lectura de código,
mismo método que en la sección H de este documento):

| Elemento                    | Categorías               | Comisiones (antes)                                                                                                                                                                        | Comisiones (después)                                                                                                                                                                                                      |
|-----------------------------|--------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Breadcrumb                  | 14px/400, gris `#6b7280` | idéntico (ya venía bien desde D-bis)                                                                                                                                                      | sin cambios                                                                                                                                                                                                               |
| `<h1>` texto                | 32px/700, `#111827`      | idéntico                                                                                                                                                                                  | sin cambios                                                                                                                                                                                                               |
| `<h1>` ícono                | 25.6px                   | 24px (diferencia de 1.6px, imperceptible)                                                                                                                                                 | sin cambios — no vale la pena tocarlo                                                                                                                                                                                     |
| Subtítulo debajo del `<h1>` | 14px/400, gris           | idéntico                                                                                                                                                                                  | sin cambios                                                                                                                                                                                                               |
| Botón "Nuevo/a X"           | 14px/600                 | **16px/500** — `.com-btn-nuevo-44` traía un `font-size:16px !important` que no tenía relación con su propio propósito (forzar 44px de alto) y le ganaba en cascada al 13px real del botón | **13px/500** — se quitó el `font-size` fuera de lugar. Queda muy cerca de Categorías (1px y un peso de fuente de diferencia) pero no idéntico; decisión de diseño, no bug, así que no forcé el valor exacto sin preguntar |

**Diferencias estructurales reales, no tocadas a propósito (mismo criterio que con Bolsa Laboral — son de arquitectura,
no de bug):**

- Categorías pagina (selector "Mostrar X por página" + numeración); Comisiones **no pagina nada** — lista las 5
  comisiones completas en una sola tabla. Con pocos registros hoy no se nota, pero si crecen no hay corte de página.
- Categorías muestra 3 íconos de acción en línea (`.row-actions-button`); Comisiones los esconde detrás de un menú "···"
  desplegable.
- La tabla de Categorías usa el sistema compartido `.maintenance-data-table` (de `mantenimientos.css`, que Comisiones ni
  siquiera carga — pertenece a otra sección); Comisiones tiene su propio sistema de tarjeta/tabla en `comisiones.css`,
  consistente con sus hermanos reales de "Contenido" (Documentos, Publicaciones, Mesa de Partes, Tickets, Trámites —
  todos comparten esta familia desde D-bis/D-ter), no con Categorías. **Nota (desactualizada por conversiones
  posteriores):** Documentos, Publicaciones, Mesa de Partes, Tickets y Trámites ya se convirtieron por completo a
  `maintenance-*` (secciones O, R, S, T, U) — esta comparación describe el estado en el que se escribió, no el actual.

Migrar estos 3 puntos estructurales a la arquitectura exacta de Categorías implicaría cargar `mantenimientos.css`
cruzando de sección o duplicar sus reglas — el mismo tipo de cambio grande que la conversión de Bolsa Laboral a
tabla+AJAX. Se deja anotado para la misma revisión futura, no se tocó ahora.

---

## L. `bolsa_laboral.php` (Contenido) — bugs de seguridad y limpieza (completado)

A diferencia de los módulos de "Gestión de colegiado", Bolsa Laboral es una lista de tarjetas (ofertas laborales con
imagen, PDF y enlace externo) con filtros por `GET` y recarga de página — mismo patrón que sus hermanos reales de la
sección "Contenido" (Comisiones, Documentos, Publicaciones, Mesa de partes, Tickets, Trámites, ya auditados en
D-bis/D-ter/D-quater), no el de `categorias.php`. No se tocó su arquitectura de tarjetas/modales `.modal-overlay` porque
es consistente con esos hermanos — convertirla a tabla+`.maintenance-modal` la desalinearía de su propia familia real.
**Nota (desactualizada por conversiones posteriores):** Documentos, Publicaciones, Mesa de Partes, Tickets y Trámites ya
se convirtieron por completo a `maintenance-*` (secciones O, R, S, T, U) — de la lista original, solo Bolsa Laboral
sigue siendo tarjetas/`.modal-overlay` (por decisión consciente, su tabla es real y distinta a la de mantenimiento — ver
sección L).

**Seguridad (corregido):**

- [x] **Open redirect real** en `api/bolsa_laboral_api.php` (`obtenerRedirectSeguro()`): solo bloqueaba `http://`/
  `https://` y dejaba pasar cualquier otro valor de `redirect_to` tal cual al header `Location` — incluyendo URLs
  *protocol-relative* (`//evil.com`, que el navegador trata como absoluta) o con otro esquema (`javascript:`). Ahora
  solo se acepta una ruta que empiece con un único `/` y no tenga esquema. Verificado en vivo:
  `redirect_to=//evil.com/phish` ahora cae al valor seguro por defecto; una ruta relativa legítima
  (`/CPL/portal-admin/...`) sigue pasando sin cambios.
- [x] **Mensajes de error crudos al cliente** (`catch (Throwable $e) { responder(false, $e->getMessage(), ...) }`) —
  mismo patrón ya corregido en otros módulos esta sesión. Se separó en `catch (RuntimeException $e)` (los mensajes de
  validación de este archivo están escritos a propósito para el usuario, ej. "El nombre... es obligatorio" — se siguen
  mostrando tal cual) y `catch (Throwable $e)` genérico con `error_log()` para cualquier otro error inesperado (fallo de
  mysqli, del sistema de archivos, etc.).

**Bugs de UX (corregidos):**

- [x] **`alert()` nativo** en el catch de validación del formulario (`bolsa_laboral.js`) — reemplazado por el toast
  inline (`mostrarToastBolsa`) que el propio archivo ya usa en otros casos.
- [x] **"Selecciona o arrastra tu imagen" era mentira** — el `id="logoDropZone"` solo tenía un listener de `click`, sin
  `dragover`/`drop`. Se implementó el drag-and-drop real (asigna el archivo soltado al `<input>` real y dispara `change`
  para reutilizar la misma vista previa/validación que ya existía, en vez de duplicar esa lógica) + una clase
  `.is-dragover` para feedback visual mientras se arrastra encima.
- [x] **`style="display:none"` inline** en el enlace `#btnIrOferta` del modal de detalle, alternado desde JS con
  `.style.display` — reemplazado por la clase `.is-hidden` (`classList.toggle`), mismo patrón usado en el resto del
  panel.

**Limpieza:**

- [x] `redirectBolsa()` en la API — función definida y nunca llamada, eliminada.
- [x] `btnSubirLogo` y el fallback `selectModalidad` en `bolsa_laboral.js` — referencian ids que no existen en el HTML
  actual (el botón se quitó, el select se renombró a `selectTipo`); limpiados.
- [x] Cache-busting con `time()` en los dos `<script>` finales → `assetVersion()`, igual que el resto del panel (antes
  forzaba una descarga nueva de JS en cada carga de página, sin importar si el archivo cambió).

**Sin tocar, a la espera de tu decisión:**

- `modalRequisitos`/`modalHabilidades` en `bolsa_laboral.js` referencian un bloque de HTML que está comentado
  (`<!-- ... -->`) en la página — parece una función pausada a propósito (no un olvido), así que no se borró por si se
  planea retomar.
- Los filtros de Estado/Tipo recargan la página completa (`formFiltros.submit()`), mientras que la búsqueda por texto ya
  filtra en el cliente sin recargar (`filtrarOfertasDinamico()`) pero solo sobre la página actual de resultados — dos
  mecanismos distintos conviviendo. Unificar todo a fetch/AJAX real (como `categorias.js`) es un cambio de arquitectura
  grande (subida de imagen/PDF, exportar CSV, paginación por URL) — no se hizo sin tu confirmación explícita.

Verificado en vivo contra la oferta real existente: crear con datos inválidos (mensaje de validación correcto),
redirect_to malicioso bloqueado, redirect_to legítimo sin cambios, drag-and-drop de una imagen de prueba, apertura de
los 3 modales, `php -l` y `node --check` sin errores.

---

## K. Integración de los módulos de Renzo (Centros de estudio, Formación profesional, Requisitos)

Renzo empujó su aporte a `feature/aporte-integrante` en GitHub, pero esa rama se creó desde un punto muy anterior del
historial (antes de toda la unificación de esta fase) — su único commit real (`901e768`) traía 3 módulos completos más
cambios en `admin_menu.php` y `mantenimientos.css`, dos archivos que esta fase ya había reescrito de formas distintas.
Un `merge` normal habría producido conflictos importantes en esos dos archivos compartidos.

**Método usado:** en vez de fusionar la rama completa, se extrajo el contenido de las 9 páginas/JS/API nuevas
directamente del commit (`git show <commit>:<ruta>`) sobre una rama nueva partiendo de `develop` ya actualizado, y se
reescribieron aplicando la misma auditoría que se le hizo al borrador de Nacionalidades — arquitectura de
`categorias.php` ya estaba presente en el código de Renzo (a diferencia del borrador de Nacionalidades), así que aquí el
trabajo fue de **corrección**, no de reconstrucción completa.

**Hallazgos corregidos, comunes a los 3 módulos:**

- [x] **Los mensajes de error de la base de datos se devolvían tal cual al cliente**
  (`'msg' => 'Error BD: ' . $e->getMessage()` / `'Error en el servidor: ' . $e->getMessage()`) — expone nombres de
  tablas/columnas y detalles internos de la consulta a cualquiera que provoque un error. Reemplazado por el patrón ya
  establecido: mensaje genérico al cliente + `error_log()` con el detalle real, en los 3 endpoints.
- [x] **Sin verificación de método HTTP** en `crear`/`actualizar`/`cambiar_estado`/`eliminar` — se podían disparar por
  `GET`. Se agregó el mismo guard de 405 que usa `categorias.php`.
- [x] **Estilos `<style>` inline dentro de cada página PHP** (la paginación prev/anterior y el footer de la lista) —
  viola la regla del proyecto de no llenar el HTML con estilos inline. Se movieron a `mantenimientos.css`, reutilizando
  `.maintenance-pagination`/`.maintenance-pagination__button` ya existentes en vez de crear un sistema de paginación
  paralelo.
- [x] **`<h1>` sin el ícono del módulo** y **cache-busting con `time()`** en vez de `assetVersion()` — mismo patrón
  corregido en toda la sesión, aplicado aquí también. Se agregaron las 3 entradas faltantes a `$cssSectionMap` en
  `admin_head.php` (los íconos ya estaban registrados en `$moduleIconMap`, pero no la hoja de estilos — cada página
  cargaba `mantenimientos.css` con un `<link>` manual en vez de por el mecanismo compartido; se quitó el `<link>`
  duplicado).

**Hallazgos específicos:**

- [x] **Centros de estudio — cambiar estado aceptaba el nuevo valor directamente del cliente** (`ceu_estado` en el body)
  en vez de calcularlo en el servidor a partir del valor actual — mismo riesgo que se corrigió en el borrador de
  Nacionalidades. Ahora alterna server-side, igual que `categorias.php`.
- [x] **Centros de estudio no tenía acción `eliminar`** (ni modal) — se agregó, con verificación de relaciones contra
  `FORMACION_PROFESIONAL.ceu_id` (FK real, confirmada en la base viva) antes de borrar.
- [x] **Requisitos ya tenía `eliminar`, pero sin comprobar relaciones** — `requisito_colegiado.req_id` referencia esta
  tabla (FK real, confirmada) y no se verificaba antes del `DELETE`. Se agregó el chequeo `COUNT(*)` con el mismo patrón
  de bloqueo-con-mensaje-exacto que el resto del panel.
- [x] **Formación profesional (maestro-detalle: lista de colegiados → formaciones de cada uno) no necesitaba el chequeo
  de relaciones** — se confirmó contra `information_schema` que `fp_id` no es referenciado por ninguna otra tabla, así
  que su `eliminar` sí puede borrar directo.
- [x] Todos los `alert()`/`window.alert()` de los 3 módulos originales se reemplazaron por el patrón de mensaje inline
  (`.maintenance-form-message` / `.maintenance-form__error`) ya usado en el resto del panel — sin ventanas emergentes
  bloqueantes.

**Registrado en el menú:** las 3 entradas se agregaron a `admin_menu.php` dentro de "Gestión de colegiado" (Renzo ya las
había agregado en su commit, pero apuntando a un `admin_menu.php` que ya no existe en `develop` — se volvieron a agregar
a mano sobre la versión actual, corrigiendo además la clave `centros_estudios` → `centros_estudio` para que coincida con
`$moduleIconMap`, que ya tenía la entrada en singular).

**Validado con datos reales de la base de datos** (103 centros de estudio, 14 requisitos, 2 formaciones profesionales ya
cargadas): en los tres módulos se probó crear, editar, cambiar estado, eliminar sin relaciones (correcto) y eliminar con
relaciones (bloqueado con el conteo exacto: *"...está en uso por 1 formación académica"*, *"...está asignado a 2
colegiados"*). En Formación profesional se probó además la navegación maestro-detalle completa (buscar colegiado → ver
sus formaciones → volver a la lista) y la carga de combos (universidades y grados académicos) tanto para crear como para
editar. Base de datos verificada de vuelta a sus conteos originales tras la limpieza de las pruebas. Cero errores de
consola fuera de los esperados de las pruebas negativas.

Validado además: `php -l` en las 6 páginas/API, `node --check` en los 3 JS, balance de llaves en `mantenimientos.css`.

---

## K-bis. Revisión de código de los módulos de Renzo y unificación de la paginación de Centros de estudio

Tras la integración (sección K), se corrió una revisión de código estructurada (8 ángulos: línea por línea,
comportamiento eliminado, cross-file, reutilización, simplificación, eficiencia, altitud, convenciones) sobre el diff
completo contra `develop`. Se descartó tras verificar contra la base de datos viva un falso positivo que 3 ángulos
distintos marcaron de forma independiente: `requisito_colegiado` (minúsculas) en `requisitos.php` **no es un bug** — la
tabla real se llama así en la base, a diferencia de sus tablas hermanas en MAYÚSCULAS.

**8 bugs de correctitud confirmados y corregidos:**

- [x] Fechas de calendario inválidas (`"2023-02-30"`) pasaban la validación de `formaciones_profesionales.php`
  (`strtotime` las normaliza en vez de rechazarlas) y terminaban truncadas en silencio a `0000-00-00` por MySQL. Ahora
  se valida con `checkdate()`.
- [x] `DELETE` en los 3 módulos no verificaba `rowCount()` después de borrar (a diferencia de `categorias.php`) — un
  borrado concurrente por otro admin devolvía "eliminado correctamente" sin haber afectado ninguna fila.
- [x] `actualizar`/`guardar` ejecutaban `UPDATE` sin confirmar antes que el id siga existiendo — mismo problema: un id
  ya borrado respondía "actualizado correctamente" sin cambiar nada.
- [x] La consulta de duplicados en `actualizar` corría antes del guard `id<=0` en `centros_estudio.php` y
  `requisitos.php`, devolviendo un 409 "ya existe" engañoso en vez del 422 "no válido" correcto.
- [x] `formaciones_profesionales.js` nunca mostraba el error de fecha que la API sí devuelve
  (`errors.fp_fecha_reg_titulo`) pese a existir el slot `errorFormacionFecha` en el HTML.
- [x] `obtener_combos` no filtraba grados académicos por estado (inconsistente con el filtro de centros) y, al editar
  una formación cuyo centro de estudio fue desactivado, el `<select>` perdía la selección en silencio. Se agregó el
  filtro y una opción histórica `"(inactivo)"` cuando el valor guardado ya no está entre los activos.
- [x] El `catch` de `abrirModalEditar` era el único de 6 en el archivo que no mostraba mensaje al usuario ante un fallo
  de red/servidor.
- [x] Sin guarda de secuencia en los fetch del maestro-detalle de Formación profesional — una respuesta tardía al
  cambiar de colegiado o de registro a editar podía sobrescribir la vista con datos de otro colegiado/registro. Se
  agregó un contador de secuencia por tipo de solicitud.

Verificado en vivo contra datos reales (creación/edición/borrado de prueba en los 3 módulos, desactivación real de un
centro de estudio para confirmar la opción histórica, luego reactivado).

**Pendiente, de menor prioridad (no bloquea, mismo patrón que el resto del panel):** el placeholder `$canCreateX = true`
se replicó también en estos 3 módulos (ya son 12 archivos en todo el panel); el refetch completo de colegiados al volver
de la vista detalle en Formación profesional podría optimizarse parcheando el contador en vez de recargar todo.

**Unificación de la tabla/paginación de Centros de estudio, Requisitos y Formación profesional:** el borrador de Renzo
(ya corregido en la sección K) traía en los 3 módulos la misma paginación simplificada de solo "anterior/siguiente" con
un texto "Página X de Y", distinta de la numerada con elipsis que usa `categorias.php` (y el resto del panel). Se
reemplazó en los 3 por el mismo motor exacto de `categorias.js` (selector "Mostrar Todos/5/10/15 por página" arriba y
abajo, paginación numerada con elipsis en ambos extremos, sincronizada entre ambos selectores):

- Centros de estudio y Requisitos: un listado cada uno, verificado en vivo contra los 103 centros de estudio y los 14
  requisitos reales.
- Formación profesional tiene **dos vistas** (lista de colegiados → detalle de formaciones de uno) y por eso dos
  paginadores; se extrajo el generador de controles (`crearControlesPaginacion`/`obtenerPaginasVisibles`) a funciones
  compartidas dentro del mismo archivo en vez de duplicar el bloque una segunda vez, distinguiendo el grupo por
  `data-pagination-group="col"|"fp"` en un único listener de clic delegado. Verificado en vivo: 297 colegiados
  paginados, y el detalle de un colegiado con 2 formaciones cambiando el tamaño de página.

---

## J. Integración de `nacionalidades.php` (Gestión de colegiado)

El módulo ya tenía reservado el hueco para este mantenimiento —
`portal-admin/views/colegiatura/colegiatura/administrar/nacionalidades.php`,
`api/gestion_colegiado/nacionalidades.php` y `assets/js/gestion_colegiado/nacionalidades.js` existían como **stubs** (
"Responsable: Pendiente de asignación"), y `$moduleIconMap` en `admin_head.php` ya tenía el ícono (`fa-flag`) esperando.
El compañero responsable entregó un borrador aparte (`nacionalidad.php`, fuera del proyecto) con arquitectura de página
completa (`include`, formularios con recarga de página, menús `onclick` en la celda, `style="display:none"` inline) — se
reconstruyó desde cero siguiendo la arquitectura real de `categorias.php` (AJAX + `maintenance-*`), no se adaptó el
borrador tal cual.

- [x] **Arquitectura AJAX en vez de recarga de página** — el borrador hacía todo el CRUD por `POST` normal con
  `header('Location: ...')` y leía `$_GET['msg']` para mostrar el mensaje. Se reescribió como el resto del módulo: la
  página es una cáscara estática, `nacionalidades.js` consulta `api/gestion_colegiado/nacionalidades.php` (`listar`/
  `crear`/`actualizar`/`cambiar_estado`/`eliminar`) devolviendo JSON, con los mismos modales de confirmación
  (`modalEstadoNacionalidad`, `modalEliminarNacionalidad`) que `categorias.php`, en vez de `confirm()` de JavaScript o
  un `submit()` de formulario oculto.
- [x] **`mysqli` → PDO** — el borrador usaba `config/database.php` (`mysqli`, patrón usado en otras partes del
  proyecto), pero *todos* los demás endpoints de `api/gestion_colegiado/` usan `core/db.php` (PDO). Se migró para no ser
  el único mysqli de la carpeta.
- [x] **Bug real en la etiqueta del campo "Código"** — el borrador pedía "Código (ej. PER)" para `nac_id`, pero `nac_id`
  es en realidad el código numérico ISO 3166-1 (ej. `604` para Perú); `PER`/`PE` son las abreviaturas alfabéticas
  (`nac_abrev_3_dig`/`nac_abrev_2_dig`), verificado contra la fila real de Perú en la base de datos. Se corrigió la
  etiqueta, el placeholder (`Ejemplo: 604`) y la validación (exactamente 1-3 dígitos, normalizado a 3 con ceros a la
  izquierda) para que coincidan con el dato real, no con lo que decía el formulario.
- [x] **`nac_id` no tiene restricción de unicidad en la base de datos** (la llave primaria real es `nac_nombre`,
  verificado con `SHOW KEYS`) — el borrador no comprobaba duplicados de código en absoluto, solo de nombre estaba
  protegido por ser PK. Se agregó una verificación explícita de duplicados por código además de por nombre, igual que
  `categorias.php` hace con nombre/abreviatura, para no terminar con dos países compartiendo el mismo código ISO.
- [x] **Eliminación seguía un patrón `try { DELETE } catch (mysqli_sql_exception)`** para detectar si el registro estaba
  en uso — funciona, pero depende de que MySQLi esté en modo de excepciones y no informa cuántas relaciones existen. Se
  reemplazó por el patrón de `categorias.php`: consultar `COUNT(*)` en `PERSONA` y `TRAMITE_COLEGIATURA` (las dos tablas
  con `FOREIGN KEY (nac_nombre) REFERENCES NACIONALIDAD (nac_nombre)`, confirmado en el dump y en la base viva) *antes*
  de intentar borrar, y devolver el número exacto de personas/trámites afectados en el mensaje de bloqueo.
- [x] **Sin verificación de sesión granular pero consistente con sus hermanos** — el borrador ya usaba `requireLogin()`/
  `requirePermission()`/`hasPermission()` reales, más maduro que el resto de mantenimientos de `gestion_colegiado` (que
  aún están en `$canCrearX = true;` con el comentario "Permisos temporales… se reemplazará por hasPermission ()"). Para
  que la página no quede como la única con permisos reales mientras sus 7 hermanas no los tienen (y sin permisos
  sembrados en la tabla de roles, habría bloqueado el acceso a todo el mundo), se igualó al mismo patrón temporal que
  `categorias.php`/`tipoGradoAcademico.php`/etc. — queda pendiente el mismo día que se active `hasPermission()` para
  todo
  el módulo.
- [x] **Registrado en el menú y en el sistema de CSS por sección** — se agregó la entrada en `admin_menu.php` (dentro de
  "Gestión de colegiado", ícono `fa-flag` ya definido) y `'nacionalidades' => '.../mantenimientos.css'` en
  `$cssSectionMap` de `admin_head.php` (el mapeo de ícono ya existía, pero el de CSS no — sin él, la página habría
  cargado sin ningún estilo del módulo). Se agregó también el bloque de anchos de columna
  `.maintenance-data-table--nacionalidades` en `mantenimientos.css`, siguiendo el mismo patrón por página que usan sus 6
  hermanas.

**Validado con datos reales de la base de datos** (245 nacionalidades ya cargadas): crear con código duplicado
(bloqueado, mensaje correcto), crear nuevo registro, editar y renombrar (la clave primaria es el propio nombre, y la
actualización propaga bien), activar/desactivar, eliminar un registro sin relaciones (correcto) y eliminar "Perú" —
bloqueado con el mensaje exacto *"No se puede eliminar la nacionalidad porque está en uso por 289 personas y 1 trámite.
Puedes editarla o desactivarla."*, calculado en vivo contra la base real. Cero errores de consola fuera de los
`console.error()` esperados de las dos pruebas negativas. Base de datos verificada de vuelta a sus 245 registros
originales tras la limpieza de las pruebas.

Validado además: `php -l` en las tres páginas y en `admin_head.php`/`admin_menu.php`, `node --check` en
`nacionalidades.js`, balance de llaves en `mantenimientos.css`.

---

## I. Revisión 0.2 — Categorías vs. `agenda.php` (Portal Web → Contenido)

`agenda.php` es una página mucho más grande y compleja que Dashboard (calendario, modales de crear/editar con subida de
archivos, vista de lista con paginación propia) — trae su propio archivo `agenda.css` de **4496 líneas** con su propio
mini sistema de diseño (variables `--agenda-*`, radios, sombras), en vez de reutilizar los componentes compartidos de
`admin.css`. Se corrigieron primero los hallazgos de mayor impacto visual/funcional; el barrido exhaustivo de código
muerto (mismo método que `tramites.css`, sección D-quater) se hizo después y está documentado en la sección **I-bis**:

- [x] **Mismo bug de padding a la mitad, con un tercer valor distinto** — `agenda.css` tenía su propia regla
  `.admin-page.page { padding: 20px 28px 24px; }`, que resistía el fix global aplicado en `admin.css` (igual que pasaba
  en `mantenimientos.css`, ver sección H). Corregido a `padding: 16px` en la regla de escritorio; se dejaron intactas
  las 2 reglas responsive (`@media max-width:900px→18px`, `640px→14px`) por ser reducciones progresivas legítimas para
  pantallas chicas.
- [x] **Margen y color del `<h1>` de página distintos** — `.page__header h1` (el tercer sistema de encabezado del panel,
  distinto a `.maintenance-header` de Categorías y a `.admin-page__header` de Dashboard) tenía `margin: 0` (sin espacio
  con el subtítulo) y `color: #111111`. Corregido a `margin: 0 0 8px` y `color: #111827`, igual que Categorías. No se
  tocó el margen del contenedor `.page__header` en sí — a diferencia de Categorías (que usa `margin-bottom` por
  sección), esta página espacia TODAS sus secciones con `gap: 16px` en el contenedor padre `.admin-page.page`; agregarle
  además un margen propio habría duplicado el espacio frente al resto de secciones de la misma página.
- [x] **2 `style="display:none"` inline** — en `#agendaListPanel` (panel de vista "Lista", oculto por defecto) y
  `#agendaPagination` (paginación de la lista, oculta hasta que hay más de una página). Se creó una clase
  `.is-hidden { display:none !important; }` y se actualizaron los **5 puntos de `assets/js/agenda.js`** que manipulaban
  `.style.display` directamente sobre estos 2 elementos (más `#agendaCalendarPanel`, que no tenía estilo inline pero se
  alterna con el mismo mecanismo) para usar `classList.add/remove/toggle('is-hidden')` en su lugar — se verificó en el
  navegador que el switch Calendario/Lista sigue funcionando igual tras el cambio.
- [x] **Cache-busting con `time()`** en `agenda.js`, corregido a `assetVersion()`; `admin-menu.js` no llevaba parámetro
  (correcto, coincide con el resto del panel).
- [x] **Color del botón de peligro/eliminar distinto** — `--agenda-danger: #FF383C` (rojo brillante/coral) vs. `#b91c1c`
  en `.maintenance-primary-button--delete` de Categorías (rojo oscuro). Corregida la variable `--agenda-danger`, lo que
  actualiza consistentemente todos los usos (`.btn-danger`, `.table-action--danger`, `.icon-btn--danger`) de una sola
  vez. Se dejó `--agenda-danger-hover` sin tocar (ya es un tono oscuro razonable) para no alterar la interacción de
  hover de todos los elementos que la comparten, dado que Categorías usa un patrón de hover distinto (invierte a
  contorno) solo para ese botón específico, no generalizable sin riesgo.

**Encontrado pero no modificado — el sistema de botones no es literalmente el mismo que Categorías (`.btn`/
`.btn-primary`/`.btn-secondary`/`.btn-danger` con selectores muy específicos por modal, en vez de
`.maintenance-primary-button`/`.maintenance-secondary-button` genéricas), pero sí funciona correctamente:** se verificó
con grep que cada botón de cada modal (`modalNuevo`, `modalEditar`, `modalEliminar`, `modalFecha`, subida de imagen)
tiene su regla correspondiente — no hay botones sin estilo. Unificar esto al sistema de clases de Categorías requeriría
reescribir selectores en un archivo de 4496 líneas, con riesgo de romper alguno de los ~10 modales — se dejó fuera de
esta pasada.

**Otro hallazgo menor, sin corregir:** quedan 4 lugares en `agenda.js` (líneas ~2160, 2508, 2526, 2927) donde JS sigue
asignando `.style.display` directamente sobre elementos que nunca tuvieron un `style=""` estático en el HTML (filtro de
tarjetas de multimedia, botón de "nuevo" en un modal) — mismo patrón que se corrigió en los 5 puntos de arriba, pero de
menor prioridad porque no parte de una mala práctica visible en el HTML.

Validado: `php -l` en `agenda.php`, `node --check` en `agenda.js`, balance de llaves en `agenda.css`, sweep sin
`style="` restante, y verificación visual en navegador (incluyendo probar el switch Calendario/Lista en vivo tras el
cambio de `agenda.js`).

---

## I-bis. Deduplicación de `agenda.css` (completada)

Mismo método que `tramites.css` (sección D-quater): en vez de borrar "a ojo", primero se extrajeron por script **todas
las clases realmente usadas** en `agenda.php` + `agenda.js` (241, incluyendo las que se arman por interpolación de JS —
`` `agenda-attachment-thumb--${item.type}` ``, `getStatusClass()`, etc. — y por valor de PHP,
`agenda-media-card__thumb--<?php echo $media['tipo']; ?>`) y se compararon contra las 243 clases que aparecen en algún
selector de `agenda.css`. La diferencia (61 candidatas) se verificó **una por una** contra el código real, no solo
contra el resultado del script — varias resultaron falsos positivos porque su selector nunca aparece como texto literal
(se arma en tiempo de ejecución):

- **Falsos positivos (se mantuvieron, están vivas):** `status-chip`, `status-chip--activo`/`--inactivo`
  (`getStatusClass()`), `event-chip--curso`/`--evento`, `is-past`/`is-today`, `detail-card__left-bar`/`--evento`
  (`getLeftBarClass()`), `agenda-toast--success`/`--error`/`--warning`, `agenda-legend`, `agenda-btn-primary--filter`,
  `agenda-attachment-thumb`/`--doc`/`--pdf` (valor dinámico `item.type` puede ser `'pdf'`, aunque el string
  `"agenda-attachment-thumb--pdf"` no aparece literal en ningún archivo).
- **Dos casos de "coincidencia por substring" que habrían engañado una verificación ingenua con `grep`:**
  `toast--error`/`--success`/`--warning` parecían usados porque son substring de `agenda-toast--error` (que sí es
  real) — al revisar el contexto exacto se confirmó que la clase real siempre lleva el prefijo `agenda-`, y que
  `.toast`/`.toast.is-visible`/`.toast--*` (sin prefijo) eran una **generación completa de un toast anterior**, 100%
  reemplazada por `.agenda-toast*` — mismo patrón de "generaciones apiladas" que ya se había visto en `dashboard.css`
  (sección H) y `tramites.css` (D-quater).
- **Dos casos de nombre mal escrito respecto al valor real:** `.agenda-attachment-thumb--video` (el valor real que arma
  el JS es `'vid'`, nunca `'video'`) y `.agenda-media-card__thumb--image` (el valor real es `'img'`, nunca `'image'`) —
  ambos son código muerto (el modificador real `--vid`/`--img` simplemente no tiene regla CSS, lo cual es un defecto
  menor de estilo preexistente, no introducido ni corregido aquí, y de bajo impacto visual ya que el color de fondo por
  defecto del thumb sigue aplicando).
- **Confirmado 100% muerto** (0 coincidencias, ni literal ni dinámico): `agenda-chip*` (6 variantes) y `badge*` (6
  variantes) — dos generaciones más de chips de estado nunca conectadas al HTML, compartiendo bloque con el
  `.status-chip` real; `form-grid`/`form-grid--compact`/`form-field--full`; `filter-actions`/`filter-label`;
  `agenda-filter-btn`; `select-principal__field`; `agenda-btn-secondary--filter`; `current-file`; y un componente
  completo de un rediseño anterior del modal Nuevo/Editar (imagen a la izquierda + subida de logo tipo Bolsa Laboral,
  antes de que se rediseñara a la sección de "Archivos adjuntos" múltiples actual): `agenda-form-logo-field`/
  `agenda-form-logo-upload--drop`/`agenda-form-logo-preview--drop`, `agenda-image-card`/`agenda-image-card__preview`,
  `agenda-image-picker`/`agenda-image-picker__preview`, `agenda-top-layout__media`, `agenda-description-field`,
  `agenda-link-field`, y los IDs `#nuevoArchivo`/`#editArchivo` (el HTML real usa `#nuevoArchivosAdjuntos`/
  `#editArchivoActual`/`#editArchivosAdjuntos`).
- Varios de estos nombres muertos aparecían **mezclados en selectores compuestos junto a nombres vivos** (ej.
  `.status-chip, .agenda-chip, .badge { ... }`, o listas de 20+ selectores en un `@media` de responsive del modal) — se
  quitó únicamente el selector muerto de la lista, dejando intacto el cuerpo de la regla para el selector real, en vez
  de borrar el bloque completo (que habría roto el estilo vivo).

**Verificación de cero regresión:** balance de llaves antes/después (526 `{` = 526 `}`), `php -l` en `agenda.php` (sin
tocar), y verificación visual en navegador ya logueado: calendario (día de hoy resaltado con `is-today`), vista Lista
(`status-chip--activo` en verde), modal "Crear Curso o Evento" completo (fila Tipo/Categoría/Nombre, Descripción,
Archivos adjuntos, fechas/horas, costos), y el toast de error de validación (`agenda-toast--error`) al intentar guardar
sin nombre — los cuatro se ven y funcionan exactamente igual que antes de la limpieza, sin errores nuevos en consola.

**Resultado parcial (solo dedup de clases muertas):** `agenda.css` pasó de **4500 a 3994 líneas (-11%)**.

### Segunda pasada — consolidación de generaciones "AJUSTE FINAL" (completada)

Tal como se anotó al cierre de la primera pasada, quedaba un patrón distinto al de código muerto: el toolbar de filtros
(`.filters--agenda`, `#openNuevoModal`/`#applyFiltersBtn`/`#clearSelectedDate`/`.agenda-btn-primary--filter`,
`.agenda-toolbar__secondary`, `.view-switch`/`.view-switch__item` con sus estados, `.searchbar`, `.filter-field select`/
`.custom-select`/`.custom-select__trigger`) tenía **hasta 4 generaciones sucesivas de la misma regla** repartidas en
distintos puntos del archivo (una base "suelta" cerca de la cabecera del toolbar, un bloque `!important` llamado "FIX
SWITCH CALENDARIO/LISTA", y dos secciones más — "BOTONES FILTRO AGENDA" y "AGENDA - FILTROS MISMO TAMAÑO" — cada una
redefiniendo valores ligeramente distintos con `!important` encima de la anterior). Ningún selector estaba "muerto"
(todos calzan con elementos reales), pero la mayoría de las declaraciones quedaban pisadas y nunca se renderizaban —
exactamente el mismo patrón resuelto antes en `tramites.css`.

**Método:** en vez de leer el CSS "a ojo" para adivinar qué gana, se usó el propio motor de cascada del navegador — se
listaron, en orden real de aparición, **todas** las reglas de `document.styleSheets` que tocan cada selector (con su
`cssText` completo), y se determinó la propiedad ganadora tomando la última declaración de mayor importancia en ese
orden — el mismo criterio que usa el navegador, no una suposición. Esto destapó un caso que habría llevado a una
conclusión equivocada por lectura de código: `.agenda-toolbar__secondary` tiene `display: inline-flex !important` como
declaración ganadora, pero `getComputedStyle` reporta `display: flex` — no es un bug ni una regla que pierde, es
"blockification" de CSS (un elemento `inline-flex` que además es *grid item* de `.filters--agenda` resuelve su tipo de
caja externo a bloque). Se conservó el valor de la hoja de estilos (`inline-flex`) tal cual, no el valor computado,
porque es el que realmente gobierna.

**Verificación de cero regresión:** se capturó `getComputedStyle` (34 propiedades: tamaño, spacing, color, sombra, grid,
etc.) de los 10 elementos del toolbar **antes** de tocar el CSS, se aplicó la consolidación, se recargó la página y se
volvió a capturar exactamente el mismo conjunto **después** — las dos capturas son **idénticas propiedad por
propiedad**, sin una sola diferencia. Además, verificación visual en navegador: el switch Calendario/Lista se ve y
funciona igual (pill roja activa, texto blanco, cambia de pestaña correctamente), el buscador y el select mantienen su
tamaño de 44px, el botón "Nuevo Curso/Evento" mantiene sus 218px de ancho mínimo — y cero errores en consola.

**Resultado final combinado (ambas pasadas):** `agenda.css` pasó de **4500 a 3765 líneas (-16%)**. La reducción total es
menor que en `tramites.css` (-55%) porque la mayor parte del archivo corresponde a componentes realmente usados
(calendario, modales de varios pasos, multimedia); lo eliminado en ambas pasadas es específicamente código muerto de
rediseños anteriores y generaciones de reglas superpuestas, no relleno genérico.

---

---

## H. Revisión 0.2 — Categorías vs. Dashboard.php (medición real en navegador, no solo código)

El docente pidió comparar exhaustivamente los estilos de `categorias.php` (referencia aprobada por el Ing. Marlon)
contra el resto del panel, empezando por Portal Web → `dashboard.php`. Se midieron valores computados reales
(`getComputedStyle`) en el navegador para ambas páginas, no solo lectura de código — un primer intento de lectura
directa del código llevó a una falsa alarma (diferencia de `font-size` de `<h1>` que resultó ser un artefacto de
viewport de la herramienta de preview, no un bug real).

**Regla de oro para este apartado, confirmada por el usuario:** como `categorias.php` ya está aprobada, cuando hay una
diferencia, **se ajusta el resto del panel para igualar a Categorías**, nunca al revés.

- [x] **Padding general de página a la mitad en Categorías (16px) vs. el resto del panel (32px)** — hallazgo mayor.
  Causa: `mantenimientos.css` tenía `.admin-content>main.admin-page.page { padding: 16px 16px 16px !important; }` bajo
  el comentario "Separación entre encabezado y filtros" — el selector usado (el contenedor general de toda la página)
  redujo el padding de **toda la página**, no solo el espacio puntual entre encabezado y filtros. Se corrigió cambiando
  la regla compartida `.admin-page` en `admin.css` (de la que heredan las +30 páginas del panel) de `32px` a `16px`, y
  se eliminó la regla ahora redundante en `mantenimientos.css`. Se encontraron y limpiaron 2 duplicados que habrían
  chocado con el cambio: un `.admin-page{padding:32px!important}` repetido dentro del propio `admin.css`, y otro en
  `bolsa_laboral.css`. Verificado en navegador: Dashboard pasó de 32px a 16px, igual que Categorías.
- [x] **Margen inferior del `<h1>` de página distinto** — Categorías (`.maintenance-header__content h1`) usa
  `margin: 0 0 8px`; Dashboard (`.admin-page__header h1`, en `admin.css`, compartida por todo el panel) usaba
  `margin: 0 0 6px`. Corregido a `8px`.
- [x] **Color del subtítulo bajo el `<h1>` distinto** — Categorías usa `#6b7280`; Dashboard usaba `#8e8e93`. Corregido
  en `admin.css`.
- [x] **Color del ícono de módulo en el `<h1>` distinto** — Categorías usa `#c90000` (hardcoded en
  `mantenimientos.css`); Dashboard usaba `var(--admin-red)` = `#ed1925`, una variable compartida con otros usos no
  relacionados (se sobreescribió solo esta declaración puntual a `#c90000`, sin tocar la variable `--admin-red` en sí,
  para no afectar esos otros usos).
- [x] **Borde de `.admin-panel` sin color definido** — la regla `border: 1px solid;` (sin especificar color) hacía que
  el borde heredara `currentColor` (casi negro, medido `rgb(17,17,17)`), en vez de un gris claro. Corregido a
  `border: 1px solid #e5e7eb;` + sombra igualada a la de `.maintenance-list-card` (`0 1px 3px rgba(15,23,42,0.05)`).
- [x] **Limpieza de las 4 tarjetas de estadística del Dashboard (`.metric-card--*`), sin equivalente en Categorías pero
  encontrada de paso:** existían **tres generaciones superpuestas** de la misma regla de color para las 4 tarjetas
  (Total publicaciones/Archivos multimedia/Documentos/Publicaciones este mes):
    1. Una en `dashboard.css` (nombres de clase `--yellow`/`--blue`) — nunca usada por el PHP real (que emite `--gold`/
       `--brown`), 100% muerta.
    2. Una en `admin.css` (nombres de clase `--gray`/`--gold`/`--brown`/`--cyan`, sin `!important`) — completamente
       pisada por la generación 3.
    3. La activa, en `admin.css` (selector `.admin-metrics .metric-card--*`, con `!important`) — con comentarios que
       confesaban el problema: `/* Card 2 - Verde */` sobre una clase llamada `--gold`, `/* Card 3 - Amarillo */` sobre
       una llamada `--brown`.

  A pedido del usuario, se mantuvieron los colores tal cual se ven hoy (gris/verde/amarillo/celeste) y se corrigió el
  **nombrado** para que coincida con la realidad: `--gold` → `--green`, `--brown` → `--yellow` (`--gray` y `--cyan` ya
  eran correctos). Se eliminaron las generaciones 1 y 2 (código muerto) y se quitaron los `!important` de la generación
  activa, ya innecesarios sin las generaciones muertas compitiendo. Se actualizó
  `portal-admin/views/portalWeb/dashboard.php` (`$metricas[]['variant']`) a los nuevos nombres. Verificado en navegador:
  cero cambio visual, mismos colores exactos.

- [x] **`dashboard.css` casi completo era código muerto o duplicado dañino de una convención de nombres anterior** — al
  hacer el barrido general de "malas prácticas" que pidió el usuario (más allá de la comparación puntual con
  Categorías), se comparó cada clase que `dashboard.php` realmente usa contra lo definido en `dashboard.css`, y resultó
  que de ~230 líneas, solo **9** correspondían a una regla realmente necesaria:
    - Código 100% muerto (nunca usado por el HTML real, de una nomenclatura vieja nunca actualizada):
      `.dashboard-title`/`.dashboard-subtitle`/`.dashboard-main-grid`/`.dashboard-panel*`/`.dashboard-metrics`/
      `.dashboard-stats-section`, `.publication-item*` (nomenclatura vieja de lo que ahora es `.recent-item*`),
      `.quick-action-card`/`.quick-actions-grid` (nomenclatura vieja de `.quick-action`), `.stats-bar*`/
      `.stats-visual-item*`/`.stats-tag`/`.tag--*` (nomenclatura vieja de `.progress-bar`/`.view-stat-item`/
      `.type-chip`), `.scheduled-item__edit`/`__main` (nomenclatura vieja de `.btn-edit`/`__content`+`__title`).
    - **Peor que muerto — duplicados activos que pisaban el diseño real de `admin.css`:** `.status-chip` (definido dos
      veces dentro del propio `dashboard.css`, con valores que además chocaban con el `.status-chip` ya bien definido en
      `admin.css`: `admin.css` usa `height:30px`/`font-size:13px`/`padding:7px 14px`/fondos translúcidos, mientras los
      restos de `dashboard.css` forzaban `font-size:10-11px`/`padding:4-5px 12px`/fondos sólidos pastel — al cargar
      después, ganaban parcialmente sobre `admin.css` según la propiedad) y `.scheduled-item__type`/
      `.scheduled-item__date` (mismo problema: `admin.css` define `font-size:12px`/`color:#686868`, los restos de
      `dashboard.css` forzaban `font-size:9-10px`/`color:#777`).
    - Se reescribió `dashboard.css` dejando **solo** la regla realmente necesaria y sin conflicto: `.recent-item__title`
      (agrega el truncado a 2 líneas vía `-webkit-line-clamp`, que `admin.css` no cubre). Verificado en navegador que el
      status-chip ahora usa los valores correctos de `admin.css` (antes forzados a los viejos) y que nada se rompió
      visualmente.

Validado: `php -l` en `dashboard.php`, balance de llaves en `admin.css`/`dashboard.css`/`mantenimientos.css`/
`bolsa_laboral.css`, y verificación visual en navegador (captura antes/después, más `getComputedStyle` en vivo)
confirmando que el Dashboard no se rompió con el cambio de padding, que las tarjetas de estadística se ven idénticas
tras el renombrado, y que los status-chip/scheduled-item ahora usan el diseño real de `admin.css` sin la interferencia
del CSS muerto.

---
---

## E. Revisión de GitHub Copilot sobre el PR (post-auditoría)

Al abrir el PR de esta auditoría, la revisión automática de Copilot marcó "Changes recommended" con 3 hallazgos. Solo 2
vinieron con detalle accionable (archivo + comportamiento esperado):

- [x] **`api/banners_accesos.php`** — no llamaba `isLoggedIn()` explícitamente; un rechazo por permisos cae en el
  `catch` global y responde **400** en vez de 401/403. Corregido: guardia `isLoggedIn()`→401 y `hasPermission()`→403 por
  acción, con `exit` inmediato, antes del `try`.
- [x] **`api/configuracion.php`** — mismo problema. Misma corrección.
- [x] **`portal-admin/estructura/guardar_home_config.php`** (no mencionado explícitamente por Copilot, pero con el mismo
  defecto y peor: su `catch` nunca llamaba `http_response_code()`, así que un rechazo por permisos respondía **HTTP
  200** como si hubiera tenido éxito) — corregido con el mismo patrón, más `http_response_code(500)` en el catch de
  errores reales.
- [ ] **"HTML inválido en nuevas pantallas de `gestion_colegiado`"** — sin detalle de archivo/línea en lo publicado por
  Copilot. Verificado por código: sin `id` duplicados y sin desbalance de etiquetas (`div`, `section`, `form`, `table`,
  `tr`, `th`, `td`, `button`, `label`, `nav`, `header`, `footer`, `main`) en las 8 páginas del grupo. No se pudo
  reproducir con las herramientas disponibles (requiere sesión + BD para renderizar). Pendiente: revisar el comentario
  en línea directo en GitHub (el resumen por correo no trae el detalle).
- [ ] **"Tailwind config no se aplica en `multimedia.php`"** — el patrón usado (`tailwind.config = {...}` en un
  `<script>` separado, después del script del CDN) es el que la propia documentación oficial de Tailwind Play CDN
  recomienda; posible falso positivo del bot. Pendiente confirmar con el comentario en línea de GitHub o con una prueba
  visual real.
- [x] **`api/configuracion.php` (2da vuelta de revisión, hallazgo nuevo y real):** la validación de subida de
  logos/íconos/simbología solo comprobaba la extensión del nombre de archivo (`configuracionExtensionValida()`),
  bypasseable renombrando cualquier archivo. Además los SVG pueden contener `<script>`/`on*=` embebido (XSS almacenado
  si se abren directo). Se agregó `configuracionMimeValido()` (verifica el MIME real vía `finfo`, y para SVG que el
  contenido realmente sea `<svg>`) y `configuracionSanitizarSvg()` (elimina `<script>`, atributos `on*` y URIs
  `javascript:` antes de guardar). Los 3 puntos de subida se refactorizaron a una función común
  `configuracionGuardarArchivoSubido()`.

---

## F. Segunda pasada: unificación visual fina de los 7 mantenimientos vs. `categorias.php`

Aunque los 7 mantenimientos (`estados_habilitacion`, `grados_academicos`, `situaciones_laborales`, `datos_generales`,
`familiar`, `vinculo_familiar`, `informacion_laboral`) ya seguían el esqueleto de `categorias.php`, comparándolos línea
por línea contra la referencia se encontraron 3 diferencias visuales reales (el docente ya notó la primera al revisar
`estados_habilitacion.php`):

- [x] **Color del texto "Mostrando X a Y de Z registros" distinto al de Categorías** — el `<span>` del pie de la tabla
  en `categorias.php` tiene `class="maintenance-list-summary"` (gris `#6b7280`, definida en `mantenimientos.css`); en
  los 7 mantenimientos el `<span>` no tenía ninguna clase, así que heredaba el color de texto por defecto (más oscuro).
  Se agregó la clase en los 7 archivos PHP.
- [x] **Botones de "Acciones" con un patrón distinto al aprobado** — `categorias.php` muestra 3 botones de ícono en
  línea (editar / activar-desactivar / eliminar, clases `.row-actions--inline` + `.row-actions-button`), mientras los 7
  mantenimientos usaban un menú desplegable de "⋮" (`.row-actions-menu` con ítems de texto+ícono) — un patrón
  visualmente distinto que nunca se actualizó cuando se aprobó el diseño de Categorías. Se reescribió el HTML generado
  en los 7 archivos `.js` para usar el mismo patrón de 3 botones en línea, con los mismos íconos que Categorías
  (`fa-regular fa-pen-to-square` editar, `fa-solid fa-ban`/`fa-solid fa-check` activar-desactivar,
  `fa-solid fa-trash-can` eliminar). `informacion_laboral.js` solo tiene editar/eliminar (no maneja activar-desactivar,
  coherente con que su tabla no tiene esa acción). Las clases CSS (`.row-actions--inline`,
  `.row-actions-button--activate/--deactivate/--danger`) ya existían en `mantenimientos.css` (creadas para Categorías),
  así que no hizo falta tocar CSS. Los `data-action` de cada página se mantuvieron sin cambio (algunas páginas usan
  sufijos como `-datos`/`-familiar`/`-vinculo`) para no romper sus manejadores de clic existentes. El código muerto de
  apertura de menú (`if (accion === 'abrir-menu')`) se dejó intacto en los 7 archivos, igual que ya existe sin usarse en
  `categorias.js`.
- [x] **Ícono de módulo faltante en el `<h2>` de "X registrados"** — `categorias.php` tiene el ícono tanto en el `<h1>`
  de la página como en el `<h2>` de la tarjeta de listado; los 7 mantenimientos solo lo tenían en el `<h1>` (agregado en
  la primera pasada de esta auditoría). Se agregó también en el `<h2>` de los 7.

- [x] **Paginación agregada a los 7 mantenimientos** — `categorias.php` tenía un sistema de paginación (selector
  "Mostrar 5/10/15/Todos" + controles de página superior e inferior) que ninguno de los 7 mantenimientos implementaba;
  simplemente listaban todos los registros sin paginar. Se replicó exactamente el mismo sistema (mismos IDs con el
  patrón `paginacion<Modulo>Superior/Inferior`, `registrosPorPagina<Modulo>[Inferior]`, mismas clases
  `.maintenance-pagination`/`.maintenance-page-size`/`.maintenance-list-controls[--bottom]`, ya existentes en
  `mantenimientos.css`) en los 7 archivos PHP (markup del header/footer) y sus `.js` correspondientes: estado de
  página/tamaño de página, recorte (`slice`) del arreglo filtrado, botones prev/siguiente/números con elipsis para +5
  páginas, y el contador "Mostrando X a Y de Z registros" ahora consciente de la página actual. `informacion_laboral.js`
  no tiene filtro de estado (solo búsqueda), pero la paginación se agregó igual sobre su único filtro de texto.

- [x] **Bug de copia-pega corregido (preexistente, encontrado al tocar la paginación):** `grados_academicos.js` y
  `situaciones_laborales.js` fueron copiados de `estados_habilitacion.js` sin terminar de renombrar los textos — 50
  apariciones en cada archivo de "estado de habilitación"/"Estado de habilitación"/"estados de habilitación" en mensajes
  de usuario (confirmaciones, errores, toasts, comentarios de código) que en realidad debían decir "grado
  académico"/"situación laboral". Corregidas las 50 líneas en ambos archivos, línea por línea, con concordancia de
  género revisada a mano: `grados_academicos.js` necesitó además corregir artículos/adjetivos (la→el,
  seleccionada→seleccionado, registrada→registrado, actualizada→actualizado, eliminada→eliminado, Nueva→Nuevo, "de
  la"→"del") porque "grado" es masculino y el texto original copiado usaba artículos femeninos;
  `situaciones_laborales.js` no lo necesitó ya que "situación" ya es femenino y coincidía con los artículos originales.
  Verificado con grep que no quedó ningún "estado de habilitación" ni error de concordancia de género (`el situación`/
  `la grado`/etc.) en ninguno de los dos archivos.
- [x] **`window.alert(...)` de depuración eliminados en los 8 mantenimientos** (Categorías + los 7) — cada formulario de
  crear/editar/cambiar-estado/eliminar mostraba un `alert()` nativo del navegador ("localhost dice...") tras la
  operación, dejado ahí solo para verificar que la API respondía durante el desarrollo. En los 4 casos se confirmó que
  el modal ya se cierra y la tabla ya se recarga **antes** del `alert()`, así que quitarlo no elimina ninguna
  retroalimentación real al usuario — solo el popup bloqueante de prueba. Eliminadas las 29 llamadas (4 por página en
  las 5 con formato multilínea, 3 en las 3 de formato compacto) sin dejar código huérfano; `node --check` sin errores en
  los 8 archivos.
- [x] **Columna principal sin negrita en 4 de los 7 mantenimientos** — en `categorias.php` (y ya también en
  `estados_habilitacion`/`grados_academicos`/`situaciones_laborales`) la columna del dato identificador usa
  `<td class="category-name">` (negrita `font-weight:600` + color `#111827`, definida en `mantenimientos.css`).
  `datos_generales.js` (Razón social), `familiar.js` (Nombre completo) y `vinculo_familiar.js` (Descripción — el caso
  que se notó en la revisión visual, con valores "Padre"/"Madre"/etc. sin negrita) no tenían la clase en absoluto.
  `informacion_laboral.js` (Colegiado) sí resaltaba pero con un `<strong>` inline en vez de la clase compartida — mismo
  problema de fondo (inconsistencia de mecanismo, no solo visual). Se agregó/unificó `class="category-name"` en las 4
  columnas principales.

Validado: `php -l` sin errores y `node --check` sin errores de sintaxis en los 14 archivos `.php`/`.js` tocados (7 del
punto de estilos + los mismos 7 con la paginación).

---

## G. Reorganización en 4 áreas independientes (Portal Web / Colegiatura / Eventos / Pagos)

Requerimiento del docente (documento `Reoordenar Intranet.docx`): las 4 tarjetas de `inicio.php` deben llevar a 4 áreas
del panel con sidebar propio, en vez del sidebar único actual que muestra absolutamente todo (Sistema de Seguridad,
Gestión de Contenido, Gestión Operativa, Estructura, Colegiatura, Eventos, Pagos y Gestión de Colegiado) sin importar en
qué página se esté.

**Causa raíz encontrada:** `admin_menu.php` es un solo arreglo plano con 8 grupos de nivel superior, y
`admin_sidebar.php` los renderiza TODOS sin filtrar, en cada página del panel.

**Estructura confirmada con el Word** (con niveles de sangría reales):

- **Portal Web** → Dashboard, Contenido (Agenda/Bolsa laboral/Comisiones/Documentos
  institucionales/Multimedia/Publicaciones), Gestión operativa (Mesa de partes/Tickets/Trámites), Configuración (Banners
  y accesos rápidos/Página de inicio/Identidad visual/Ambientes/Cargos/Etiquetas/Tipo de trámites/Usuarios/Asignar
  permisos)
- **Colegiatura** → Ubigeo, Aseguradora
- **Eventos** → Tipo de evento, Regiones
- **Pagos** → Persona, Cliente, Colegiado, Concepto de cobro, Forma de pago, Tipo de comprobante de pago, Tipo de
  documento de identidad

El Word **no menciona "Gestión de Colegiado"** (Categorías, Estados de habilitación, Grados académicos, Situaciones
laborales, Datos generales, Familiar, Vínculo familiar, Información laboral — todo el trabajo previo de esta auditoría).
En `admin_menu.php` este grupo ya existía bajo la etiqueta `'Mantenimientos temporales'`, señal de que nunca se le
asignó un lugar definitivo. **Decisión del usuario: se integra al área Colegiatura** (coincide con la descripción de esa
tarjeta en `inicio.php`: "Gestiona información de la colegiatura y de los colegiados").

- [x] **`admin_menu.php`** — se agregó la clave `'area'` (`portal_web`/`colegiatura`/`eventos`/`pagos`) a cada uno de
  los 8 grupos de nivel superior. El grupo de Gestión de Colegiado se renombró de `'Mantenimientos temporales'` a
  `'Gestión de colegiado'` y se le asignó `area: colegiatura`.
- [x] **`admin_sidebar.php`** — se agregó un mapeo `$adminAreaPorSeccion` que traduce los 11 valores reales de
  `$currentSection` que ya usan las páginas (`dashboard`, `contenido`, `gestion_operativa`, `configuracion`, `sistema`,
  `estructura`, `ambientes` → `portal_web`; `colegiatura`, `gestion_colegiado` → `colegiatura`; `eventos`; `pagos`) a su
  área, y se filtra `$adminMenu` por `$currentArea` antes de aplicar el filtro de permisos existente. **No fue necesario
  tocar cada página individual** — la detección de área es automática a partir del `$currentSection` que cada página ya
  declaraba (aunque de forma inconsistente entre sí; se auditaron los 11 valores reales con grep antes de armar el
  mapeo, no se adivinó ninguno). `api/menu.php` (usado por la matriz de permisos) sigue leyendo `$adminMenu` sin filtrar
  por área — correcto, esa pantalla necesita ver todos los módulos del sistema, no solo los de un área.
- [x] **`inicio.php`** — las 4 tarjetas ahora son enlaces reales: Portal Web → `dashboard.php` (antes apuntaba a
  `categorias.php`, que ya no pertenece a esta área), Colegiatura → `categorias.php` (antes sin `href`, tarjeta no
  funcional), Eventos → `tipo_evento.php` (antes `<article>` deshabilitado con badge "Próximamente"), Pagos →
  `personas.php` (mismo caso). Se quitaron las clases `module-card--disabled` y los badges de "Próximamente".
- [x] **`admin_topbar.php`** — se agregó un botón "Inicio" (ícono de casa) junto al de ayuda, ya que antes no existía
  ninguna forma de volver a `inicio.php` para cambiar de área una vez dentro de una.

**Nota de decisión del landing page de cada tarjeta:** no está especificado en el Word cuál debe ser la primera página
de cada área — se eligió la primera opción semánticamente más relevante de cada lista (para Colegiatura,
`categorias.php` en vez de `ubigeo.php`, porque Gestión de Colegiado es el contenido principal de esa área). Confirmar
con el docente si prefiere otro landing.

Validado: `php -l` sin errores en `admin_menu.php`, `admin_sidebar.php`, `inicio.php`, `admin_topbar.php`, y
**verificado en vivo en el navegador** (login real) probando las 4 tarjetas: Portal Web muestra solo
Dashboard/Contenido/Gestión operativa/Configuración; Colegiatura muestra solo Colegiatura (Ubigeo/Aseguradora) + Gestión
de colegiado (los 8 mantenimientos); Eventos muestra solo Tipo de Evento/Regiones; Pagos muestra los 7 mantenimientos de
pagos. El botón "Inicio" en la topbar funciona correctamente para cambiar de área.

---

## A. Hallazgos transversales (afectan a varias páginas a la vez — corregir aquí primero rinde más)

| # | Hallazgo                                                                                                                                    | Alcance                                                                                                                                                                                                                                                                                                                                                           | Acción                                                                                                                        |
|---|---------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------------------------------------------|
| 1 | `.admin-breadcrumb` redefinido a mano (con colores distintos entre sí) en vez de heredar de `admin.css`                                     | `tramites.css`, `tickets.css`, `mesa_partes.css`, `agenda.css`, `contenido.css`, `documentos.css`, `bolsa_laboral.css`, `comisiones.css`, `comisiones_admin.css`, `public.css`, y `<style>` inline en `Usuarios.php`, `Roles.php`, `Permisos.php`, `configuracion.php`, `Banners_AccesosRapidos.php`, `pagina_portal.php`, `pagina_inicio.php`, `menu_portal.php` | Borrar el bloque local de cada uno, dejar que herede de `admin.css` (igual que hicimos en Categorías)                         |
| 2 | `font-family: 'Inter', sans-serif` escrito a mano en vez de `var(--font-primary)`                                                           | `dashboard.css`, `usuarios.css`, `documentos.css`, `tramites.css`, `agenda.css`, `contenido.css`                                                                                                                                                                                                                                                                  | Reemplazar por `var(--font-primary, ...)` como se hizo en `admin.css`                                                         |
| 3 | Ningún módulo fuera de Categorías tiene el ícono de módulo en su `<h1>`/`<h2>`                                                              | Todas las páginas excepto `categorias.php` (ni siquiera los otros 7 de Gestión de Colegiado lo tienen aún)                                                                                                                                                                                                                                                        | Registrar clave en `$moduleIconMap` (`admin_head.php`) + agregar `<i class="fa-solid <?= e($moduleIcon) ?>">` en su `h1`/`h2` |
| 4 | Ninguna tabla fuera de Categorías tiene clase de aislamiento (`--modulo`) ni el sistema de columnas por `:nth-child()`                      | Todas las páginas con tabla (ver lista en sección B)                                                                                                                                                                                                                                                                                                              | Aplicar la receta de la sección 4 de la guía                                                                                  |
| 5 | Los botones de acción de las demás secciones usan un patrón distinto al de `.row-actions-button` (viven en sus `.js`, aún no inventariados) | Sistema de Seguridad, Gestión de Contenido, Gestión Operativa, Pagos, Colegiatura, Eventos                                                                                                                                                                                                                                                                        | Cada responsable de sección revisa su `.js` y decide si migra ahora o lo deja anotado como pendiente                          |

---

## B. Por sección (con archivos y estado actual)

### Gestión de Colegiado — ya en curso (tu equipo)

- [x] `categorias.php` — referencia oficial, ya aprobado por el docente
- [x] `datos_generales.php` — mismo patrón limpio que el resto del grupo (sin `<style>` embebido, sin estilos inline,
  backend con `isLoggedIn()` consistente). Se corrigieron las mismas 3 cosas: (1) ícono de módulo faltante en el `<h1>`;
  (2) tabla sin clase de aislamiento — agregada `.maintenance-data-table--datos-generales` (6 columnas: ID 6% / Razón
  social 28% / Email 22% / Teléfono 16% / Estado 12% / Acciones 16%, suman 100%) en `mantenimientos.css`; (3) `<script>`
  de `datos_generales.js` sin cache-busting — agregado `assetVersion()`.
  `assets/js/gestion_colegiado/datos_generales.js` revisado: cero `style="..."` u `onmouseover`/`onmouseout` inline.
- [x] `familiar.php` — mismo patrón limpio que el resto del grupo (sin `<style>` embebido, sin estilos inline, backend
  con `isLoggedIn()` consistente, `api/gestion_colegiado/familiares.php`). Se corrigieron las mismas 3 cosas: (1) ícono
  de módulo faltante en el `<h1>`; (2) tabla sin clase de aislamiento — agregada `.maintenance-data-table--familiar` (5
  columnas: ID 6% / Nombre completo 34% / Vínculo 22% / Estado 18% / Acciones 20%, suman 100%) en `mantenimientos.css`;
  (3) `<script>` de `familiar.js` sin cache-busting — agregado `assetVersion()`.
  `assets/js/gestion_colegiado/familiar.js` revisado: cero `style="..."` u `onmouseover`/`onmouseout` inline.
- [x] `vinculo_familiar.php` — mismo patrón limpio que el resto del grupo (sin `<style>` embebido, sin estilos inline,
  backend con `isLoggedIn()` consistente, `api/gestion_colegiado/vinculos_familiares.php` — nota: el nombre del endpoint
  es plural aunque la página es singular, ya coincide con `vinculo_familiar.js`, no es un bug). Se corrigieron las
  mismas 3 cosas: (1) ícono de módulo faltante en el `<h1>` (ya estaba registrado como `fa-link` en `$moduleIconMap`);
  (2) tabla sin clase de aislamiento — agregada `.maintenance-data-table--vinculo-familiar` (4 columnas: ID 8% /
  Descripción 52% / Estado 20% / Acciones 20%) en `mantenimientos.css`; (3) `<script>` de `vinculo_familiar.js` sin
  cache-busting — agregado `assetVersion()`. `assets/js/gestion_colegiado/vinculo_familiar.js` revisado: cero
  `style="..."` u `onmouseover`/`onmouseout` inline.

**Grupo "Gestión de Colegiado — ya en curso" completo (6/6 páginas implementadas, unificadas):** `categorias.php`
(referencia), `estados_habilitacion.php`, `tipoGradoAcademico.php`, `situaciones_laborales.php`, `datos_generales.php`,
`familiar.php`, `vinculo_familiar.php`. Las 4 restantes (`centros_estudio.php`, `formaciones_profesionales.php`,
`nacionalidades.php`, `requisitos.php`) siguen siendo stubs vacíos sin implementar — no aplica la guía todavía.

- [x] `estados_habilitacion.php` — página ya muy alineada a la referencia de Categorías (mismo esqueleto `require`
  /breadcrumb/`maintenance-*`, sin `<style>` embebido ni estilos inline).
  `api/gestion_colegiado/estados_habilitacion.php` valida sesión (`isLoggedIn()`) igual que
  `api/gestion_colegiado/categorias.php` — el control por acción queda pendiente para cuando se reemplacen los
  `$can...=true` temporales por `hasPermission()` en todo el grupo de mantenimientos (no es un hallazgo nuevo de esta
  página). Se corrigieron 3 cosas puntuales: (1) faltaba el ícono de módulo en el `<h1>` (hallazgo transversal #3 de la
  guía — tampoco lo tenían las otras 7 páginas del equipo); (2) la tabla no tenía clase de aislamiento por módulo
  (hallazgo #4) — se agregó `.maintenance-data-table--estados-habilitacion` con los mismos anchos por columna que
  `--categorias` (mismas 5 columnas: ID/Nombre/Abreviatura/Estado/Acciones) en `mantenimientos.css`; (3) el `<script>`
  de `estados_habilitacion.js` no tenía ningún cache-busting (ni siquiera `time()`) — se agregó
  `?v=<?= assetVersion(...) ?>` igual que en `categorias.js`. Revisado también
  `assets/js/gestion_colegiado/estados_habilitacion.js`: cero `style="..."` u `onmouseover`/`onmouseout` inline.
- [x] `tipoGradoAcademico.php` — mismo patrón limpio que `estados_habilitacion.php` (sin `<style>` embebido, sin estilos
  inline, backend con `isLoggedIn()` igual que el resto del grupo, pendiente el mismo TODO de `hasPermission()`
  compartido). Se corrigieron las mismas 3 cosas: (1) ícono de módulo faltante en el `<h1>`; (2) tabla sin clase de
  aislamiento — agregada `.maintenance-data-table--grados-academicos` (4 columnas: ID 8% / Nombre 52% / Estado 20% /
  Acciones 20%, suman 100%) en `mantenimientos.css`; (3) `<script>` de `grados_academicos.js` sin ningún cache-busting —
  agregado `assetVersion()`. `assets/js/gestion_colegiado/grados_academicos.js` revisado: cero `style="..."` u
  `onmouseover`/`onmouseout` inline.
- [x] `situaciones_laborales.php` — mismo patrón limpio que `estados_habilitacion.php`/`tipoGradoAcademico.php` (sin
  `<style>` embebido, sin estilos inline, backend con `isLoggedIn()` igual que el resto del grupo). Se corrigieron las
  mismas 3 cosas: (1) ícono de módulo faltante en el `<h1>`; (2) tabla sin clase de aislamiento — agregada
  `.maintenance-data-table--situaciones-laborales` (4 columnas: ID 8% / Nombre 52% / Estado 20% / Acciones 20%) en
  `mantenimientos.css`; (3) `<script>` de `situaciones_laborales.js` sin cache-busting — agregado `assetVersion()`.
  `assets/js/gestion_colegiado/situaciones_laborales.js` revisado: cero `style="..."` u `onmouseover`/`onmouseout`
  inline.
- [x] `informacion_laboral.php` — **el archivo "viejo" resultó ser un stub vacío, no una versión funcional distinta:**
  `portal-admin/gestion_colegiado/informaciones_laborales.php` (plural) eran solo 18 líneas con un bloque de comentario
  ("Responsable: Pendiente de asignación", igual que `centros_estudio.php`/`nacionalidades.php`/etc.) — nunca tuvo HTML,
  JS propio ni se referenciaba en `admin_menu.php` ni en ningún otro archivo. **Confirmado huérfano (grep en todo el
  repo) y borrado** a pedido del equipo. El backend real (`api/gestion_colegiado/informaciones_laborales.php`, sí
  plural, archivo distinto que sí se queda) es compartido correctamente por la página nueva vía
  `informacion_laboral.js` — valida sesión con `isLoggedIn()`, consistente con el resto del grupo.
  Página nueva (`informacion_laboral.php`, singular): mismo patrón limpio, sin `<style>` embebido ni estilos inline. Se
  corrigieron las mismas 3 cosas: (1) ícono de módulo faltante en el `<h1>` (ya registrado como `fa-building`); (2)
  tabla sin clase de aislamiento — agregada `.maintenance-data-table--informacion-laboral` (7 columnas, sin ID:
  Colegiado 22% / Centro laboral 20% / Cargo 14% / Ubicación 14% / Teléfono 12% / Actual 8% / Acciones 10%) en
  `mantenimientos.css`; (3) `<script>` de `informacion_laboral.js` sin cache-busting — agregado `assetVersion()`.
  `assets/js/gestion_colegiado/informacion_laboral.js` (1706 líneas aprox.) revisado: cero `style="..."` u
  `onmouseover`/`onmouseout` inline.
- [ ] `centros_estudio.php`, `formaciones_profesionales.php`, `nacionalidades.php`, `requisitos.php` — son *stubs*
  vacíos (14-18 líneas), sin implementar aún; no aplica la guía todavía, falta construirlos

### Sistema de Seguridad

CSS 100% inline por archivo (sin CSS externo propio) — cada uno con su propia copia del breadcrumb.

- [x] `Usuarios.php` — `api/usuarios.php` **ya estaba bien protegido** (auth + `hasPermission('gestion_usuarios', ...)`
  por cada acción: `listar`/`obtener`→view, `crear`→create, `editar`→edit, `suspender`→suspend, `cambiar_estado`
  →disable, `eliminar`→delete; la acción `exportar`, que expone DNI/nombre/email/teléfono/dirección/usuario/roles en
  CSV, sí tiene `requirePermission('gestion_usuarios', 'export')` inline al inicio del case) — sin hallazgos de
  seguridad, buena noticia igual que en `Roles.php`.
  Estructura: `<head>` duplicado consolidado, `include`→`require_once` (×2), breadcrumb dead-link corregido, ícono
  agregado (`fa-users`). Se eliminaron **dos bloques HTML comentados de UI duplicada y muerta** (un botón "Nuevo
  Usuario" con clases `.btn/.btn-primary` nunca usadas, y una barra de búsqueda/filtros duplicada de la real que sí está
  activa más abajo — verificado antes de borrar que cada bloque tenía su contraparte viva en el mismo archivo, y
  confirmado con conteo de `<div>`/`</div>` antes/después que el borrado no arrastró ninguna etiqueta real). Colisión de
  variables CSS: `--color-primary: #0088FF` (genérico, chocando con `global.css`) renombrado a
  `--usuarios-primary: #C90000` (su único consumidor, `.btn-primary`, estaba en el código muerto ya eliminado, así que
  se fijó al rojo real del sitio por consistencia). Se eliminó CSS muerto confirmado por grep
  (`.btn/.btn-primary/.btn-secondary/.btn-danger`, reset `box-sizing` duplicado, `.admin-breadcrumb*` y
  `.admin-page{padding:32px!important}` ya cubiertos por `admin.css`). Los 3 `style="..."` inline (altura de fila de
  cabecera de tabla, z-index de modal, max-height de scroll de modal) se convirtieron a clases reales
  (`.usuarios-table-header-row`, `.usuarios-modal-topmost`, `.usuarios-modal-scroll`). El `<style>` embebido se trasladó
  a `assets/css/usuarios.css` (ya existente, reutilizado por `ambiente.php`), registrado en `$cssSectionMap`/
  `$moduleIconMap`. Cache-busting de `usuarios.js` (`?v=<?php echo time(); ?>`) corregido a `assetVersion()`. Revisado
  también `assets/js/usuarios.js` (1706 líneas): cero `style="..."` u `onmouseover`/`onmouseout` inline — limpio.
- [x] `Roles.php` (menú: "Cargos") — **el backend ya estaba bien protegido** (`api/cargos.php` y `api/usuarios.php`
  validan sesión y permiso en cada acción, incluida `sincronizar_roles_usuario`) — sin hallazgos de seguridad aquí,
  igual que en `ambiente.php`. **Bug funcional real, corregido:** los botones de paginación (`.pag-btn`,
  `.pag-btn.active`, `.pag-btn.disabled`) estaban definidos con la directiva `@apply` de Tailwind dentro de un `<style>`
  normal — `@apply` **solo funciona** si Tailwind lo procesa (build-time, o `<style type="text/tailwindcss">` con el
  CDN), y esta página usa un `<style>` plano con el CDN normal, así que esas 3 reglas nunca se aplicaban: los botones
  "anterior/siguiente" y el número de página activo estaban completamente sin estilo. Se expandió el `@apply` a CSS
  real.
  Además: `session_start()` manual duplicado (ya lo hace `basePath.php`), `include`→`require_once` (×3), breadcrumb
  dead-link corregido, ícono de módulo agregado (`fa-user-tag`), duplicado de `.admin-page{padding:32px!important}`
  eliminado, los 5 `style="..."` inline (contador "+N cargos", 4 relacionados al toast de confirmación) convertidos a
  clases reales (`.role-chip-more`, `.confirm-toast-row`, `.toast-icon-wrap`, y una propiedad añadida a `.toast-content`
  ya existente). El `<style>` embebido (~335 líneas) se trasladó a `assets/css/gestion_cargos.css`, registrado en
  `$cssSectionMap`/`$moduleIconMap`.
- [x] `Permisos.php` — el módulo más sensible del sistema (controla qué puede hacer cada cargo). `api/permisos.php` y
  `api/cargos.php` **ya estaban bien protegidos** (auth + permiso por acción). Único hallazgo real: `api/menu.php`
  (devuelve la estructura del menú/acciones disponibles, usada para armar la matriz de permisos) no tenía ninguna
  verificación de sesión — severidad baja (no expone datos de usuarios ni permite modificar nada, solo la "forma" del
  sistema de permisos), pero se corrigió por consistencia con `require_once auth.php` + `isLoggedIn()`.
  Estructura: el `<head>` duplicado de siempre (con `tailwind.config` completamente sin usar — ni el color `primary` ni
  `fontFamily.sans` se referenciaban en ningún lado), `include`→`require_once` (×3), breadcrumb dead-link corregido,
  ícono agregado (`fa-key`). Se encontró y corrigió un **typo real en CSS** (`color: ##6B7280;`, doble `#`) que
  invalidaba la regla completa — el texto de las secciones del sidebar de roles se veía con el color por defecto en vez
  del gris apagado previsto. También un **`id="btnGuardarPermisos"` duplicado** (dos botones "Guardar" con el mismo id,
  uno arriba y otro en el footer del panel — HTML inválido, corregido renombrando el del footer) y **
  `getToastContainer()`/`showCustomToast()` definidos dos veces** en el mismo archivo (copiados literalmente con el
  comentario "copiados de Roles.php" — la segunda definición pisaba a la primera sin ningún efecto, código muerto
  eliminado), más un `console.log` de depuración suelto.
  El `<style>` embebido (~445 líneas, mismas variables `--color-*` genéricas colisionando con `global.css` que en
  `Banners_AccesosRapidos.php` — renombradas a `--permisos-*`) se trasladó a `assets/css/gestion_permisos.css`. Se
  convirtieron los inline styles restantes (tabla de matriz de permisos, anchos de columnas vía `<col>`, altura de fila
  de cabecera, indentación de submódulos, botón "más" deshabilitado, y los 9 colores de fondo de íconos por sección —
  antes `style="background:${m.iconBg}"` generado en JS, ahora una clase `perm-icon-<sección>` por cada una) a clases
  reales.
- [x] `configuracion.php` (URL real: Identidad Visual — el archivo se llama `configuracion.php` pero el módulo/menú es
  `identidad_visual`) — **el hallazgo de seguridad más grave de toda la sesión, corregido:** `api/configuracion.php`
  controla los logos, favicon, colores, contacto y símbolos de **todo el sitio público**, y no solo no tenía
  verificación de sesión ni permiso (igual que `banners_accesos.php` y `guardar_home_config.php`) — **tampoco validaba
  la extensión de ningún archivo subido**, en 3 puntos de subida distintos (logos, íconos de redes sociales, imágenes de
  simbología). Sin extensión permitida ni sesión, cualquiera podía subir un archivo `.php` disfrazado de "logo" al
  servidor — la puerta de entrada clásica a un webshell / ejecución remota de código. Se agregó
  `require_once auth.php` + `hasPermission('identidad_visual', 'view'/'edit')`, y una lista blanca de extensiones
  (`jpg,jpeg,png,webp,svg,gif`) validada en los 3 puntos de subida antes de mover el archivo. Se recomienda avisar al
  docente de este hallazgo en particular por su severidad.
  Además, en la página: el clásico `<head>` duplicado (aquí en su forma más rara: un `<head>` anidado *dentro* de otro),
  `include`→`require_once` (×3), breadcrumb dead-link corregido, ícono de módulo agregado (`fa-palette`, registrado en
  `$moduleIconMap`/`$cssSectionMap`), los 9 `style="..."` inline (4× color de una etiqueta "Subir nueva imagen", 4×
  ancho de inputs de redes sociales, 1× `flex-shrink` de un ícono de toast) convertidos a clases reales. El `<style>`
  embebido (~750 líneas, un mini design-system propio de esta página) se trasladó a `assets/css/identidad_visual.css`, y
  de paso: se eliminó el duplicado de `.admin-breadcrumb`/`.admin-page` (ya centralizados), y se simplificó un bloque
  que envolvía reglas CSS en `<?php if (!$canEditVisual): ?>` — innecesario, porque esas reglas ya estaban scopeadas
  bajo `.no-edit` (una clase que el `<body>` solo lleva cuando `!$canEditVisual`), así que el `if` de PHP no cambiaba
  nada, solo hacía imposible mover el CSS a un archivo externo. También se quitó un `<script src="contenido.js">`
  completo — el JS de la vista de Publicaciones, cargado aquí sin que ninguna de sus funciones se use jamás en esta
  página (confirmado por `grep`); cargar ese script de más es justo el tipo de colisión que causó el bug de
  `_pubModalId` de la sesión pasada, así que quitarlo también reduce ese riesgo a futuro.
- [x] `Banners_AccesosRapidos.php` — **hallazgo de seguridad crítico, corregido:** `api/banners_accesos.php` (el
  endpoint AJAX que crea/edita/elimina banners y accesos rápidos, y sube imágenes al servidor) **no tenía absolutamente
  ninguna verificación de sesión ni de permisos** — ni `require auth.php`, ni `hasPermission()`, nada. Cualquiera que
  conociera la URL (sin sesión siquiera) podía crear, editar o eliminar banners/accesos y subir archivos directamente
  por `fetch()`, sin pasar por la interfaz. Se agregó `require_once auth.php` y una validación de permiso (`view`/
  `create`/`edit`/`delete` de `accesos_rapidos`, los mismos 3 que ya usaba la página) por cada acción, igual al patrón
  que ya usa `api/publicaciones.php`. Además: `Banners_AccesosRapidos.php` tenía el bug del `<head>` duplicado (Tailwind
  CDN y Font Awesome cargados dos veces, `tailwind.config` con un color `primary` sin usar en ningún lado — se conservó
  solo `fontFamily.sans` porque sí se usa vía `font-sans` en el `<body>`), breadcrumb dead-link y duplicado, sin ícono
  de módulo, `include`→`require_once`, un `style="z-index:99999"` inline, y **un bug de consistencia real**: el
  `<style>` embebido redefinía en `:root` las variables `--color-primary`/`--color-black` (genéricas) con un rojo
  distinto (`#C90000`) al que ya usa `global.css` (`#B80201`, cargado en *todas* las páginas admin) — como
  `components.css` sí usa `var(--color-primary)` para botones/enlaces compartidos, esta página pintaba esos componentes
  compartidos de un rojo distinto al del resto del panel. Se renombraron a `--banners-*` y se trasladaron a
  `assets/css/Banners_AccesosRapidos.css` (junto con el resto del `<style>`), registrando la sección en
  `$cssSectionMap`/`$moduleIconMap` de `admin_head.php`.

### Gestión Operativa

- [x] `mesa_partes.php` — **hallazgo de seguridad corregido:** las acciones "Aceptar", "Observar", "Rechazar" y
  "Derivar" no validaban el permiso correspondiente en el servidor (`$canAcceptMesaPartes`, etc. solo ocultaban el botón
  en la interfaz) — cualquier usuario con sesión activa podía ejecutar esas acciones enviando el formulario
  directamente, sin tener el permiso. Solo "Eliminar" sí estaba protegida. Se agregó la validación de permiso que
  faltaba en las 4 acciones. También: registrado en `$cssSectionMap`/`$moduleIconMap`, breadcrumb duplicado eliminado
  (estaba en `mesa_partes.css`, con `font-weight` distinto al estándar), ícono agregado al `<h1>`. Esta página no tenía
  datos de ejemplo — ya usa la BD real correctamente
- [x] `tickets.php` — **mismo hallazgo de seguridad que Mesa de Partes, corregido:** Aceptar/Observar/Rechazar/Derivar
  tampoco validaban el permiso en el servidor. Se agregó la validación en los 4 casos. Registrado en `$cssSectionMap`/
  `$moduleIconMap`, breadcrumb duplicado eliminado, ícono agregado al `<h1>`, caché de JS corregida, y se quitaron 2
  tarjetas de estadística ("Derivados"/"Rechazados") que estaban comentadas y muertas en el HTML. (Las variables
  `$totalDerivados`/`$totalRechazados` se dejaron calculadas por si se reactivan esas tarjetas más adelante — no hacen
  daño) **Superado por la sección T:** esta entrada era sobre fixes puntuales encima de la arquitectura original;
  `tickets.php` ya se convirtió por completo a `maintenance-*` (mismo criterio que Mesa de Partes) — las 2 tarjetas que
  aquí se habían quitado se volvieron a agregar, ahora sí conectadas al filtro real.
- [x] `tipo_tramites.php` (usa `tramites.css` + `tipo_tramites.css`) — **hallazgo de seguridad, corregido:** el
  manejador POST (en el propio archivo, no en una API separada) no validaba **ningún** permiso individual antes de
  crear/actualizar/cambiar_estado/eliminar — solo el permiso de "ver" protegía la carga de la página. Las variables
  `$canCreateTipoTramite`/`$canEditTipoTramite`/`$canDisableTipoTramite`/`$canDeleteTipoTramite` existían y ocultaban
  los botones en la interfaz, pero el backend nunca las revisaba — un usuario con solo permiso de "ver" podía ejecutar
  las 4 acciones enviando el formulario directamente. Se agregó el guard `http_response_code(403); die(...)` en las 4
  (mismo patrón que `mesa_partes.php`/`tickets.php`/`tramites.php`, pero aquí faltaban las 4 en vez de 2).
  Estructural: `include`→`require_once` (×3), un `require_once` de `basePath.php` duplicado que ya estaba comentado
  (código muerto, eliminado), un `<link>` a `tipo_tramites.css` metido a mano y sin cache-busting justo después del
  `<body>` (en vez de registrarse en `$cssSectionMap` como arreglo junto a `tramites.css`, que es de donde salen
  `.tramites-page`/`.tramite-stat-card`/`.modal` etc. que esta página reutiliza) — se registró correctamente y se quitó
  el `<link>` suelto. Ícono de módulo agregado (`fa-list-check`) — como la página ya cargaba `tramites.css` (que ya
  tiene `.page__header h1 i` con el estilo del ícono, de la limpieza de `tramites.php`), alcanzó con agregar el `<i>` en
  el `<h1>`, sin tocar CSS. `tipo_tramites.js` sin cache-busting, corregido con `assetVersion()`. Breadcrumb ya estaba
  bien (usa `<span>`, no link muerto) — no necesitó cambios ahí.

### Gestión de Contenido

- [x] `bolsa_laboral.php` — breadcrumb duplicado, cabecera huérfana, cabecera PHP redundante y 215 líneas de código
  muerto corregidas
- [x] `comisiones.php` — `<head>` duplicado (bug grave), Tailwind cargado 2 veces, rutas relativas, breadcrumb
  duplicado. **Pendiente aparte:** reemplazar estilos inline (`style="..."`, `onmouseover`/`onmouseout`) por clases CSS
  reales
- [x] `documentos.php` — mismo `<head>` duplicado que Comisiones, `body` con `font-family` inline, Tailwind config
  muerto, breadcrumb duplicado, script comentado roto. **Pendiente aparte:** estilos inline puntuales
  (`style="width:220px"`, etc.) y el hack de `!important` vía JS para el botón
- [x] `publicaciones.php` — mismo `<head>` duplicado (conservando el `tailwind.config` que sí estaba en uso, solo
  reubicado). **Corrección funcional (autorizada por el usuario):** el listado de publicaciones usaba datos de ejemplo
  hardcodeados; se reemplazó por una consulta real a la BD. De paso se descubrió y corrigió que
  `api/publicaciones.php?action=listar` nunca traía el nombre del autor (el JS ya esperaba el campo `autor_nombre` pero
  la API no lo enviaba) — se agregó el JOIN faltante con `usuario`. También se corrigió el mapeo tipo→ícono/clase CSS,
  que estaba escrito para nombres en singular (`Noticia`) cuando la BD real usa plural (`Noticias`). Se renombró
  `publicacione_fixes.js` → `publicaciones_fixes.js` (typo en el nombre del archivo). **Bug crítico encontrado y
  corregido:** `contenido.js` y `publicaciones_fixes.js` declaraban ambos `let _pubModalId`, un choque de nombres que
  producía un `SyntaxError` fatal y dejaba TODAS las funciones de `publicaciones_fixes.js` sin definir (así se descubrió
  el problema de los filtros "Todos los tipos/estados/Más recientes" que reportó el usuario). Se renombró la variable en
  `publicaciones_fixes.js` a `_pubModalEstadoFixId`. **Pendiente aparte, no resuelto:** existen 3 implementaciones
  distintas y a medio terminar del modal "Cambiar estado" (`contenido.js` usa `#pub-modal`, `publicaciones_fixes.js` usa
  `#pub-modal-estado`, y el HTML real generado usa `#modal-estado-pub`) — ninguna coincide entre sí. Requiere decidir
  cuál es la versión "buena" y eliminar las otras dos, no es un fix de una línea. **Bug de posicionamiento CSS
  corregido:** los desplegables de filtro (`.cselect`) aparecían pegados al fondo de la pantalla en vez de debajo de su
  botón — la clase `.cselect` nunca tenía `position: relative`, así que el `position: absolute` de `.cselect-dropdown`
  se anclaba al ancestro posicionado más cercano en vez de al propio filtro. Se agregó `position: relative` a `.cselect`
  en `public.css`
- [x] `multimedia.php` — mismo `<head>` duplicado; el `tailwind.config` (color `primary`) sí está en uso, se conservó
  reubicado. A diferencia de las páginas anteriores, esta **no tiene un CSS externo propio** (todo su estilo vive en un
  `<style>` de ~380 líneas dentro del archivo) — no hacía falta registrar nada en `$cssSectionMap`, solo se movió el
  bloque `<style>` a su nueva posición sin tocar su contenido. El breadcrumb aquí **no estaba duplicado** (a diferencia
  de las demás páginas de Gestión de Contenido) — ya heredaba bien de `admin.css`. Esta página ya carga sus datos reales
  vía AJAX (`api/multimedia.php`), no tenía data de ejemplo
- [x] `etiquetas.php` — **hallazgo de seguridad crítico, corregido (van 4 esta sesión con el mismo patrón):**
  `api/etiquetas.php` no tenía absolutamente ninguna verificación de sesión ni permiso — cualquiera podía crear, editar,
  cambiar estado o eliminar etiquetas sin sesión. Se agregó `require_once auth.php` +
  `hasPermission('etiquetas', 'view'/'create'/'edit'/'delete')` por acción. **Bug real encontrado (causa raíz de casi
  todo el desorden de estilos inline de esta página):** `etiquetas.php` carga `contenido.js` (correctamente — de ahí
  salen `etiCargarTabla()`, `initToggles()`, etc.) pero **nunca cargó `contenido.css`**, el archivo que define
  `.modal-overlay` (con `display:none` por defecto — sin él, los 2 modales de esta página se muestran siempre visibles
  en vez de ocultos), `.toggle-label`/`.toggle-dot` (el interruptor "Estado activo") y `.eti-dropdown`/`.eti-dd-item`
  (el menú de tres puntos). Alguien fue parchando esta falta con `style="..."` sueltos por todo el archivo en vez de
  notar que faltaba el `<link>`. Se registró `'etiquetas' => ['contenido.css', 'etiquetas.css']` en `$cssSectionMap` —
  la falta de `contenido.css` es la explicación real de por qué esta página estaba tan llena de estilos inline comparada
  con las demás.
  Además: `<head>` duplicado (Tailwind cargado dos veces, `tailwind.config` con un color `primary` sin usar en ningún
  lado), `include`→`require_once` (×3), `style="font-family:'Inter',sans-serif"` en el `<body>` (redundante, ya lo da
  `global.css`), `<main class="flex-1 p-8">` unificado a `.admin-page`, breadcrumb dead-link corregido, ícono de módulo
  agregado (`fa-tags`). Se convirtieron **~38 `style="..."` estáticos + 6 `onmouseover`/`onmouseout`** (buscador con
  hack de `:focus` simulado por JS, modal de crear/editar completo, modal de eliminar, y toda la fila/chips/dropdown que
  genera `_renderEtiqueta()` en JavaScript) a clases reales en el nuevo `assets/css/etiquetas.css`. También se reemplazó
  el ya conocido hack de JS con `!important` (botón "Nueva etiqueta" a 44px, el mismo problema de `boton-principal.php`
  encontrado 3 veces antes esta sesión) por una clase `.etq-btn-nueva-44`.
- [ ] `tipo.php`
- [ ] `convenios.php`
- [ ] `nueva_publicacion.php`

### Estructura

- [ ] `menu_portal.php`
- [x] `pagina_inicio.php` — **hallazgo de seguridad crítico, corregido:** `guardar_home_config.php` (el endpoint que
  guarda qué banners/popups/accesos rápidos/reconocimientos/convenios se muestran en la página de inicio **pública** del
  portal) no tenía **ninguna verificación de sesión ni de permiso** — igual que `api/banners_accesos.php`, cualquiera
  sin sesión podía reescribir el contenido de la home pública. Se agregó `require_once auth.php` +
  `hasPermission('pagina_inicio', 'edit')`. Además: `include`→`require_once` (×3), breadcrumb dead-link corregido, ícono
  de módulo agregado (`fa-house`, ya existía en el menú pero no en `$moduleIconMap`), registrado en `$cssSectionMap`. El
  `<style>` embebido (~680 líneas) se trasladó a `assets/css/pagina_inicio.css`, eliminando ~15 reglas confirmadas
  muertas por `grep` contra el HTML real (un diseño de breadcrumb viejo `.pi-breadcrumb*`, botones viejos
  `.pi-btn-primary/secondary*` ya reemplazados por los componentes compartidos, un panel de "vista previa" completo
  `.pi-preview-*` y una caja de info `.pi-info-*` que nunca se conectaron al HTML, y el duplicado de
  `.admin-breadcrumb`/`.admin-page` ya centralizado en `admin.css`). También se eliminó `removeSection()`, una función
  JS completa sin ningún botón que la invoque (pareja del CSS muerto `.pi-icon-btn--danger`). Los 10
  `style="display:none"`/`style="display:<?= ... ?>"` restantes (6 estáticos + 4 calculados en PHP según el modo
  automático/manual) se reemplazaron por una clase `.pi-hidden`, actualizando también los ~8 lugares del JS que hacían
  `.style.display = ...` para usar `classList.toggle('pi-hidden', ...)`.
- [ ] `pagina_portal.php`
  (Los demás `.php` de esta carpeta son endpoints de acción AJAX, no páginas — no les aplica la guía)

### Colegiatura / Eventos / Pagos (los del Word que ya tienen archivo)

Aún no revisados a detalle línea por línea — pendiente de una pasada como la de arriba:

- [ ] `colegiatura/ubigeo.php`, `colegiatura/aseguradora.php`
- [ ] `eventos/tipo_evento.php`, `eventos/regiones.php`
- [ ] `pagos/personas.php`, `pagos/clientes.php`, `pagos/colegiados.php`, `pagos/conceptos_cobro.php`,
  `pagos/formas_pago.php`, `pagos/tipos_comprobante.php`, `pagos/tipos_documento_identidad.php`

### Otras

- [ ] `dashboard.php`
- [ ] `agenda.php`
- [x] `ambiente/ambiente.php` — a diferencia de las últimas páginas, **el backend ya estaba bien protegido** (los 4
  endpoints en `portal-admin/actions/ambiente/*.php` sí validan sesión y permiso correctamente) — nada de seguridad que
  corregir aquí. Lo que sí tenía: `<head>` duplicado (con una variante nueva: un `if (file_exists($adminHead))/else` con
  un `<head>` de repuesto que nunca se ejecuta, y un `<script src="usuarios.css">` con `tailwind.config` con un color
  `primary` azul (`#1d60d4`) que resultó estar **dentro de un bloque HTML comentado**, o sea doblemente muerto),
  `session_start()` manual duplicado (ya lo hace `basePath.php`), el mismo `include`/`require_once` × una
  `render-components.php` requerida dos veces con rutas distintas, breadcrumb reinventado con Tailwind puro
  (`<nav class="text-sm text-gray-400...">`) en vez de `.admin-breadcrumb`/`.admin-page` — se unificó al estándar del
  resto del panel, ícono de módulo agregado (`fa-building`), `?v=<?php echo time(); ?>` en 3 scripts corregido a
  `assetVersion()` (o quitado del todo en `admin-menu.js`, igual que en el resto de páginas). Se eliminaron ~85 líneas
  de HTML comentado (una barra de búsqueda duplicada completa + un botón "Exportar") — al borrar ese bloque casi se
  rompe el balance de `<div>` porque un `</div>` **real** (no comentado) estaba pegado justo entre los dos bloques
  muertos; se detectó comparando el conteo de `<div>` contra `</div>` antes/después del borrado y se corrigió antes de
  dar por terminado. El `<style>` embebido (~320 líneas) se trasladó a `assets/css/ambiente.css`, registrado en
  `$cssSectionMap` **junto con `usuarios.css`** (como arreglo de 2 archivos, igual que `comisiones.css`+
  `comisiones_admin.css`) porque esta página reutiliza de ahí `.chip-estado`/`.opcion-menu`/`.menu-opciones` — pendiente
  de discutir con el equipo si esas 3 clases deberían vivir en `components.css` en vez de estar "prestadas" de la página
  de Usuarios. **Nota:** también se cambió `<main class="flex-1 p-8">` por `<main class="admin-page">` (mismo padding de
  32px, confirmado en `admin.css`) para que coincida con el patrón usado en las otras ~10 páginas ya corregidas esta
  sesión — es el cambio con más riesgo visual de esta página porque afecta el ancho/layout general, así que si al
  probarla el contenido se ve distinto de ancho, avisar para revisar.
- [x] `tramites.php`

---

## C. Archivos huérfanos encontrados (NO gastar tiempo unificándolos — confirmar con el equipo si se borran)

Verifiqué con `grep` en **todo** el proyecto — cero referencias a estos dos archivos desde el menú ni desde ningún otro
lugar:

- `portal-admin/bolsa_laboral/bolsa_laboral.php` — el menú en realidad usa
  `portal-admin/src/Controllers/PortalWeb/Contenido/bolsa_laboral.php`. Además, este archivo huérfano tiene
  `$basePath = '/portal_cpl_1';`
  **hardcodeado**, sin pasar por el sistema centralizado de rutas — señal de que es una versión vieja abandonada.
- `portal-admin/gestion_contenido/eventos.php` — el menú de "Eventos" apunta a
  `portal-admin/views/eventos/administrar` y
  `portal-admin/eventos/regiones.php`, nunca a este archivo.

---

## D-bis. Limpieza grande de estilos inline (completada)

Se reemplazaron todos los `style="..."` estáticos y los `onmouseover`/`onmouseout` (que simulaban `:hover` desde JS) por
clases CSS reales, en las 5 páginas que los tenían pendientes:

- **`comisiones.php`** — 7 elementos convertidos (botón "Agregar función", 3 botones tipo píldora con hover real, 2
  resets de botón, ancho del `cselect`). Se creó `.com-link-btn`, `.com-btn-pill`/`--gray`/`--danger`,
  `.com-icon-btn-reset` en `comisiones_admin.css`.
- **`documentos.php`** — 4 elementos (buscador, fila de "Cargando...", modal, botón cerrar). Se creó
  `.doc-table-loading`, `.doc-modal-box`, `.doc-icon-btn-reset` en `documentos.css`.
- **`publicaciones.php`** — 13 elementos (3 anchos de `cselect` con un typo `"width: 200px;px"` incluido, 7 anchos de
  columnas de tabla, el contenedor de acciones, el estado vacío, el chip de la vista tarjetas). Se dejó **una sola**
  excepción intencional: el color del avatar (`style="background:<?= $p['color'] ?>"`) porque es un valor calculado por
  fila desde la BD, no un valor de diseño fijo — convertirlo a clase no tendría sentido.
- **`mesa_partes.php` y `tickets.php`** — mismo patrón en ambas (botón eliminar en rojo, campo "Área destino" oculto, y
  toda la caja de alerta del modal de eliminar). Se creó `.text-danger-mp`/`.text-danger-tk`, `.field-hidden`,
  `.alert-box-danger` (+ `__icon`, `__text`, `__emphasis`), `.btn-danger-solid` en cada CSS respectivo.

**Bonus — causa raíz resuelta:** las 3 páginas (Comisiones, Documentos, Publicaciones) tenían el **mismo hack de
JavaScript** (`btn.style.setProperty('height', '44px', 'important')` × 9 propiedades) porque el componente compartido
`boton-principal.php` genera botones de 48px por defecto y nadie confiaba en que una clase Tailwind pudiera ganarle de
forma confiable. Se reemplazaron los 3 bloques de JS por una clase CSS con `!important` (`.com-btn-nuevo-44`,
`.doc-btn-nuevo-44`, `.btn-nueva-pub-44`) — mismo resultado visual, sin JavaScript, sin parpadeo del botón al tamaño
incorrecto antes de que cargue el script.

**Hallazgo sin corregir (anotado, no es de estilos):** en `mesa_partes.php`, el campo "Área destino" del modal de
derivar nunca se muestra — a diferencia de `tickets.js`, que sí lo hace
(`campoArea.style.display = accion === 'derivar' ? 'block' : 'none'`), la función `abrirModalAccion()` de
`mesa_partes.php` no tiene esa línea. Es una funcionalidad incompleta preexistente, no algo que se rompió con esta
limpieza.

## D-ter. `tramites.php` (completado)

- **Seguridad (vulnerabilidad real, corregida):** el `POST` que gestiona las acciones del trámite verificaba el permiso
  en `'eliminar'`, `'en_revision'` y `'rechazar'`, pero **no** en `'aceptar'` ni `'observar'` — un usuario sin el
  permiso `tramites.approve`/`tramites.observe` podía aprobar u observar cualquier trámite enviando el `POST`
  directamente (el botón estaba oculto en la UI, pero el backend no lo bloqueaba). Se añadió el mismo guard
  `http_response_code(403); die(...)` que ya tenían las otras 3 acciones. Mismo patrón exacto que se corrigió antes en
  `mesa_partes.php` y `tickets.php`.
- **Estructura:** `include` → `require_once` (×3: `admin_head`, `admin_topbar`, `admin_sidebar`). No tenía el bug del
  `<head>` duplicado (ya usaba un solo `include`). El breadcrumb ya usaba `<span>` (no era un link muerto). Se registró
  `'tramites' => 'fa-file-signature'` en `$moduleIconMap` (no existía) y se agregó el ícono al `<h1>`.
- **CSS duplicado:** se quitó el bloque `.admin-breadcrumb` completo de `tramites.css` (duplicaba el ya centralizado en
  `admin.css`).
- **Bug real encontrado:** el botón "Sí, eliminar" del modal de borrado usaba la clase `btn-danger`, que **no existe**
  en ningún CSS del proyecto — el botón se veía sin ningún estilo de peligro (gris genérico). Se corrigió a
  `.btn-danger-solid` (la clase real, ya usada en mesa_partes/tickets).
- **Bug real encontrado:** el contenedor de los botones del footer del modal de detalle usaba las clases
  `detalle-actions` y `modal__footer--space-between`, ninguna de las dos definida en el CSS (existían, sin usarse,
  `.modal__footer-actions` y el layout `flex-end` del `.modal__footer` base) — los botones quedaban sin `display:flex`/
  `gap` reales. Se corrigieron los nombres de clase en el HTML para que apunten a las reglas que sí existen.
- **Limpieza de inline styles (la más extensa de todas hasta ahora, ~25 elementos):** tabla (2 `<span>` redundantes que
  ya heredaban el estilo correcto, celda de estado con `text-align` ya cubierto por CSS `nth-child`), menú de acciones
  (ícono/botón de eliminar en rojo), todo el modal de detalle (spinner/loader, 2 tarjetas con `border-left` de color
  según tipo de solicitante, cabeceras de comentarios/documentos, párrafo de comentarios, 2 botones de acción sin clase
  modificadora `--revision`/`--eliminar`), el modal de acción (label + textarea reemplazados por la clase `.form-field`
  ya existente) y el modal de eliminar (título, caja de alerta). Se crearon `.text-danger-tra`, `.field-hidden`,
  `.icon-muted`, `.alert-box-danger` (+ `__icon`/`__text`/`__emphasis`), `.btn-danger-solid`, `.tramite-detalle-loader`
  (`__text`), `.tramite-resumen-card--colegiatura`/`--colegiado`, `.tramite-resumen-card__content`,
  `.tramite-comentario-text`, `.tramite-document-link__icon`, `.detalle-action-btn--revision`/`--eliminar` en
  `tramites.css`.
- **Bonus — mismo hack de JS eliminado:** `abrirModalDetalle()` usaba
  `elemento.style.setProperty('display', x, 'important')` en 11 lugares para mostrar/ocultar el spinner, el contenido y
  las 2 tarjetas condicionales. Se reemplazó todo por `classList.add/remove('field-hidden')`, sin `!important` en JS y
  sin parpadeos.
- **Nota (ya resuelta, ver D-quater más abajo):** ~~`assets/css/tramites.css` tiene ~2950 líneas con muchísimas
  secciones "AJUSTE FINAL"~~ → deduplicado.
- **Superado por la sección U:** esta entrada era sobre fixes puntuales encima de la arquitectura original
  (server-render clásico); `tramites.php` ya se convirtió por completo a `maintenance-*` (mismo criterio que Mesa de
  Partes y Tickets). `assets/css/tramites.css` sigue existiendo tal cual quedó acá (deduplicado en D-quater) porque
  `tipo_tramites.php` lo sigue necesitando — la página `tramites.php` en sí ya no lo carga.

## D-quater. Deduplicación de `tramites.css` (completada)

El archivo tenía **~20 secciones "AJUSTE FINAL"** apiladas históricamente (cada una redefiniendo con `!important` las
mismas reglas — tarjetas de estado, chips, modal de detalle — encima de la anterior), producto de ir "parchando" el
diseño en vez de editar la regla existente. Resultado: **3083 líneas**, la mayoría muertas o redundantes.

**Método usado (para garantizar cero regresiones visuales):** en lugar de reescribir "a ojo", se montó un servidor PHP
local temporal con una página de prueba que reproduce cada elemento (tarjetas, chips, botones, modal), se leyó el
**estilo computado real** (`getComputedStyle`) de cada uno con el CSS original, se escribió la versión consolidada, y se
volvió a medir el mismo conjunto de +130 propiedades con el CSS nuevo — comparando ambas mediciones 1 a 1 antes de tocar
el archivo real. Este proceso encontró y corrigió un descuido propio: el botón "Cancelar" del modal de detalle había
quedado con `min-width: 112px` en el primer borrador (nunca lo tuvo) — se corrigió antes de aplicar.

**Resultado:** `tramites.css` pasó de **3083 a 1385 líneas (-55%)**, con el mismo resultado visual exacto verificado por
medición, no por inspección visual.

**Código muerto eliminado** (nunca se ejecutaba, confirmado por `grep` contra el HTML real):

- Dos generaciones completas de colores por estado con valores de `data-estado` que no existen en la BD (`"En trámite"`,
  `"Aceptado"`, `"Activa"`, `"Inactivo"`, `"Cerrada"`, etc. — el enum real es
  `Pendiente/En revisión/Observados/Rechazados/Aprobados`).
- Clases `.tramite-detail-grid--secundario`/`--estado`, `.tramite-detail-section`, `.tramite-document-empty`,
  `.tramite-document-preview*`, `.tramite-document-action*` — un rediseño de la vista previa de documentos que nunca se
  conectó al HTML real.
- `.icon-btn`/`.icon-btn--danger`/`.table-action--danger`, `.toast`/`.agenda-toast`, `.modal-backdrop.is-open` — clases
  de la plantilla de referencia (Agenda) copiadas pero jamás usadas aquí (esta página cierra modales con el atributo
  `hidden`, no con `.is-open`).
- `#detalleTramiteModal .modal__footer .btn-secondary-outline`/`.btn-secondary` (×3 bloques) — el modal de detalle nunca
  usa esas clases, usa `.detalle-cancel-btn`.

**Bugs visuales preexistentes que salieron a la luz durante la medición (no los introdujo esta limpieza) — corregidos a
pedido del usuario:**

1. ~~La tarjeta de estadística resaltada (`.is-active`) no mostraba ningún resaltado~~ → **corregido**: se restauró
   `box-shadow: inset 0 0 0 2px #0088FF`.
2. ~~Los 5 botones de acción del modal de detalle se veían todos idénticos en rojo sólido~~ → **corregido**: se
   re-escoparon las clases `--revision`/`--aprobar`/`--observar`/`--rechazar`/`--eliminar` con el prefijo
   `#detalleTramiteModal` para igualar la especificidad de la regla base (y quedar después en el archivo), sin usar
   `!important`. Ahora cada botón muestra su propio color (ámbar / rojo sólido / outline rojo / rosa).
3. ~~El acento de color por tipo de solicitante no se veía~~ → **corregido**: mismo tratamiento
   (`#detalleTramiteModal .tramite-resumen-card--colegiatura`/`--colegiado`, + regla explícita para el color del `h3`).

Los tres se verificaron con el mismo método de medición de estilos computados (antes/después) usado en la deduplicación,
para confirmar que ahora sí se ven y que nada más se rompió.

## D. Sugerencia de reparto

Como son ~40 páginas reales, tiene más sentido repartir **por sección completa** (no por página suelta) — así quien
tome, por ejemplo, Sistema de Seguridad, corrige el breadcrumb duplicado **una sola vez** y de paso arregla sus 5
páginas, en vez de que 5 personas distintas toquen el mismo tipo de problema por separado.

Cuando cada compañero termine su sección, que actualice las casillas `[ ]` → `[x]` de este archivo — así queda como el
registro de avance real para mostrarle al docente el lunes.
