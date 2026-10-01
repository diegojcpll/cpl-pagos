# Archivos pendientes de pasar al servidor del profe

Local de trabajo: D:\CPL_PRUEBA (Apache sirve el clon D:\xampp\htdocs\CPL_PRUEBA)

Cada vez que se modifique un archivo, se agrega aquí con su ruta completa
(relativa a la raíz del proyecto). Si un archivo YA está en la lista y se
vuelve a tocar más adelante, NO se duplica la entrada — se deja tal cual,
ya está marcado como pendiente.

Cuando Junior confirme que ya pasó un archivo al servidor, se puede tachar
o quitar de la lista.

## Pendientes (retroactivo — correcciones ya hechas en CPL_PRUEBA antes de crear esta libreta)

Algunas de estas Junior ya confirmó que el profe las aplicó (MAIN_SITE_URL
en el .env, el logo/ayuda de admin_topbar.php) — quedan listadas igual por
si acaso, se pueden tachar si ya están puestas:

- [ ] config/basePath.php
- [ ] portal-intranet/views/layout/admin_topbar.php
- [ ] portal-intranet/public/assets/img/logo-cpl.png
- [ ] portal-intranet/public/assets/img/ayuda_2.svg
- [ ] portal-intranet/views/layout/admin_head.php
- [ ] portal-intranet/public/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/comisiones.js
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tramites.js
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/tickets.js

## Pendientes (nuevos, desde que se creó esta libreta)

- [ ] portal-intranet/login_admin.php (logo del login, mismo arreglo que admin_topbar.php)
- [ ] portal-intranet/public/assets/js/shared/admin-ajax-nav.js (scroll corrido al navegar por el sidebar)
- [ ] portal-intranet/views/portalWeb/contenido/bolsa_laboral.php (faltaban fecha/destacado/link en la tarjeta + imagen rota)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/comisiones.js (faltaba la descripción/"Integrantes" debajo del título en la tabla)
- [ ] portal-intranet/public/assets/css/portalWeb/contenido/comisiones.css (estilos nuevos .category-name-title/.category-name-sub para lo de arriba)
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/documentos.js (icono del documento + icono globo/lápiz en el chip de Estado + filtro por chips)
- [ ] portal-intranet/public/assets/css/portalWeb/contenido/documentos.css (jerarquía de texto título/descripción/archivo + colores de los chips de categoría)
- [ ] portal-intranet/views/portalWeb/contenido/documentos.php (cambia los <select> de Categoría/Estado por los chips de colores del sistema viejo; buscador reubicado)
- [ ] portal-intranet/public/assets/css/portalWeb/contenido/multimedia_admin.css (la vista de tarjetas se mostraba mezclada debajo de la vista lista aunque estuviera "hidden")
- [ ] portal-intranet/public/assets/js/portalWeb/contenido/multimedia.js (imágenes rotas: faltaba MAIN_SITE_URL en las rutas, mismo caso que banners/comisiones/trámites/tickets)
- [ ] portal-intranet/public/assets/css/portalWeb/gestion_operativa/mesa_partes_admin.css (tarjetas de indicadores: fondo blanco + borde neutro + número/etiqueta en línea + sin anillo activo + grilla de 3 columnas, como el viejo)
- [ ] portal-intranet/views/portalWeb/gestionOperativa/mesa_partes.php (faltaba el combo "Tipo": Todos los tipos/Natural/Jurídica)
- [ ] portal-intranet/public/assets/js/portalWeb/gestion_operativa/mesa_partes.js (conecta el combo "Tipo" con el filtro que ya usaban las tarjetas; correo debajo del solicitante + "10 días hábiles" bajo la fecha)
- [ ] portal-intranet/public/assets/css/portalWeb/gestion_operativa/mesa_partes_admin.css (agrega también: estilos .mesa-user-cell/.mesa-fecha-cell)
- [ ] portal-intranet/public/assets/css/portalWeb/gestion_operativa/tickets_admin.css (tarjetas blancas + borde fino activo, como el viejo)
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tickets.php (quita las tarjetas Derivados y Rechazados; el filtro Estado y las acciones siguen igual)
- [ ] portal-intranet/views/portalWeb/gestionOperativa/tramites.php (quita la tarjeta "Total trámites" que no existe en el viejo; ahora "Pendientes" queda activa por defecto)
- [ ] portal-intranet/public/assets/css/administracion/tramites_admin.css (grilla de 5 columnas para las 5 tarjetas; quita el anillo rojo al seleccionar una tarjeta)
- [ ] portal-intranet/src/Repositories/PortalWeb/Configuracion/AmbienteRepository.php (bug real: tabla "Ambiente" -> "ambiente", causaba el 500 en el servidor)
- [ ] portal-intranet/src/Repositories/PortalWeb/Contenido/AgendaRepository.php (mismo bug de "Ambiente" -> "ambiente", quedaba silencioso)
- [ ] portal-intranet/views/layout/admin_head.php (favicon institucional usa MAIN_SITE_URL, ya no da 404)
- [ ] portal-intranet/public/assets/css/administracion/usuarios.css (quita @import de Google Fonts muerto/duplicado)
- [ ] portal-intranet/views/portalWeb/configuracion/identidad_visual.php (logo principal/oscuro, favicon y símbolos usan MAIN_SITE_URL, ya no dan 404)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/Administrar/EstadoCivilRepository.php (bug real: tabla ESTADO_CIVIL -> estado_civil, el que reportaste roto)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Administrar/ConfigConstanciaRepository.php (TIPO_TRAMITE -> tipo_tramite)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Constancias/GenerarConstanciaRepository.php (TIPO_TRAMITE -> tipo_tramite)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Incorporar/IncorporarColegiadoRepository.php (TRAMITE -> tramite)
- [ ] portal-intranet/src/Repositories/Colegiatura/DashboardRepository.php (TRAMITE -> tramite)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/MiembrosVitalicios/MiembroVitalicioRepository.php (persona/colegiado/categoria/deuda/concepto_cobro -> MAYÚSCULAS)
- [ ] portal-intranet/src/Repositories/PortalWeb/GestionOperativa/TicketRepository.php (persona -> PERSONA, posible causa real del 500 de Tickets de hace rato)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/ExpedienteColegiado/ExpedienteRepository.php (requisito_colegiado -> REQUISITO_COLEGIADO)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/RequisitoColegiadoRepository.php (requisito_colegiado -> REQUISITO_COLEGIADO)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiatura/Requisitos/VerRequisitosRepository.php (requisito_colegiado -> REQUISITO_COLEGIADO)
- [ ] portal-intranet/src/Repositories/Colegiatura/Colegiado/Administrar/VinculoFamiliarRepository.php (vinculo_familiar -> VINCULO_FAMILIAR)
- [ ] portal-intranet/src/Repositories/Eventos/Asamblea/AsambleaRepository.php (ASAMBLEA -> asamblea; requiere además correr migracion_asamblea.sql en el servidor, ver archivo enviado aparte)
- [ ] portal-intranet/src/Repositories/Eventos/Asamblea/AsistenciaAsambleaRepository.php (ASAMBLEA/ASISTENCIA_ASAMBLEA -> minúsculas, mismo caso)
- [ ] portal-intranet/src/Repositories/Eventos/DashboardRepository.php (ASAMBLEA -> asamblea)
- [ ] MIGRACIÓN DE BASE DE DATOS — YA CORRIDA en el servidor local (2026-10-01, versión final con paréntesis en el CHECK, confirmado por Junior que funcionó)

