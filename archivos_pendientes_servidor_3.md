# Archivos pendientes de pasar al servidor del profe — LIBRETA 3

Local de trabajo: D:\xampp\htdocs\CPL_PRUEBA (repo y Apache en la laptop 1)

Las libretas 1 y 2 (`archivos_pendientes_servidor.md` y `archivos_pendientes_servidor_2.md`) ya están corriendo
en el servidor (zip del 2026-10-04). Esta libreta 3 recoge solo las modificaciones hechas DESPUÉS, con su ruta
relativa a la raíz del proyecto. Si un archivo ya está en la lista y se vuelve a tocar, NO se duplica la entrada.
Cuando Junior confirme que ya pasó un archivo, se tacha o se quita.

## Pendientes (2026-10-07)

### Imágenes y archivos subidos desde el intranet se veían rotos (Multimedia, Publicaciones, Documentos, Comisiones)

Síntoma reportado en el servidor: al subir una foto en una publicación (p. ej. «CPI Leon XIV.jpg») la miniatura sale rota en Multimedia y al editar la publicación; las fotos subidas antes desde el sistema viejo se ven bien. El archivo SÍ queda guardado en `uploads/multimedia/` de la raíz; lo que estaba mal era la **ruta que se guardaba en la BD**.

Causa: `core/db.php` calculaba `BASE_URL` restando el `DOCUMENT_ROOT` del host a la carpeta del proyecto. En el dominio principal eso da vacío (correcto), pero en `intranet.cpplambayeque.pe` el `DOCUMENT_ROOT` es `portal-intranet/` y el proyecto está un nivel arriba: no resta nada y `BASE_URL` quedaba como la ruta física del disco. Resultado: la BD guardaba `/home2/.../uploads/multimedia/archivo.jpg` en lugar de `/uploads/multimedia/archivo.jpg`. Afectaba lo que usa esa fórmula: Multimedia (y las fotos de publicaciones), Documentos institucionales y Comisiones. Reproducido en una simulación local del subdominio; con el arreglo guarda `/uploads/multimedia/archivo.jpg`, y en el Apache local sigue guardando `/CPL_PRUEBA/uploads/...` como antes.

Arreglo: `BASE_URL` ahora sale de `BASE_PATH` del `.env` (vacío en el servidor), igual en el dominio principal y en el intranet; solo si `BASE_PATH` no estuviera definido usa la fórmula anterior. Orden para el profe: primero subir `core/db.php` (para que lo que se suba desde ahora quede bien) y después correr el SQL (repara lo que ya se subió mal). No hace falta mover ningún archivo físico ni cambiar el `.env`.

- [x] core/db.php (carpeta `core/` de la RAÍZ del proyecto, no de portal-intranet: solo cambia el bloque que define `BASE_URL`; sin cambios de BD por sí solo). Subido: Junior confirmó el 2026-10-07 que ya funciona en el servidor.
- [ ] migracion_rutas_subidas_intranet.sql — OPCIONAL (el profe ya volvió a subir la foto afectada desde el sistema viejo y se ve bien; sirve solo si hubiera otras subidas hechas desde el intranet que sigan rotas: la primera consulta, de solo lectura, lo dice). MIGRACIÓN DE BD, correrla DESPUÉS de subir `core/db.php`. Repetible. Primero muestra cuántas filas tienen la ruta física del disco (consulta de solo lectura); luego deja la ruta desde `/uploads/` en adelante en `multimedia.med_ruta`, `documento_institucional.di_ruta_pdf`, `COMISION.com_icono`, `galeria_decano.gd_foto_ruta`, `junta_directiva_miembro.jdm_foto_ruta`, `VALOR_INSTITUCIONAL.vi_icono` y `publicacion_campo_valor.pcv_valor`; y termina con una verificación que debe dar 0. Solo toca rutas que empiezan por `/home`, `/var`, `/usr`, `/srv`, `/opt`, `/mnt` o `/www` y contienen `/uploads/`; las rutas correctas, las antiguas `/portal_cpl_1/...` y las relativas no se tocan. Probado con datos de ejemplo y contra la BD local (0 filas que reparar, transacción revertida).

Prueba del arreglo de imágenes: (1) Multimedia: la miniatura de una foto subida desde el intranet debe verse; (2) Publicaciones, Editar esa noticia: la tarjeta del archivo adjunto debe mostrar la foto; (3) subir una foto nueva en otra publicación, guardar, y comprobar que se ve en Multimedia. Si después de esto algo sigue sin guardar, anotar el mensaje exacto que muestre la pantalla.

### Publicaciones: un enlace largo sin espacios ensanchaba el editor y empujaba el formulario fuera de la pantalla

