# Dónde nos quedamos — 2026-10-10 (memoria para la laptop 2)

La laptop 1 va a reparación (falla la fuente eléctrica). Junior sigue trabajando en la **laptop 2**. Este documento continúa a `MEMORIA_LAPTOP_2_2026-10-04.md` (con su actualización del 2026-10-07): **allí están las reglas confirmadas, la técnica de simulación del servidor y las trampas de las herramientas, que siguen vigentes**. Aquí solo va lo ocurrido después. Escrito por Claude en la laptop 1.

## TAREA INICIAL (antes de tocar nada): bajar los cambios de GitHub

La laptop 2 **no tiene** los cambios del 07 al 09 de octubre. Hacer primero:

1. En el repo de la laptop 2 (`D:\CPL_PRUEBA`, rama `main`): `git pull origin main`. Si `git` falla con «Unsupported SSL backend 'openssl'», usar `git -c http.sslBackend=schannel pull origin main` (en la laptop 1 la configuración global pedía openssl y solo había schannel; no se cambió la configuración).
2. Comprobar con `git log --oneline -6`: deben verse, de arriba abajo, el commit de esta memoria, `466f4a1`, `8eea85f`, `d178445`, `478ca44`, `2d45ce3`.
3. Actualizar también el clon que sirve Apache en `D:\xampp\htdocs\CPL_PRUEBA` (hacer `git pull` allí, o copiar desde el repo). Archivos **nuevos** que deben existir ahí: `assets/js/home-paginacion.js` y `portal-intranet/public/assets/js/portalWeb/configuracion/pagina_inicio_secciones.js`. Archivos **eliminados** (pueden quedar de más sin dañar nada): `portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php` y `portal-intranet/public/assets/css/administracion/estructura/pagina_inicio.css`.
4. Decirle a Claude: «Lee `MEMORIA_LAPTOP_2_2026-10-10.md` y `archivos_pendientes_servidor_3.md` y retoma desde ahí».

La carpeta `uploads/` sin rastrear es de pruebas de Junior: **nunca commitear**. La BD local de la laptop 2 **no** tiene los datos de ejemplo del inicio (ver más abajo).

## Lo hecho desde la última memoria (todo subido a GitHub)

| Commit | Fecha | Qué |
|---|---|---|
| `478ca44` | 07-oct | Publicaciones: un enlace largo sin espacios ya no ensancha el editor ni empuja el formulario (bloque nuevo al final de `public.css`) |
| `d178445` | 07-oct | Cuadros del sistema `cplConfirmar` / `cplAvisar` / `cplPedirTexto` (en `shared/utils.js`, funciones `async`) reemplazan a `confirm()`/`alert()`/`prompt()` del navegador. Regla: **nunca** usar los nativos |
| `8eea85f` | 08-oct | **Página de inicio unificada** (ver abajo) |
| `466f4a1` | 09-oct | **Inicio del portal público: Convenios y Reconocimientos centrados y paginados** (ver abajo) |

### 1. Página de inicio unificada (`8eea85f`)

Pedido del profe: «Banners y accesos rápidos» y la antigua «Página de Inicio» pasan a **una sola pantalla `/pagina_inicio`** con 4 pestañas: Banners principales, Accesos rápidos, Reconocimientos y Convenios.

