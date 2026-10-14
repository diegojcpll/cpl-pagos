# Archivos pendientes de pasar al servidor del profe — LIBRETA 3 — CERRADA

**CERRADA el 2026-10-13.** Junior confirmó que el profe subió todos los archivos (carpeta `portal-intranet/` completa, el zip del 2026-10-13),
sin errores, y que quedaron resueltos Agenda, Mesa de partes y el resto de errores reportados. Los pendientes de esta libreta están
marcados como subidos (`[x]`). Quedan sin marcar solo dos SQL OPCIONALES (`migracion_rutas_subidas_intranet.sql` y
`opcional_portada_primera_imagen_convenios.sql`): sirven si hiciera falta y no impiden nada. Lo que se modifique desde ahora va en
`archivos_pendientes_servidor_4.md`.

---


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

- [x] portal-intranet/public/assets/css/portalWeb/contenido/public.css (se agregó un bloque al final de la sección «Área editable adaptable»; el resto del archivo no cambia)

Prueba después de subirlo: Publicaciones, Nueva publicación, pegar en «Contenido y archivos» un enlace largo sin espacios (p. ej. uno de `l.facebook.com/l.php?u=...`): el enlace debe partirse dentro del recuadro y el formulario no debe moverse ni salirse de la pantalla.

### Ventanas nativas del navegador («intranet.cpplambayeque.pe dice…») reemplazadas por el cuadro del sistema

Al pulsar la papelera del editor de Publicaciones salía el `confirm()` nativo del navegador («¿Limpiar todo el contenido del editor?», con el nombre del dominio, otra letra y otros botones). Se creó un cuadro compartido con el mismo aspecto que los modales de confirmación del sistema (ícono, X arriba, «✕ Cancelar» y «✓ Aceptar»/«Eliminar»), en tres variantes en `shared/utils.js` (que ya se carga en todo el panel): `cplConfirmar()`, `cplAvisar()` y `cplPedirTexto()`. Reemplazan a `confirm()`, `alert()` y `prompt()`. El texto variable se muestra como texto (nunca como HTML), Esc / X / clic en el fondo cancelan, y en acciones de borrado el foco queda en Cancelar para que un Enter por descuido no borre. Si por algún motivo no estuviera cargado `mantenimientos.css`, se usa el diálogo nativo como respaldo. Se aplicó en: papelera del editor (Limpiar contenido), «Eliminar valor» (Misión, Visión y Valores), «¿Deseas cancelar?» de Nueva publicación, el aviso de guardado de Página de inicio (éxito y error) y el aviso de «No se pudo generar la deuda» en Pagos de eventos. No se tocaron 3 `confirm()` de funciones antiguas de `contenido.js` que ya no se alcanzan desde ninguna pantalla (lista vieja de publicaciones). Sin cambios de BD; tras subirlos hace falta Ctrl+F5 por la caché. Estos 5 archivos van juntos (`utils.js` es el que define los cuadros):

- [x] portal-intranet/public/assets/js/shared/utils.js (se agregan los 3 cuadros al final; `escaparHtml` no cambia)
- [x] portal-intranet/public/assets/js/portalWeb/contenido/contenido.js (papelera del editor, «Eliminar valor» y el botón de imagen con URL ahora usan los cuadros del sistema)
- [x] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (`cancelarPublicacion` usa el cuadro del sistema)
- [x] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (el aviso de «Configuración guardada» / error usa el cuadro del sistema)
- [x] portal-intranet/public/assets/js/pagos/eventos/gestionar_pagos_eventos.js (el aviso de error al generar la deuda usa el cuadro del sistema)

Prueba después de subirlo: (1) Publicaciones, Nueva publicación: la papelera del editor abre el cuadro «Limpiar contenido» con «✕ Cancelar» y «Limpiar»; Cancelar deja el texto, Limpiar lo borra; (2) Misión, Visión y Valores: la papelera de un valor abre «Eliminar valor»; (3) el botón «Cancelar» del formulario abre «Cancelar edición»; (4) Página de inicio: Guardar muestra «Configuración guardada correctamente» en el cuadro del sistema.

### Página de inicio: «Banners y accesos rápidos» + «Página de Inicio» pasan a UNA sola pantalla con 4 pestañas

Pedido del profe: unir las dos pantallas en «Página de inicio», con pestañas Banners principales, Accesos rápidos, Reconocimientos y Convenios, y que los accesos rápidos ya no se limiten a 4.

Qué cambia: (1) una sola entrada en el menú, «Página de inicio» (Portal web > Configuración); las direcciones viejas `/accesos_rapidos`, `/Sistema_Seguridad/Banners_AccesosRapidos.php` y `/estructura/pagina_inicio.php` redirigen a ella. (2) Accesos rápidos: sin máximo de 4 (el portal público ya leía todos los accesos elegidos y su cuadrícula los pasa a otra fila; no se tocó el portal público); si hay 7 o más aparece un aviso suave. (3) Reconocimientos y Convenios: cada una con interruptor «Visible en el portal», modo Automático (las N más recientes, de 1 a 10) o Selección manual (dos columnas: disponibles / se mostrará en el portal, con el mismo combo de orden de Banners: el número más alto sale primero), y **vista previa** de lo que verá el público (idéntica a la del portal: se comprobó). Se guarda al instante, sin botón «Guardar». (4) Al pasar a «Selección manual» sin nada elegido se marcan las más recientes para que el portal no cambie de golpe. (5) Error corregido de paso: la pantalla vieja buscaba los reconocimientos con el tipo de contenido 6, que no existe (son el tipo 7), así que en modo manual su lista salía vacía.

Permisos: se conservan los dos módulos de «Asignar permisos» (nadie gana ni pierde acceso): `accesos_rapidos` (ahora «Página de inicio · Banners y accesos rápidos») controla las pestañas Banners y Accesos, y `pagina_inicio` («Página de inicio · Reconocimientos y convenios») controla Reconocimientos y Convenios. Cada persona ve solo las pestañas de su módulo; sin «editar» queda en solo lectura. Probado con el usuario de prueba en todos los casos.

**Sin cambios de base de datos** (se usan las tablas y columnas que ya existen: `portal_home_config` y `portal_home_seleccion`). Lo ya configurado en el servidor se conserva. Subir todos juntos (el orden da igual), y después Ctrl+F5:

- [x] portal-intranet/views/portalWeb/configuracion/pagina_inicio.php (se reemplaza por la pantalla con pestañas)
- [x] portal-intranet/public/assets/js/portalWeb/configuracion/pagina_inicio_secciones.js (archivo NUEVO: pestañas, Reconocimientos, Convenios, interruptores de visibilidad)
- [x] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js (sin tope de 4, aviso suave; las pestañas ahora las maneja el archivo nuevo)
- [x] portal-intranet/public/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css (se agregan los estilos de las pestañas nuevas al final)
- [x] portal-intranet/src/Controllers/PortalWeb/Configuracion/PaginaInicioController.php (pantalla unificada + API de las secciones)
- [x] portal-intranet/src/Controllers/PortalWeb/Configuracion/BannerAccesoRapidoController.php (se quita la pantalla vieja; queda su API)
- [x] portal-intranet/src/Services/PortalWeb/Configuracion/PaginaInicioService.php (reescrito para Reconocimientos y Convenios)
- [x] portal-intranet/src/Repositories/PortalWeb/Configuracion/PaginaInicioRepository.php (reescrito)
- [x] portal-intranet/src/Repositories/PortalWeb/Configuracion/AccesoRapidoRepository.php (se quita el tope de 4 accesos)
- [x] portal-intranet/src/Services/PortalWeb/Configuracion/PermisoCatalogoService.php (nombre de los módulos en Asignar permisos)
- [x] portal-intranet/src/Support/auth.php (la ruta de inicio acepta una entrada visible con cualquiera de dos permisos)
- [x] portal-intranet/views/layout/admin_menu.php (una sola entrada «Página de inicio»)
- [x] portal-intranet/views/layout/admin_sidebar.php (menú: entradas ocultas y con varios permisos)
- [x] portal-intranet/views/layout/admin_head.php (los estilos de la pantalla)
- [x] portal-intranet/routes/web.php (la pantalla y las redirecciones de las direcciones viejas)
- [x] portal-intranet/routes/api.php (la API nueva de Página de inicio; la anterior de «guardar» ya no existe)

Archivos que quedan sin uso y el profe puede borrar del servidor (no estorban si se dejan): `portal-intranet/views/portalWeb/configuracion/banners_accesos_rapidos.php` y `portal-intranet/public/assets/css/administracion/estructura/pagina_inicio.css`.

Prueba después de subirlo: (1) menú Portal web > Configuración: una sola entrada «Página de inicio» con 4 pestañas; (2) Accesos rápidos: activar más de 4 accesos y ver el inicio del portal con todos; (3) Reconocimientos: probar Automático (contador) y Selección manual (agregar, quitar, cambiar el lugar) y comparar la vista previa con el inicio del portal; (4) Convenios, igual; (5) el interruptor «Visible en el portal» oculta y vuelve a mostrar la sección en el inicio del portal.

### Inicio del portal público: Convenios y Reconocimientos centrados + paginación por filas

Pedido del profe: que 1, 2 o 3 elementos queden centrados (4 ya llenan la fila) y que, pasando de 2 filas, cada sección se pagine por separado (Accesos rápidos NO). Cada página muestra 2 filas (en escritorio 4 columnas = 8 tarjetas; tablet 2 columnas; móvil 1). Con 2 filas o menos no aparece nada. Debajo de las flechas y puntos se lee «Mostrando 1–8 de 11». Con muchas páginas solo se ven 7 puntos (5 en móvil) y un contador «3 de 12». **Sin cambios de base de datos.** Solo toca el portal público (raíz del proyecto, NO el intranet). Subir los 3 y Ctrl+F5:

- [x] assets/css/home.css (cuadrículas centradas con flex + estilos de la paginación)
- [x] assets/js/home-paginacion.js (archivo NUEVO: la paginación de las dos secciones)
- [x] portal-public/home/index.php (marca las dos cuadrículas con data-home-paginado y carga el script nuevo)

Prueba: con 1, 2 y 3 convenios se ven centrados; con 9 o más aparecen las flechas y los puntos; cambiar de página no mueve nada más del inicio; con Accesos rápidos no cambia nada.

### Pagos avanzado: extorno, comprobantes, mora y multas, cierre de caja, cuotas por año (integración del compañero)

Trabajo del compañero (zip «CPL (2)») portado al intranet MVC. **Antes de subir los archivos hay que correr la migración de BD** (una sola, repetible, ya probada dos veces sobre una copia del volcado del servidor). Qué trae:

- Pagos: **Registrar deuda** (colegiados y personas externas), **Registrar pago** (con N.° de operación), **Comprobantes** (emitir y anular), **Anulaciones y extornos** (un pago extornado devuelve el saldo a la deuda y deja de contar en reportes y dashboard), **Generación de cuotas por año**, **Moras y multas** (umbrales configurables), **Recalcular habilitación** (con exportación a Excel) y **Cierre de caja**.
- Reportes del colegiado: ahora traen las 8 secciones (recaudado por concepto, por forma de pago, morosidad, padrón por estado, comprobantes, devengado contra recaudado, bitácora).
- Corrección propia: las tablas de pagos de «Gestionar Pagos del colegiado» y «de eventos» salían vacías (el servidor devolvía la clave `Pagos` y la pantalla leía `pagos`).
- NO se subió el `AUTH_BYPASS` del compañero (saltaba el login) ni sus SQL de demostración; no deben ir al servidor.

**Orden para el profe:** (1) correr `migracion_pagos_avanzado.sql` en phpMyAdmin (pestaña SQL, completo); (2) subir los archivos; (3) Ctrl+F5.

- [x] migracion_pagos_avanzado.sql — MIGRACIÓN DE BD, en la RAÍZ del proyecto. Agrega a `PAGO` las columnas `pago_estado`, `pago_referencia`, `pago_motivo_extorno`; crea `BITACORA`, `CIERRE_CAJA`, `CIERRE_CAJA_DETALLE` y `CONFIG_MORA` (con 3 valores); crea el concepto `MULTA-MORA`; crea los permisos nuevos y los concede a los cargos 9 y 10 (Economía, Administración y Finanzas). Sin procedimientos ni DELIMITER; no toca `DEUDA` (ya tiene `ins_id`).