## Pendientes (nuevos, 2026-10-01 — laptop nueva)

- [ ] portal-intranet/public/assets/js/vendor/chart.umd.min.js (archivo NUEVO en el servidor: Chart.js 4.4.4, faltaba y daba 404, por eso los dashboards de Eventos, Colegiatura y Pagos no dibujaban los gráficos; los datos sí cargaban)
- [ ] .gitignore (solo del repo de GitHub, NO va al servidor: agrega `!**/assets/js/vendor/` porque `vendor/` ignoraba también assets/js/vendor)

## Pendientes (nuevos, 2026-10-01 — integración de portal-colegiado del compañero)

Todos con tablas viejas en MAYÚSCULAS donde aplica. Las páginas usan el diálogo propio (cpl_dialog.php), sin alert()/confirm() nativos.

- [ ] login.php (raíz: tras iniciar sesión redirige a /portal-colegiado/dashboard.php; antes iba a /dashboard.php y daba 404)
- [ ] portal-colegiado/404.php (el enlace "volver" va a /portal-colegiado/dashboard.php)
- [ ] portal-colegiado/dashboard.php (tarjeta "Mis pagos" + avisos clicables hacia su sección)
- [ ] portal-colegiado/partials/colegiado_head.php (scroll propio del menú lateral, sin scroll duplicado)
- [ ] portal-colegiado/partials/colegiado_menu.php (enlaces con /portal-colegiado/ + "Cursos y eventos" y "Mis pagos")
- [ ] portal-colegiado/partials/colegiado_sidebar.php (mismos enlaces + "Cursos y eventos" / "Mis pagos" + zona con scroll)
- [ ] portal-colegiado/partials/cpl_dialog.php (archivo NUEVO: diálogo de confirmación/alerta con la marca, reemplaza alert()/confirm())
- [ ] portal-colegiado/eventos/index.php (archivo NUEVO en el servidor: Cursos y eventos, inscripción propia; tablas DEUDA/CONCEPTO_COBRO en MAYÚSCULAS)
- [ ] portal-colegiado/pagos/index.php (archivo NUEVO en el servidor: Mis pagos; DEUDA/PAGO/DETALLE_PAGO/FORMA_DE_PAGO/etc. en MAYÚSCULAS; la carpeta debe llamarse "pagos" en minúscula)
- [ ] portal-colegiado/tramites/index.php (editar/eliminar trámite propio + diálogos de marca)

## Pendientes (nuevos, 2026-10-01 — "Reportar pago" del compañero)

Los archivos de portal-colegiado/ (dashboard, pagos, tramites) y login.php ya están listados arriba; se actualizaron con lo nuevo, no se duplican.

- [ ] core/funciones.php (guarda el "último ingreso anterior" al iniciar sesión; lo usa el dashboard nuevo)
- [ ] migracion_reporte_pagos.sql — MIGRACIÓN DE BD, correr ANTES de subir los archivos: tramite.deu_id + tramite.fp_codigo + índice, tipo de trámite "Reporte de pago" y aviso_intranet.per_id. Es repetible (IF NOT EXISTS). Sin ella: "Reportar pago" da error 500 y el dashboard no muestra los avisos.
- Zip entregado: portal_colegiado_para_servidor.zip (carpeta portal-colegiado/ completa sin error_log + login.php + core/funciones.php + el .sql)