- **Accesos rápidos ya no tiene tope de 4** (se quitó `MAX_LUGARES` en `AccesoRapidoRepository`). Aviso suave desde 7 accesos activos, porque la cuadrícula pública (4 columnas) baja a otra fila. `guardarLugares` deja `hc_modo='manual'` y `hc_cantidad` al día.
- **Reconocimientos y Convenios**: interruptor «Visible en el portal», modo Automático (los N más recientes, 1 a 10) o Selección manual (hasta 50, dos columnas, combo de orden: el número más alto sale primero), **vista previa en vivo** y guardado al instante (sin botón Guardar).
- **Tipos de contenido**: Reconocimiento = `pub_tc_id` **7** (campos «Nombre completo», «Tipo de distincion», «Descripcion / Resena», «Foto del colegiado»); Convenio = `pub_tc_id` **5** (imagen y PDF de la tabla `multimedia`, campo «Institucion»). La pantalla vieja buscaba el tipo 6 (no existe) y por eso su lista manual salía vacía.
- **Tablas**: `portal_home_config` (`hc_seccion`: banner, accesos_rapidos, reconocimientos, convenios, popup; `hc_activo`, `hc_modo`, `hc_cantidad`) y `portal_home_seleccion` (`hs_hc_id`, `hs_entidad`, `hs_entidad_id`, `hs_orden`). Sin cambios de BD. El portal público lee Reconocimientos/Convenios manuales con `ORDER BY hs_orden ASC` y los accesos con `hs_orden DESC`.
- **Permisos**: se mantienen dos módulos en «Asignar permisos» para que nadie pierda ni gane acceso: `accesos_rapidos` (pestañas Banners y Accesos) y `pagina_inicio` (Reconocimientos y Convenios). El menú lateral muestra una sola entrada «Página de inicio»: la entrada `accesos_rapidos` de `admin_menu.php` lleva `'sidebar' => false` y la visible usa `'permission_any'`; `label_permisos` da el nombre en Asignar permisos. Sin «editar» queda en solo lectura.
- **Rutas**: `/Sistema_Seguridad/Banners_AccesosRapidos.php` y `/accesos_rapidos` redirigen (301) a `/pagina_inicio`. API nueva: GET/POST `/api/portalweb/configuracion/pagina_inicio` (`obtener_seccion`, `guardar_seccion`, `cambiar_visibilidad`; las escrituras solo por POST).
- Archivos: `PaginaInicioController/Service/Repository`, `BannerAccesoRapidoController` (queda solo su API), vista `pagina_inicio.php`, `pagina_inicio_secciones.js` (nuevo), `Banners_AccesosRapidos.js`, `banners_accesos_rapidos.css` (estilos `pi-*` al final), `admin_menu.php`, `admin_sidebar.php`, `admin_head.php`, `auth.php`, `PermisoCatalogoService.php`, `routes/web.php`, `routes/api.php`.
- Verificado: barrido de 73 páginas del intranet con 0 errores de JavaScript, permisos probados en 5 escenarios con el usuario de prueba solo-ver, y el portal público muestra lo mismo que la vista previa.

### 2. Inicio público: centrado + paginación (`466f4a1`)

Pedido del profe: que 1, 2 o 3 elementos queden centrados y que, al pasar de 2 filas, cada sección se pagine. **Accesos rápidos queda fuera.**

- `assets/css/home.css`: `.convenios-grid` y `.reconocimientos-grid` pasaron de `display:grid` a flex centrado. Columnas por la variable `--home-cols` (4 escritorio, 2 hasta 1180 px con tarjetas de máx. 320 px, 1 hasta 700 px). La última fila incompleta también queda centrada.
- `assets/js/home-paginacion.js` (nuevo, cargado al final de `portal-public/home/index.php`): las cuadrículas llevan `data-home-paginado="convenios|reconocimientos"`. **2 filas por página, fijas en el código** (`FILAS_POR_PAGINA`; decisión de Junior «por ahora»). Si caben en 2 filas no aparece nada. Flechas y puntos (7 en escritorio, 5 en móvil con contador «3 de 12» cuando hay más páginas que puntos) y debajo «Mostrando 1–8 de 11». Al redimensionar recalcula conservando el primer elemento visible. Sin JavaScript se ven todas las tarjetas.
- Trampa: cada tarjeta emite su propio `<style>` junto al `<article>`; el script cuenta solo los `article`.
- Cambios solo en el portal público (raíz). **No toca el intranet ni la BD.**

### 3. Datos de ejemplo (solo en la BD local de la laptop 1)