Backend (capas nuevas y modificadas):
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/ColegiadoPagoController.php (acciones nuevas: resumen, deudores, externos, extorno, comprobantes; bitácora; clave `pagos`)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/ReportesPagosColegiadoController.php (8 secciones)
- [x] portal-intranet/src/Controllers/Pagos/Eventos/GestionarPagosEventosController.php (bitácora; clave `pagos`)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/PagosAvanzadoController.php (NUEVO)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/AnulacionController.php (NUEVO)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/CuotaAnualController.php (NUEVO)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/RegistrarDeudaController.php (NUEVO)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/RegistrarPagoController.php (NUEVO)
- [x] portal-intranet/src/Controllers/Pagos/Colegiado/ComprobantePagoController.php (NUEVO)
- [x] portal-intranet/src/Dto/Pagos/CierreCajaDto.php (NUEVO)
- [x] portal-intranet/src/Dto/Pagos/ComprobanteDto.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/BitacoraRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/CierreCajaRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/ComprobanteRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/CuotaAnualRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/DeudorRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/ReversionRepository.php (NUEVO)
- [x] portal-intranet/src/Repositories/Pagos/CatalogoRepository.php (tipos de comprobante activos)
- [x] portal-intranet/src/Repositories/Pagos/Colegiado/ColegiadoPagoRepository.php (morosidad, deudas vencidas, sanciones)
- [x] portal-intranet/src/Repositories/Pagos/PagoRepository.php (referencia, extorno, sin pagos extornados)
- [x] portal-intranet/src/Repositories/Pagos/PagoDashboardRepository.php (el dashboard ignora pagos extornados)
- [x] portal-intranet/src/Repositories/Pagos/PagoReporteRepository.php (secciones nuevas; sin extornados)
- [x] portal-intranet/src/Repositories/Pagos/Eventos/EventoPagoRepository.php (sin pagos extornados)
- [x] portal-intranet/src/Services/Pagos/CierreCajaService.php (NUEVO)
- [x] portal-intranet/src/Services/Pagos/ComprobanteService.php (NUEVO)
- [x] portal-intranet/src/Services/Pagos/CuotaAnualService.php (NUEVO)
- [x] portal-intranet/src/Services/Pagos/MoraService.php (NUEVO)
- [x] portal-intranet/src/Services/Pagos/RegistrarPagoService.php (referencia del pago)
- [x] portal-intranet/src/Services/Pagos/Colegiado/GestionPagosColegiadoService.php (deudores, externos, extorno, resumen)
- [x] portal-intranet/src/Services/Pagos/Administrar/PersonaService.php (valida nacionalidad, ubigeo y tipo de documento antes de guardar)
- [x] portal-intranet/src/Services/PortalWeb/Configuracion/PermisoCatalogoService.php (permisos nuevos de Pagos; se une al cambio ya anotado arriba)
- [x] portal-intranet/src/Validators/Pagos/ComprobanteValidator.php (NUEVO)

Rutas, menú y estilos base:
- [x] portal-intranet/routes/web.php (8 pantallas nuevas; se une al cambio ya anotado arriba)
- [x] portal-intranet/routes/api.php (3 APIs nuevas; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/layout/admin_menu.php (8 entradas nuevas en Pagos > Colegiado)
- [x] portal-intranet/views/layout/admin_head.php (estilos e íconos de las pantallas nuevas)
- [x] portal-intranet/public/assets/css/pagos/colegiado/colegiado_pago.css (anchos de tablas de transacciones)
- [x] portal-intranet/public/assets/js/colegiatura/colegiatura/constancias/generar_constancias.js (abre la constancia directo con `?col_id=`; la usa «Recalcular habilitación»)

Pantallas (todas NUEVAS):
- [x] portal-intranet/views/pagos/colegiado/registrar_deuda.php
- [x] portal-intranet/views/pagos/colegiado/registrar_pago.php
- [x] portal-intranet/views/pagos/colegiado/comprobantes.php
- [x] portal-intranet/views/pagos/colegiado/anulaciones.php
- [x] portal-intranet/views/pagos/colegiado/cuotas_anio.php
- [x] portal-intranet/views/pagos/colegiado/moras_multas.php
- [x] portal-intranet/views/pagos/colegiado/recalcular_habilitacion.php
- [x] portal-intranet/views/pagos/colegiado/cierre_caja.php
- [x] portal-intranet/public/assets/js/pagos/colegiado/registrar_deuda.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/registrar_pago.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/comprobante_pago.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/anulaciones.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/cuotas_anio.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/moras_multas.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/recalcular_habilitacion.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/cierre_caja.js
- [x] portal-intranet/public/assets/css/pagos/colegiado/pagos_deudores.css
- [x] portal-intranet/public/assets/css/pagos/colegiado/anulaciones.css
- [x] portal-intranet/public/assets/css/pagos/colegiado/cuotas_anio.css
- [x] portal-intranet/public/assets/css/pagos/colegiado/recalcular_habilitacion.css

Prueba después de subirlo: (1) menú Pagos > Colegiado muestra 8 entradas nuevas; (2) Registrar deuda a un colegiado y a una persona externa; (3) Registrar pago parcial con referencia; (4) Comprobantes: emitir y anular; (5) Anulaciones: extornar un pago (con comprobante vigente debe pedir anularlo antes) y ver que el saldo de la deuda vuelve; (6) Moras y multas / Recalcular habilitación con un colegiado con 3 o más cuotas vencidas; (7) Cierre de caja de un día con pagos; (8) Reportes del colegiado: las 8 secciones. Si un cargo no ve las pantallas, asignarle permisos en Gestión de permisos (los cargos 9 y 10 ya los reciben con la migración).

### Base de datos: UN SOLO SQL con los cambios de portal-colegiado y de Pagos

Une en un solo archivo, ordenado y repetible, las dos migraciones pendientes: `migracion_reporte_pagos.sql` (portal-colegiado: «Reportar pago», trámite ↔ deuda, forma de pago, avisos personales) y `migracion_pagos_avanzado.sql` (Pagos avanzado del intranet). Probado dos veces seguidas sobre una copia del volcado del servidor, sin errores ni duplicados. Si el profe corre este, NO hace falta correr los otros dos por separado. Correrlo ANTES de subir los archivos.

- [x] BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql — MIGRACIÓN DE BD, en la RAÍZ del proyecto (no se sube al servidor, solo se ejecuta en phpMyAdmin).

### Pagos: el botón de acciones de «Gestionar Pagos del colegiado» no abría las deudas y pagos del colegiado

La pantalla comparaba la acción con `ver-Pagos` (mayúscula) pero el botón trae `ver-pagos`, así que al pulsarlo no pasaba nada. Era un resto del mismo reemplazo masivo de «pagos» por «Pagos». Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-intranet/public/assets/js/pagos/colegiado/colegiado_pago.js

### Concepto de cobro: se quita la columna «Afecto a IGV» de la tabla

Pedido de Junior. Solo cambia la tabla (columnas: ID, Nombre, Código, Descripción, Estado, Acciones); el campo «Afecto a IGV» sigue en el formulario de Nuevo/Editar y los datos no se tocan. Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-intranet/views/pagos/administrar/conceptos_cobro.php
- [x] portal-intranet/public/assets/js/pagos/administrar/concepto_cobro.js
- [x] portal-intranet/public/assets/css/pagos/administrar/conceptos_cobro.css

### Pagos: textos con mayúscula a mitad de frase corregidos (menú, títulos, mensajes)

Los nombres quedaban con mayúsculas dentro de la frase («Tipo de Comprobante de Pago», «Gestionar Pagos del colegiado», «Últimos Pagos», «Cargando Pagos...»). Ahora solo la primera palabra va en mayúscula: «Tipo de comprobante de pago», «Tipo de documento de identidad», «Gestionar pagos del colegiado», «Gestionar pagos de eventos», «Últimos pagos», «Reportes de pagos del colegiado», etc. Solo cambia texto (menú lateral, títulos, encabezados, cabeceras de tabla y mensajes); sin cambios de BD. Ctrl+F5 tras subirlo. Estos archivos se unen a los ya anotados arriba (no se duplican las entradas que ya estaban):

- [x] portal-intranet/src/Controllers/Pagos/Administrar/TipoComprobanteController.php
- [x] portal-intranet/src/Controllers/Pagos/Administrar/TipoDocumentoController.php
- [x] portal-intranet/src/Controllers/Pagos/Eventos/ReportesPagosEventosController.php
- [x] portal-intranet/src/Repositories/Pagos/DeudaRepository.php
- [x] portal-intranet/src/Repositories/Pagos/TrabajadorRepository.php
- [x] portal-intranet/src/Services/Pagos/Administrar/FormaPagoService.php
- [x] portal-intranet/src/Services/Pagos/Eventos/GestionPagosEventosService.php
- [x] portal-intranet/src/Services/Pagos/PagoDashboardService.php
- [x] portal-intranet/src/Services/Pagos/TrabajadorService.php
- [x] portal-intranet/src/Validators/Pagos/PagoValidator.php
- [x] portal-intranet/views/pagos/administrar/tipos_comprobante.php
- [x] portal-intranet/views/pagos/administrar/tipos_documento_identidad.php
- [x] portal-intranet/views/pagos/colegiado/colegiados.php
- [x] portal-intranet/views/pagos/colegiado/reportes_pagos_colegiado.php
- [x] portal-intranet/views/pagos/eventos/gestionar_pagos_eventos.php
- [x] portal-intranet/views/pagos/eventos/reportes_pagos_eventos.php

### «Página de inicio» pasa a Contenido + accesos rápidos centrados con 1, 2 o 3

1) Menú lateral del intranet: «Página de inicio» se mueve de Portal web > Configuración a Portal web > Contenido (entre Multimedia y Publicaciones). Solo cambia dónde aparece; los permisos y la dirección son los mismos. 2) Portal público, Accesos rápidos: la fila incompleta queda centrada (con 1, 2 o 3 accesos, y la tarjeta que sobra al pasar de 4, p. ej. la 5.ª sola en la segunda fila); una fila de 4 se ve igual que antes. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/views/layout/admin_menu.php (se une al cambio ya anotado arriba; no se duplica)
- [x] portal-public/home/index.php (marca la cuadrícula de accesos rápidos cuando son 3 o menos; se une al cambio anotado arriba)
- [x] assets/css/home.css (se agrega al final el estilo `home-actions__grid--centrado`; se une al cambio anotado arriba)