Al pegar en «Contenido y archivos» un enlace largo sin espacios (p. ej. los de `l.facebook.com/l.php?u=...zoom.us...`), el editor no podía partirlo, la columna izquierda crecía hasta el largo del enlace (en la prueba, de 407 px a 2871 px) y las tarjetas de la derecha (Publicación, Etiquetas, Cancelar/Aceptar) quedaban fuera de la pantalla. Causa: `#col-izquierda` es un elemento flex (`flex-1`) y un elemento flex no se encoge por debajo de su contenido más ancho. Arreglo solo de CSS: `min-width: 0` en la cadena de contenedores del editor y `overflow-wrap: anywhere` en `.ql-editor`, para que el enlace se parta dentro del recuadro. Comprobado con ese mismo enlace: la columna queda igual de ancha antes y después de pegarlo. Sin cambios de BD; tras subirlo hace falta Ctrl+F5 por la caché.

- [ ] portal-intranet/public/assets/css/portalWeb/contenido/public.css (se agregó un bloque al final de la sección «Área editable adaptable»; el resto del archivo no cambia)

Prueba después de subirlo: Publicaciones, Nueva publicación, pegar en «Contenido y archivos» un enlace largo sin espacios (p. ej. uno de `l.facebook.com/l.php?u=...`): el enlace debe partirse dentro del recuadro y el formulario no debe moverse ni salirse de la pantalla.

### Ventanas nativas del navegador («intranet.cpplambayeque.pe dice…») reemplazadas por el cuadro del sistema

Al pulsar la papelera del editor de Publicaciones salía el `confirm()` nativo del navegador («¿Limpiar todo el contenido del editor?», con el nombre del dominio, otra letra y otros botones). Se creó un cuadro compartido con el mismo aspecto que los modales de confirmación del sistema (ícono, X arriba, «✕ Cancelar» y «✓ Aceptar»/«Eliminar»), en tres variantes en `shared/utils.js` (que ya se carga en todo el panel): `cplConfirmar()`, `cplAvisar()` y `cplPedirTexto()`. Reemplazan a `confirm()`, `alert()` y `prompt()`. El texto variable se muestra como texto (nunca como HTML), Esc / X / clic en el fondo cancelan, y en acciones de borrado el foco queda en Cancelar para que un Enter por descuido no borre. Si por algún motivo no estuviera cargado `mantenimientos.css`, se usa el diálogo nativo como respaldo. Se aplicó en: papelera del editor (Limpiar contenido), «Eliminar valor» (Misión, Visión y Valores), «¿Deseas cancelar?» de Nueva publicación, el aviso de guardado de Página de inicio (éxito y error) y el aviso de «No se pudo generar la deuda» en Pagos de eventos. No se tocaron 3 `confirm()` de funciones antiguas de `contenido.js` que ya no se alcanzan desde ninguna pantalla (lista vieja de publicaciones). Sin cambios de BD; tras subirlos hace falta Ctrl+F5 por la caché. Estos 5 archivos van juntos (`utils.js` es el que define los cuadros):

- [ ] portal-intranet/public/assets/js/shared/utils.js (se agregan los 3 cuadros al final; `escaparHtml` no cambia)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (papelera del editor, «Eliminar valor» y el botón de imagen con URL ahora usan los cuadros del sistema)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (`cancelarPublicacion` usa el cuadro del sistema)
- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (el aviso de «Configuración guardada» / error usa el cuadro del sistema)
- [ ] portal-intranet/public/assets/js/pagos/eventos/gestionar_pagos_eventos.js (el aviso de error al generar la deuda usa el cuadro del sistema)

Prueba después de subirlo: (1) Publicaciones, Nueva publicación: la papelera del editor abre el cuadro «Limpiar contenido» con «✕ Cancelar» y «Limpiar»; Cancelar deja el texto, Limpiar lo borra; (2) Misión, Visión y Valores: la papelera de un valor abre «Eliminar valor»; (3) el botón «Cancelar» del formulario abre «Cancelar edición»; (4) Página de inicio: Guardar muestra «Configuración guardada correctamente» en el cuadro del sistema.

### Página de inicio: «Banners y accesos rápidos» + «Página de Inicio» pasan a UNA sola pantalla con 4 pestañas

Pedido del profe: unir las dos pantallas en «Página de inicio», con pestañas Banners principales, Accesos rápidos, Reconocimientos y Convenios, y que los accesos rápidos ya no se limiten a 4.

Qué cambia: (1) una sola entrada en el menú, «Página de inicio» (Portal web > Configuración); las direcciones viejas `/accesos_rapidos`, `/Sistema_Seguridad/Banners_AccesosRapidos.php` y `/estructura/pagina_inicio.php` redirigen a ella. (2) Accesos rápidos: sin máximo de 4 (el portal público ya leía todos los accesos elegidos y su cuadrícula los pasa a otra fila; no se tocó el portal público); si hay 7 o más aparece un aviso suave. (3) Reconocimientos y Convenios: cada una con interruptor «Visible en el portal», modo Automático (las N más recientes, de 1 a 10) o Selección manual (dos columnas: disponibles / se mostrará en el portal, con el mismo combo de orden de Banners: el número más alto sale primero), y **vista previa** de lo que verá el público (idéntica a la del portal: se comprobó). Se guarda al instante, sin botón «Guardar». (4) Al pasar a «Selección manual» sin nada elegido se marcan las más recientes para que el portal no cambie de golpe. (5) Error corregido de paso: la pantalla vieja buscaba los reconocimientos con el tipo de contenido 6, que no existe (son el tipo 7), así que en modo manual su lista salía vacía.