Para que Junior pudiera enseñar la paginación se sembraron en la BD local de la laptop 1: 9 convenios (ids 383–391, `pub_tc_id` 5, campos 8 y 9, PDF 701 e imágenes 702/703/365 ya existentes) y 9 reconocimientos (ids 392–400, `pub_tc_id` 7, campos 17–20), todos seleccionados en modo manual (`hc_id` 4 y 3). Títulos «Convenio de ejemplo N con …» y «Reconocimiento de ejemplo N». **No están en el repo ni en la laptop 2.** Si hacen falta allí, crearlos desde Publicaciones o pedirle a Claude que los siembre de nuevo con esa receta. Para quitarlos de la laptop 1 existe `extra_sql/quitar_ejemplos_home_2026-10-09.sql` (no está en git).

## Estado de la libreta 3 (`archivos_pendientes_servidor_3.md`) — qué falta que suba el profe

- `core/db.php`: **ya subido y funcionando** en el servidor (Junior lo confirmó el 07-oct). La migración `migracion_rutas_subidas_intranet.sql` no hizo falta: el profe prefiere borrar el registro roto y volver a subirlo.
- Sin marcar en la libreta (Junior debe confirmar cuáles ya subieron): `public.css` (enlace largo); los 5 archivos de los cuadros del sistema (`utils.js`, `contenido.js`, `nueva_publicacion_api.js`, `pagina_inicio.php`, `gestionar_pagos_eventos.js`); los **16 archivos de Página de inicio**; los **3 archivos del inicio público** (`home.css`, `home-paginacion.js`, `index.php`).
- Junior comentó el 09-oct que **aún no había pasado** lo de Página de inicio al servidor del profe, aunque el profe vio capturas y dijo que estaba bien.
- **Cuidado**: `pagina_inicio.php` aparece en la lista de cuadros del sistema Y en la de Página de inicio. Vale la versión de Página de inicio (la más nueva); subirla al final.
- Zips ya armados (en la **laptop 1**, `E:\Descargas\`): `cpl_libreta3_dialogos_2026-10-07.zip`, `cpl_libreta3_pagina_inicio_2026-10-08.zip` (16 archivos + `LEEME.txt`), `cpl_libreta3_home_paginacion_2026-10-09.zip` (3 archivos + `LEEME.txt`). Si hay que rehacerlos desde la laptop 2: tomar la lista de archivos de la libreta 3, copiarlos a una carpeta con sus rutas y empaquetar con .NET `ZipFile.CreateFromDirectory` (**no `tar`**); verificar extrayendo y comparando hashes. Los archivos de `portal-public` van a la **raíz** del servidor, los de `portal-intranet` dentro de `portal-intranet/`.
- No hay cambios de base de datos pendientes en esta tanda. Después de subir: Ctrl+F5.

## Pendiente / decisiones abiertas

- **Ordenar las secciones del inicio** (que el admin arrastre para decidir si Convenios sale antes que Reconocimientos): **diferido a propósito**; Junior lo consultará con el inge. Hoy el orden es fijo en `portal-public/home/index.php` y no existe columna para guardarlo. Idea acordada: botón «Ordenar secciones» en la cabecera + una columna de orden que el home público respete. No implementar hasta que Junior lo pida.
- Las filas por página fijas en 2: si algún día el admin debe elegirlas, añadir una columna (p. ej. `hc_filas` en `portal_home_config`) y leerla desde el home.
- La vista previa de Reconocimientos/Convenios en el intranet no simula la paginación (solo muestra la selección).
- Hallazgo sin corregir (es del portal público): en `portal-public/home/index.php` (~línea 414) `$labels[$tipoReconocimiento]` genera un aviso de «Undefined array key» si «Tipo de distincion» llega vacío o con un valor que no es merito/trayectoria/honorifica/huesped ilustre.
- Siguen abiertas las de la memoria del 04-oct: botones de página completa a «Aceptar», subidas inmediatas sin confirmar (fotos de Junta/decanos, documento de vitalicios) y la lista de seguridad (servicios de subida, XSS candidatos, cabeceras, almacenamiento privado para tickets/trámites).

## Reglas y convenciones que la laptop 2 no tiene en su memoria local

La memoria local de Claude es **por equipo**: lo siguiente solo estaba en la laptop 1. Respetarlo al trabajar.

**Forma de trabajo**
- Hablar y narrar en español mientras se trabaja (Junior quiere ver el proceso, no solo el resumen final); comentar el código con moderación. Junior trata de «doctor» a Claude.
- Commit + push continuo está autorizado. **Antes de comitear, revisar TODO lo pendiente** (también lo que venga de VS Code o de ediciones manuales de Junior); arreglar antes de comitear, no comitear a ciegas. Mensajes con `git commit -F archivo.txt` y la línea `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- **Cada archivo tocado va a la libreta vigente** (`archivos_pendientes_servidor_3.md`), sin duplicar. Cuando Junior confirme que el profe subió la 3, abrir la libreta 4. El profe es quien sube al servidor real; Junior le pasa zips.
- Zips siempre con .NET (`ZipFile.CreateFromDirectory`) y verificados extrayendo y comparando hashes; nunca `tar`.
- Se puede elegir libremente qué agente o subagente usar según la dificultad, priorizando no gastar tokens de más.
- No tocar `portal-admin/` (se borrará); no tocar `.env` ni rutas sin necesidad. La seguridad solo en `portal-intranet/`; la funcionalidad puede tocar otras carpetas con cuidado.

**Interfaz (intranet)**
- Nada de `confirm()`, `alert()` ni `prompt()`: usar `cplConfirmar`, `cplAvisar`, `cplPedirTexto` de `shared/utils.js` (son `async`; su aspecto es el de los modales de mantenimiento).
- Footer de todo alta/edición: «✕ Cancelar» + «✓ Aceptar» (texto fijo, ya no «Guardar X»).
- Ningún modal debe hacer scroll (ni «solo el cuerpo»): primero compactar, pantalla completa como último recurso; esas pantallas nunca llevan botón «X», solo «Volver a…».
- Tablas: texto libre a la izquierda, valores cortos centrados, dinero (S/) a la derecha con `column-money`; orden ID / Nombre (única negrita) / … / Acciones, con la casilla de selección dentro de la celda ID (`id-select`).
- Combos con el estándar `cs-select` / `data-cs-select` (el `CustomSelect` emite un `change` que sube por el DOM; `window.CustomSelect.refrescar()` para repintar). Interruptores con `.toggle-switch[data-active]`. Orden descendente: el número más alto sale primero (banners, popups, accesos).
- Para pantallas nuevas del intranet reconstruir con los estilos `maintenance-*` (esto aplica solo al intranet; en `portal-colegiado` se conservan los estilos del compañero).
- Tablas con nombres en MAYÚSCULAS (PERSONA, COLEGIADO, DEUDA…) y otras en minúscula: el servidor real es Linux y distingue mayúsculas; escribir cada nombre exactamente como existe. Las migraciones SQL para el MariaDB del hosting deben envolver cada condición de un `CHECK` entre paréntesis.

## Cómo se probó (por si hay que repetirlo)

- Páginas del intranet: cargarlas en `iframe`s ocultos desde el navegador del panel y contar errores de JavaScript y títulos.
- Paginación del inicio sin tener muchos datos: con `fetch` traer el HTML del home, clonar los `article` con `DOMParser` y reescribir el documento con `document.open()/write()`; así el script corre con 11, 60, etc. elementos. Probar también tamaño móvil (375) y tablet (768).
- Las credenciales de pruebas locales están en la memoria local `local-dev-login` de cada laptop (no se copian al repo); usarlas solo contra `localhost`.