### Mesa de partes: el error_log del servidor ahora dice qué falló

En el servidor la lista de Mesa de partes mostraba «Ocurrió un error al procesar la solicitud». En local la misma consulta funciona; para saber la causa exacta, el error se registra con clase, archivo y línea. Solo agrega detalle al log; la pantalla se ve igual.

- [x] portal-intranet/src/Controllers/PortalWeb/GestionOperativa/MesaPartesController.php

### Barras de filtros uniformes: rótulo «Búsqueda» en todo el sistema

Pedido del profe: la barra de búsqueda lleva su rótulo «Búsqueda» encima (igual que «Estado» o «Situación» en los combos), en todas las pantallas que tienen barra de filtros (58 barras en 57 vistas). Con eso todas las barras miden lo mismo (88 px) y arrancan en el mismo punto, así que el contenido ya no «sube y baja» al pasar de Concepto de cobro a Datos generales de personas y viceversa. También se igualaron los márgenes (antes variaban según si la barra iba suelta o dentro de un contenedor) y, en Registrar deuda y Registrar pago, el combo «Situación» ahora tiene su rótulo. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/public/assets/css/shared/mantenimientos.css (estilo `maintenance-filter--busqueda` y márgenes de la barra; se une al cambio anotado arriba si ya estaba)
- [x] portal-intranet/views/colegiatura/colegiado/MiembrosVitalicios/miembros_vitalicios.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/aseguradora.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/cdl_redes_sociales.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/centro_laboral.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/estado_civil.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/redes_sociales.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/situaciones_laborales.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/tipoGradoAcademico.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/ubigeo.php
- [x] portal-intranet/views/colegiatura/colegiado/administrar/vinculo_familiar.php
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/centros_estudio.php
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/datos_generales.php
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/familiar.php
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/formaciones_profesionales.php
- [x] portal-intranet/views/colegiatura/colegiado/informacionColegiado/informacion_laboral.php
- [x] portal-intranet/views/colegiatura/colegiado/sanciones/sanciones.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/categorias.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/estados_habilitacion.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/nacionalidades.php
- [x] portal-intranet/views/colegiatura/colegiatura/administrar/requisitos.php
- [x] portal-intranet/views/colegiatura/colegiatura/constancias/generar_constancias.php
- [x] portal-intranet/views/colegiatura/colegiatura/expedienteColegiado/expediente.php
- [x] portal-intranet/views/colegiatura/colegiatura/incorporacion/incorporar_colegiados.php
- [x] portal-intranet/views/colegiatura/colegiatura/incorporacion/trazabilidad_expedientes.php
- [x] portal-intranet/views/colegiatura/colegiatura/requisitos/establecer_requisitos.php
- [x] portal-intranet/views/colegiatura/colegiatura/requisitos/ver_requisitos.php
- [x] portal-intranet/views/eventos/administrar/tipo_evento.php
- [x] portal-intranet/views/eventos/asamblea/asistencias_asamblea.php
- [x] portal-intranet/views/eventos/asamblea/convocatoria_asamblea.php
- [x] portal-intranet/views/eventos/eventos/curso_evento.php
- [x] portal-intranet/views/eventos/eventos/inscripcion.php
- [x] portal-intranet/views/pagos/administrar/conceptos_cobro.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/administrar/formas_pago.php
- [x] portal-intranet/views/pagos/administrar/personas.php
- [x] portal-intranet/views/pagos/administrar/regiones.php
- [x] portal-intranet/views/pagos/administrar/tipos_comprobante.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/administrar/tipos_documento_identidad.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/anulaciones.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/colegiados.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/cuotas_anio.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/moras_multas.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/recalcular_habilitacion.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/registrar_deuda.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/registrar_pago.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/eventos/gestionar_pagos_eventos.php (rótulo «Búsqueda»; se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/trabajadores.php
- [x] portal-intranet/views/portalWeb/configuracion/ambiente.php
- [x] portal-intranet/views/portalWeb/configuracion/etiquetas.php
- [x] portal-intranet/views/portalWeb/configuracion/permisos.php
- [x] portal-intranet/views/portalWeb/configuracion/usuarios.php
- [x] portal-intranet/views/portalWeb/contenido/comisiones.php
- [x] portal-intranet/views/portalWeb/contenido/multimedia.php
- [x] portal-intranet/views/portalWeb/contenido/publicaciones.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/tickets.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/tipo_tramites.php
- [x] portal-intranet/views/portalWeb/gestionOperativa/tramites.php

### Pagos: «Gestionar pagos de eventos» y «Comprobantes» ahora paginan como el resto de las tablas

«Gestionar pagos de eventos» mostraba los 123 eventos de golpe, sin «Mostrar 5 / 10 / 15 por página» ni números de página. Ahora tiene la paginación arriba y abajo y el rango «Mostrando 1 a 5 de 123 registros» (la búsqueda sigue funcionando). Lo mismo en las dos tablas de «Comprobantes» (pagos pendientes y comprobantes emitidos). Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/views/pagos/eventos/gestionar_pagos_eventos.php (se une al cambio ya anotado arriba)
- [x] portal-intranet/public/assets/js/pagos/eventos/gestionar_pagos_eventos.js (se une al cambio ya anotado arriba)
- [x] portal-intranet/views/pagos/colegiado/comprobantes.php (se une al cambio ya anotado arriba)
- [x] portal-intranet/public/assets/js/pagos/colegiado/comprobante_pago.js (se une al cambio ya anotado arriba)

### Pagos: el combo «Mostrar» siempre tiene 5 / 10 / 15 y arranca en 5

Seis pantallas nuevas de Pagos traían otras opciones (10/25/50/«Todos») o arrancaban en 10, 15 o 25. Ahora todas las tablas de Pagos ofrecen 5, 10 y 15 por página y empiezan en 5. Sin cambios de BD; Ctrl+F5 tras subirlos. (Se unen a los cambios ya anotados arriba de cada archivo.)

- [x] portal-intranet/views/pagos/colegiado/moras_multas.php
- [x] portal-intranet/views/pagos/colegiado/recalcular_habilitacion.php
- [x] portal-intranet/views/pagos/colegiado/cierre_caja.php
- [x] portal-intranet/views/pagos/colegiado/registrar_deuda.php
- [x] portal-intranet/views/pagos/colegiado/registrar_pago.php
- [x] portal-intranet/views/pagos/colegiado/cuotas_anio.php
- [x] portal-intranet/public/assets/js/pagos/colegiado/moras_multas.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/recalcular_habilitacion.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/cierre_caja.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/registrar_deuda.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/registrar_pago.js
- [x] portal-intranet/public/assets/js/pagos/colegiado/cuotas_anio.js

### Pagos: la celda ID de Regiones y Trabajadores usa la misma clase que las demás tablas

Estas dos tablas dibujaban el ID con una celda sin la clase estándar `column-id`. Se unifica (el resto de tablas de Pagos ya la usaba). Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/public/assets/js/pagos/administrar/regiones.js
- [x] portal-intranet/public/assets/js/pagos/trabajador.js

### Publicaciones: estrellita de portada en las imágenes adjuntas + detalle público del convenio con sus documentos

Pedido del docente. En Publicaciones, cada imagen adjunta tiene una estrellita (junto al botón de copiar enlace): la imagen marcada es la **portada** (solo una por publicación; volver a pulsarla la quita). El archivo sigue pudiendo editarse/reemplazarse/quitarse como antes. En el portal público, la imagen que se muestra en el convenio (tarjeta de Convenios y del inicio, y el detalle) es la portada; si no hay ninguna marcada se usa la primera imagen, como antes. «Visualizar» en un convenio ahora abre su detalle (la misma pantalla de detalle de los reconocimientos): portada, datos (institución, fecha de firma, fecha de publicación), el contenido y, en el panel lateral, la lista **Documentos** con botón **Descargar** para cada archivo adjunto (PDF, Word, etc.). «Descargar» de la tarjeta sigue bajando el primer PDF. Los estilos del detalle no se tocaron (solo se agregó la lista de documentos con los mismos colores).

**Orden:** (1) correr el SQL de BD; (2) subir los archivos; (3) Ctrl+F5. Si se suben los archivos antes que el SQL no se rompe nada: simplemente no hay portada hasta correr el SQL.

- [x] migracion_portada_publicaciones.sql — MIGRACIÓN DE BD, en la RAÍZ (agrega `publicacion_multimedia.pm_portada`; repetible). También está dentro de `BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql` como PARTE 3: el profe corre uno u otro, no hace falta correr ambos.
- [x] portal-intranet/public/assets/js/portalWeb/contenido/nueva_publicacion_api.js (estrellita y guardado de la portada)
- [x] portal-intranet/src/Controllers/PortalWeb/Contenido/MultimediaController.php (acción `portada`)
- [x] portal-intranet/src/Services/PortalWeb/Contenido/MultimediaService.php
- [x] portal-intranet/src/Repositories/PortalWeb/Contenido/MultimediaRepository.php
- [x] portal-intranet/src/Repositories/PortalWeb/Contenido/PublicacionRepository.php (la lista de adjuntos trae si es portada)
- [x] portal-public/home/nota_reconocimiento.php (detalle de convenios + lista de documentos; sigue sirviendo a los reconocimientos)
- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)
- [x] portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php
- [x] BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql (ahora con la PARTE 3; no se sube, solo se ejecuta)