Permisos: se conservan los dos módulos de «Asignar permisos» (nadie gana ni pierde acceso): `accesos_rapidos` (ahora «Página de inicio · Banners y accesos rápidos») controla las pestañas Banners y Accesos, y `pagina_inicio` («Página de inicio · Reconocimientos y convenios») controla Reconocimientos y Convenios. Cada persona ve solo las pestañas de su módulo; sin «editar» queda en solo lectura. Probado con el usuario de prueba en todos los casos.

**Sin cambios de base de datos** (se usan las tablas y columnas que ya existen: `portal_home_config` y `portal_home_seleccion`). Lo ya configurado en el servidor se conserva. Subir todos juntos (el orden da igual), y después Ctrl+F5:

- [ ] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (se reemplaza por la pantalla con pestañas)
- [ ] portal-intranet/public/assets/js/portalWeb/configuracion/pagina_inicio_secciones.js (archivo NUEVO: pestañas, Reconocimientos, Convenios, interruptores de visibilidad)
- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js (sin tope de 4, aviso suave; las pestañas ahora las maneja el archivo nuevo)
- [ ] portal-intranet/public/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css (se agregan los estilos de las pestañas nuevas al final)
- [ ] portal-intranet/src/Controllers/PortalWeb/Configuracion/PaginaInicioController.php (pantalla unificada + API de las secciones)
- [ ] portal-intranet/src/Controllers/PortalWeb/Configuracion/BannerAccesoRapidoController.php (se quita la pantalla vieja; queda su API)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php (reescrito para Reconocimientos y Convenios)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/PaginaInicioRepository.php (reescrito)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/AccesoRapidoRepository.php (se quita el tope de 4 accesos)
- [ ] portal-intranet/src/Services/PortalWeb/Configuracion/PermisoCatalogoService.php (nombre de los módulos en Asignar permisos)
- [ ] portal-intranet/src/Support/auth.php (la ruta de inicio acepta una entrada visible con cualquiera de dos permisos)
- [ ] portal-intranet/views/layout/admin_menu.php (una sola entrada «Página de inicio»)
- [ ] portal-intranet/views/layout/admin_sidebar.php (menú: entradas ocultas y con varios permisos)
- [ ] portal-intranet/views/layout/admin_head.php (los estilos de la pantalla)
- [ ] portal-intranet/routes/web.php (la pantalla y las redirecciones de las direcciones viejas)
- [ ] portal-intranet/routes/api.php (la API nueva de Página de inicio; la anterior de «guardar» ya no existe)

Archivos que quedan sin uso y el profe puede borrar del servidor (no estorban si se dejan): `portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php` y `portal-intranet/public/assets/css/administracion/estructura/pagina_inicio.css`.

Prueba después de subirlo: (1) menú Portal web > Configuración: una sola entrada «Página de inicio» con 4 pestañas; (2) Accesos rápidos: activar más de 4 accesos y ver el inicio del portal con todos; (3) Reconocimientos: probar Automático (contador) y Selección manual (agregar, quitar, cambiar el lugar) y comparar la vista previa con el inicio del portal; (4) Convenios, igual; (5) el interruptor «Visible en el portal» oculta y vuelve a mostrar la sección en el inicio del portal.

### Inicio del portal público: Convenios y Reconocimientos centrados + paginación por filas

Pedido del profe: que 1, 2 o 3 elementos queden centrados (4 ya llenan la fila) y que, pasando de 2 filas, cada sección se pagine por separado (Accesos rápidos NO). Cada página muestra 2 filas (en escritorio 4 columnas = 8 tarjetas; tablet 2 columnas; móvil 1). Con 2 filas o menos no aparece nada. Debajo de las flechas y puntos se lee «Mostrando 1–8 de 11». Con muchas páginas solo se ven 7 puntos (5 en móvil) y un contador «3 de 12». **Sin cambios de base de datos.** Solo toca el portal público (raíz del proyecto, NO el intranet). Subir los 3 y Ctrl+F5:

- [ ] assets/css/home.css (cuadrículas centradas con flex + estilos de la paginación)
- [ ] assets/js/home-paginacion.js (archivo NUEVO: la paginación de las dos secciones)
- [ ] portal-public/home/index.php (marca las dos cuadrículas con data-home-paginado y carga el script nuevo)

Prueba: con 1, 2 y 3 convenios se ven centrados; con 9 o más aparecen las flechas y los puntos; cambiar de página no mueve nada más del inicio; con Accesos rápidos no cambia nada.