Prueba: (1) Publicaciones, editar un Convenio con 2 imágenes: marcar la estrellita de la 2.ª y Aceptar; (2) Convenios Interinstitucionales: la tarjeta muestra esa imagen; (3) «Visualizar»: detalle con esa imagen y, a la derecha, «Documentos» con «Descargar»; (4) quitar la estrellita y guardar: vuelve a verse la primera imagen.

### Inicio del portal: la imagen de Reconocimientos se ajusta igual que la de Convenios

En Reconocimientos la imagen se rellenaba y recortaba (`cover`) y parecía desbordarse; en Convenios se mostraba completa (`contain`). Ahora Reconocimientos usa lo mismo que Convenios: la imagen completa dentro de la misma caja, ampliada si es más pequeña, sin recortarla. Solo cambia esa regla; sin cambios de BD. Ctrl+F5 tras subirlo.

- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)

### Inicio del portal: fondo difuminado detrás de la imagen de Convenios y Reconocimientos

Para que una imagen que no llena la caja (más alta, más ancha o más pequeña) no deje franjas grises, la tarjeta muestra la imagen completa (`contain`) sobre una copia suya difuminada como fondo. Es opcional por tarjeta (`$imageBlur`) y solo se activó en estas dos secciones del inicio; las tarjetas de BCP conservan su regla propia y el resto del portal no cambia. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] includes/public/components/card-principal2.php (opción `$imageBlur` y estilos de la caja)
- [x] assets/css/home.css (se une al cambio ya anotado arriba)
- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)

### Convenios: la imagen es solo la portada elegida; sin portada, el logo del CPL

Pedido del docente: la imagen de un convenio en el portal público (tarjeta de Convenios, tarjeta del inicio y detalle) es **únicamente la que se marcó con la estrellita**; si el usuario no sube ni marca ninguna imagen, se muestra el logo del CPL por defecto, como ahora. Los reconocimientos no cambian. Sin cambios de BD adicionales a la columna de portada.

**Importante:** los convenios que ya estaban publicados tienen imágenes pero ninguna marcada, así que pasarán a mostrar el logo hasta que se les marque la estrellita. Para que sigan viéndose como hasta ahora se puede correr, UNA vez y después de la migración de portada, el SQL opcional de abajo (marca la primera imagen de cada convenio que no tenga portada; no toca los que ya la tengan). Probado dos veces sobre una copia del servidor.

- [ ] opcional_portada_primera_imagen_convenios.sql — OPCIONAL, SQL en la RAÍZ (solo se ejecuta en phpMyAdmin; no se sube).
- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)
- [x] portal-public/comunidad_formacion/OportunidadesBeneficios/conveniosInstitucionales.php (se une al cambio anotado arriba)
- [x] portal-public/home/nota_reconocimiento.php (se une al cambio anotado arriba)

### Detalle del convenio: la imagen de portada no cargaba cuando la ruta guardada ya traía el prefijo del sitio

En el detalle, la ruta de las imágenes se armaba anteponiendo siempre el prefijo del sitio; si la ruta guardada ya lo traía (p. ej. `/CPL_PRUEBA/uploads/...` en local) quedaba duplicado (`/CPL_PRUEBA/CPL_PRUEBA/...`) y la imagen salía rota. Ahora no lo vuelve a anteponer (en el servidor las rutas se guardan sin prefijo, así que ahí ya funcionaba; esto lo deja correcto en ambos casos). Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une al cambio ya anotado arriba)

### Inicio del portal: la imagen (y el PDF) de un convenio no aparecía cuando la ruta guardada traía el prefijo del sitio

En el inicio, la ruta de cada archivo se busca primero dentro del proyecto; si venía con el prefijo del sitio (p. ej. `/CPL_PRUEBA/uploads/...` en local) no se encontraba y se mostraba el logo por defecto, aunque el convenio tuviera su portada. Ahora se quita ese prefijo antes de buscar (en el servidor las rutas se guardan sin prefijo, así que ahí ya funcionaba; esto lo deja igual en ambos entornos). También corrige el botón «Descargar» de esas tarjetas. Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)

### Detalle del convenio: la portada también aparece en la galería

La imagen de portada se muestra en el panel de Información y además dentro de la galería junto con el resto de adjuntos (antes se omitía de la galería para no repetirla). Solo cambia el detalle de convenios; los reconocimientos siguen igual. Pendiente de confirmar con el docente si la portada debe salir o no en la galería. Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une al cambio ya anotado arriba)

### Detalle del convenio sin portada: el logo del CPL también va en la galería

Cuando no se elige ninguna imagen como portada (o el convenio no tiene imágenes), el logo del CPL aparece como imagen por defecto en el panel de Información y además como primera tarjeta de la galería. Si hay portada, el logo no aparece. Solo convenios; sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une al cambio ya anotado arriba)

**Corrección (misma fecha):** el logo del CPL por defecto aparece SOLO en el panel de Información del detalle del convenio cuando no hay portada; NO se agrega a la galería. Se revierte el punto anterior «el logo también va en la galería». La portada elegida sí se muestra en el panel y en la galería. Mismo archivo: `portal-public/home/nota_reconocimiento.php`.

## Revisión completa de portal-intranet/ antes de pasar la carpeta entera (2026-10-12)

Junior pasará toda la carpeta `portal-intranet/`. Antes se revisó: sintaxis de los 392 PHP y los 78 JS, las 115 pantallas (86 dan 200; 27 son direcciones antiguas que redirigen a una pantalla con 200; 2 piden parámetros), las 60 APIs de lectura, nombres de tabla contra el volcado del servidor, mayúsculas/minúsculas de archivos referenciados, y todo repetido contra una copia de la BD del servidor (volcado del 1/oct + `migracion_asamblea.sql` + `BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql`). Resultado: ninguna pantalla ni API da 500.

Dos arreglos que salieron de la revisión:

- [x] portal-intranet/public/assets/css/shared/custom-select.css — el combo estándar abría su lista DETRÁS de los modales de banners (z-index 1400 contra 99999 del modal), por eso «Tipo de banner» parecía no funcionar en «Nuevo banner». Ahora la lista queda por encima (150000). Afecta a todo combo estándar dentro de un modal; Ctrl+F5 tras subirlo.
- [x] portal-intranet/src/Dto/PortalWeb/Configuracion/AmbienteDto.php — la imagen por defecto de un ambiente apuntaba a `/assets/img/public/servicios/default.jpg`, que no existe en el proyecto (imagen rota); ahora usa `/assets/img/logo-cpl.png`.

Importante para el servidor: la carpeta `portal-intranet/` por sí sola NO basta. Deben estar al día además: `core/db.php` (ya subido), el SQL `BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql` ejecutado en phpMyAdmin, y en la raíz `includes/public/components/card-principal2.php`, `assets/css/home.css`, `assets/js/home-paginacion.js` y la carpeta `portal-public/` (el portal público, otras libretas). Sin el SQL, las pantallas de Pagos, «Reportar pago» y la estrella de portada fallan.

### Rutas de archivos subidos con el prefijo del sitio duplicado en el intranet (2026-10-12)

Multimedia (y otras pantallas) armaban la URL como `MAIN_SITE_URL + ruta`; si la ruta guardada ya traía el prefijo del sitio (`/CPL_PRUEBA/uploads/...`, caso local) quedaba `/CPL_PRUEBA/CPL_PRUEBA/uploads/...` y la imagen no cargaba. Se agregó la función global `window.cplRutaMedia()` (quita ese prefijo solo si existe; en el servidor, con el sitio en la raíz, no hace nada) y se usa en las pantallas que muestran archivos subidos. Sin cambios de BD; Ctrl+F5 tras subirlos. Ya van dentro del zip `portal-intranet_completo`, pero por si se pasan sueltos:

- [x] portal-intranet/views/layout/admin_head.php (define `cplRutaMedia`; los demás JS dependen de él, subirlo PRIMERO)
- [x] portal-intranet/public/assets/js/portalWeb/contenido/multimedia.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/comisiones.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/agenda.js
- [x] portal-intranet/public/assets/js/portalWeb/contenido/bolsa_laboral.js
- [x] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js
- [x] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tramites.js
- [x] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tickets.js
- [x] portal-intranet/views/portalWeb/configuracion/identidad_visual.php

### Usuarios: el combo de Rol se veía desbordado (casillas gigantes) (2026-10-12)

Las opciones del combo de Rol (Nuevo usuario y Editar usuario) se armaban con clases de Tailwind que esta pantalla no carga, y las casillas heredaban el estilo de los campos del formulario (cuadro enorme y el nombre pegado a la derecha). Ahora cada opción usa la clase `maintenance-roles-option`: casilla de 16 px y nombre en una fila, con el mismo ancho del botón. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/public/assets/css/shared/mantenimientos.css (estilos de las opciones al final del archivo)
- [x] portal-intranet/public/assets/js/administracion/sistema_seguridad/usuarios.js (las opciones usan la clase nueva)

### Agenda: «Agregar archivos» no hacía nada al entrar desde el menú lateral (2026-10-12)

Causa: la navegación AJAX del menú solo reinsertaba los modales con clase `maintenance-modal`. Agenda tiene tres modales sueltos con otras clases (`modalImagenAgenda` = `agenda-upload-overlay`, `modalFecha` y `modalEliminar` = `modal-backdrop`), que se perdían al entrar por AJAX: el botón «Agregar archivos» (y el de eliminar/fecha) no encontraba su ventana. Con recarga completa (F5) sí funcionaba. Arreglo: el servidor ahora también manda esos modales (cualquier elemento suelto de `<body>` cuyo id o clase contenga modal/overlay/backdrop) y el cliente los muda en la primera navegación para que no queden duplicados. Probado: entrar por menú, ir a otra pantalla y volver, y carga completa. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/src/Support/View.php
- [x] portal-intranet/public/assets/js/shared/admin-ajax-nav.js

### Agenda: vista previa de las imágenes en «Mi multimedia» (2026-10-12)

El selector «Subir archivos > Mi multimedia» de Agenda solo mostraba un ícono genérico por cada imagen; nunca cargó la miniatura. Ahora cada imagen muestra su vista previa (la ruta se normaliza para no duplicar el prefijo del sitio); si el archivo no existe, queda el ícono de siempre. Videos y documentos mantienen su ícono. Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/views/portalWeb/contenido/agenda.php
- [x] portal-intranet/public/assets/css/portalWeb/contenido/agenda.css (estilos al final del archivo)

### Inicio: marco de la imagen más alto y fijo en Convenios y Reconocimientos (2026-10-12)

Pedido del profe: que la zona de la imagen tenga un alto fijo y algo mayor, igual en todas las tarjetas, para que el título, la descripción y los botones queden siempre en la misma posición. La caja ya tenía alto fijo (180 px) pero sobraban unos 50 px en blanco debajo de los botones; ahora mide 200 px (la tarjeta sigue en 390 px). Medido en 1440 y 1000 px de ancho: las 9 tarjetas tienen exactamente la misma altura de imagen y el mismo espacio inferior; el fondo difuminado y el `contain` se mantienen. Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/index.php (se une al cambio ya anotado arriba)

### Convenios: la portada elegida ya NO se repite en la galería (2026-10-13) — reemplaza la nota anterior de «la portada también en la galería»

Decisión del profe: la imagen marcada con la estrellita se muestra únicamente en el panel de Información; la galería del detalle lista los demás adjuntos (sin la portada). Sin portada elegida, el panel muestra el logo del CPL y la galería no cambia (todas las imágenes adjuntas). Probado con una publicación de 5 adjuntos: con portada, galería de 4 y la portada no aparece; sin portada, galería de 5. Reconocimientos ya funcionaba así. Sin cambios de BD; Ctrl+F5 tras subirlo.

- [x] portal-public/home/nota_reconocimiento.php (se une al cambio ya anotado arriba)

### Intranet: «404 - Ruta no definida...» si INTRANET_BASE_PATH del .env no coincide con la URL (2026-10-13)

El router (Bramus) recortaba de la URL tantos caracteres como medía INTRANET_BASE, sin comprobar que coincidiera: con un `INTRANET_BASE_PATH` distinto de la URL real (por ejemplo el `.env` de local, `/CPL_PRUEBA/portal-intranet`, en el servidor donde el subdominio ya cuelga de la raíz) las rutas quedaban cortadas y la pantalla respondía «404 - Ruta no definida en la nueva arquitectura del portal admin», por ejemplo justo después de ingresar. Ahora `public/index.php` solo usa ese prefijo si la URL realmente lo trae; si no, usa cero. Probado en un servidor local sin carpeta intermedia con `INTRANET_BASE_PATH` correcto, vacío y deliberadamente equivocado: el ingreso y las pantallas cargan en los tres casos. Sin cambios de BD. IMPORTANTE: el `.htaccess` del servidor lleva `RewriteBase /` (no el de local, `/CPL_PRUEBA/portal-intranet/`); el zip del 2026-10-13 ya trae el del servidor.

- [x] portal-intranet/public/index.php

### Publicaciones/Multimedia: el aviso genérico de error ahora trae la causa técnica (2026-10-13)

En el servidor, al subir una imagen nueva y marcarla como portada, aparecía solo «Ocurrió un error al procesar la solicitud» y la causa quedaba en un error_log al que no se tiene acceso. Con esto el mismo aviso agrega entre paréntesis la clase de error, el mensaje y el archivo:línea (p. ej. `PDOException: SQLSTATE[42S22] ... @MultimediaRepository.php:130`), para poder ver la causa exacta en la propia pantalla. Solo lo ven usuarios con permiso sobre esas APIs. Localmente el flujo completo (subir imagen, vincular, marcar portada, guardar) funciona; si el servidor no tiene la columna `pm_portada` (SQL de cambios sin ejecutar) marcar la portada no hace nada pero no falla.

- [x] portal-intranet/src/Controllers/PortalWeb/Contenido/MultimediaController.php
- [x] portal-intranet/src/Controllers/PortalWeb/Contenido/PublicacionController.php

### Multimedia: subir una imagen NUEVA fallaba en el servidor sin decir por qué (2026-10-13)

Síntoma (profe): en el servidor solo se pueden usar las imágenes que ya existen; al subir una nueva sale «Ocurrió un error al procesar la solicitud». En local la subida funciona, así que el fallo es de entorno. Se refuerza el paso de subida para que diga la causa o no falle por una dependencia opcional: (1) comprueba que `uploads/multimedia/` exista y tenga permiso de escritura y, si no, muestra «La carpeta de subidas no tiene permiso de escritura: uploads/multimedia/»; (2) el MIME ya no depende solo de `mime_content_type` (usa `finfo` y, si el servidor no tiene ninguna, confía en la extensión de la lista blanca); (3) el aviso genérico agrega la causa técnica (nota anterior). Se mantiene el rechazo de un archivo cuyo contenido no corresponde a su extensión (probado). Sin cambios de BD; Ctrl+F5 tras subirlos.

- [x] portal-intranet/src/Services/PortalWeb/Contenido/MultimediaService.php
- [x] portal-intranet/src/Services/PortalWeb/Contenido/MultimediaUploader.php

### Subidas: ya no dependen de la extensión fileinfo de PHP (el servidor pasó a PHP 8.4.26) (2026-10-13)

El volcado del servidor del 13/oct indica PHP 8.4.26 / MariaDB 10.11 y que la última imagen subida desde el intranet es la id 842 del 10/oct: desde ahí no entra ninguna imagen nueva. Al cambiar de versión de PHP en el hosting las extensiones se configuran por versión y `fileinfo` (`mime_content_type`/`finfo_open`) puede quedar desactivada: la subida fallaba con «Call to undefined function» dentro del aviso genérico. Ahora todas las subidas usan `MultimediaUploader::detectarMime()`: fileinfo si existe; si no, imágenes con `getimagesize` y PDF por su firma `%PDF-`. Con fileinfo ausente una imagen que no lo sea se rechaza; video/audio/Office confían en la extensión de la lista blanca. Probado con y sin fileinfo (`php -n`): acepta imagen y PDF reales, rechaza un texto renombrado a .jpg. Sin cambios de BD.

- [x] portal-intranet/src/Services/PortalWeb/Contenido/MultimediaUploader.php (se une a lo anterior)
- [x] portal-intranet/src/Services/PortalWeb/Configuracion/IdentidadVisualUploader.php (logos/favicon)
- [x] portal-intranet/src/Services/PortalWeb/Contenido/DocumentoInstitucionalService.php (PDF de documentos)
- [x] portal-intranet/src/Services/PortalWeb/Contenido/BolsaLaboralService.php (PDF de bolsa laboral)

### Intranet: un error fatal de PHP ahora muestra su causa en pantalla (2026-10-13)

`/agenda` responde HTTP 500 con cuerpo vacío en el servidor (PHP/8.2.34 confirmado por el header `X-Powered-By`) y en local, con el código del 4/oct y con el volcado del servidor del 13/oct, da 200 incluso con 8 MB de memoria; es decir, la causa depende del entorno del servidor y no se ve porque el error fatal queda solo en un error_log al que no se tiene acceso. `public/index.php` ahora registra un manejador de cierre: ante un error fatal (clase inexistente, memoria, tiempo máximo, etc.) y con sesión iniciada, en vez de la pantalla en blanco muestra «No se pudo cargar esta pantalla» con el mensaje técnico resumido (y, en las rutas /api/, el mismo aviso en JSON). Nunca se muestra a quien no tiene sesión. Probado simulando un error fatal en pantalla y en API. Sin cambios de BD.

- [x] portal-intranet/public/index.php (se une al cambio ya anotado arriba)

### Intranet sin las extensiones mbstring / fileinfo (el servidor cambió de versión de PHP) (2026-10-13)

Confirmado con la consola del navegador en el servidor (`X-Powered-By: PHP/8.2.34`): subir un archivo `.txt` responde 200 «Tipo de archivo no permitido», pero un `.png` responde 500 → falla en la detección del tipo (`mime_content_type`, extensión `fileinfo`). Además `AgendaController` usa `mb_strtolower` en cada carga de `/agenda`: sin la extensión `mbstring` esa pantalla termina en HTTP 500 en blanco (el mismo síntoma que se vio en Agenda). Las extensiones se activan por versión de PHP en cPanel, y al cambiar de versión pueden quedar desactivadas. Cambios para que el intranet no dependa de ellas:

- `fileinfo`: ver nota anterior (`MultimediaUploader::detectarMime`: fileinfo si existe; si no, `getimagesize` para imágenes y la firma `%PDF-`).
- `mbstring`: archivo nuevo `src/Support/mbstring_fallback.php` con `mb_strtolower`, `mb_strtoupper`, `mb_strlen`, `mb_substr`, `mb_convert_case` y las constantes `MB_CASE_*`, definidos SOLO si no existen (con la extensión instalada no hacen nada) y cargado desde `public/index.php`. Resultado idéntico a mbstring para español (probado con y sin la extensión).

Prueba de extremo a extremo con un PHP sin mbstring ni fileinfo (`php -n` + solo pdo_mysql/mysqli/openssl/curl/zip/gd): ingreso, Agenda (completa y por AJAX), Dashboard, Eventos, Multimedia, subir una imagen válida (OK) y subir un archivo falso (rechazado) funcionan. Extensiones que SÍ conviene tener activas en cPanel para esa versión: mbstring, fileinfo, gd, iconv, dom/xml, zip, curl, openssl, pdo_mysql, mysqli.

- [x] portal-intranet/src/Support/mbstring_fallback.php (ARCHIVO NUEVO)
- [x] portal-intranet/public/index.php (se une al cambio ya anotado arriba)
