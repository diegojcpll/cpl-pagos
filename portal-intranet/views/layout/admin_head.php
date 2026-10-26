<?php
$pageTitle = $pageTitle ?? 'Panel Admin';
$basePath = $basePath ?? '/portal_cpl_1';
$currentSection = $currentSection ?? '';
$currentSubsection = $currentSubsection ?? '';

// Constantes que normalmente define public/index.php; se definen aquí también
// para que las páginas antiguas (que aún no pasan por el front controller)
// puedan usar este mismo layout.
defined('PORTAL_INTRANET_ROOT') || define('PORTAL_INTRANET_ROOT', dirname(__DIR__, 2));
defined('PROJECT_ROOT') || define('PROJECT_ROOT', dirname(__DIR__, 3));
defined('VIEWS_PATH') || define('VIEWS_PATH', PORTAL_INTRANET_ROOT . '/views');

// e(), assetVersion(), adminAsset(), asset(), url()
require_once PORTAL_INTRANET_ROOT . '/src/Support/helpers.php';

$projectRoot = PROJECT_ROOT;

$cssBase = [
    '/assets/css/global.css',
    '/assets/css/components.css',
    '/assets/css/shared/admin.css',
    '/assets/css/shared/custom-select.css',
];

$cssSectionMap = [
    'dashboard'      => '/assets/css/shared/dashboard.css',
    'colegiatura_dashboard' => '/assets/css/shared/dashboard.css',
    'eventos_dashboard' => '/assets/css/shared/dashboard.css',
    'pagos_dashboard' => '/assets/css/shared/dashboard.css',
    // mantenimientos.css se agrega solo por .maintenance-header/
    // .maintenance-header__content -- para que el título y el breadcrumb
    // de Agenda usen la misma tipografía que el resto del panel (mismo
    // criterio que Comisiones/Documentos/Multimedia/Tickets/etc.).
    'agenda' => ['/assets/css/portalWeb/contenido/agenda.css', '/assets/css/shared/mantenimientos.css'],
    // mantenimientos.css: los botones Cancelar/Aceptar del formulario y del modal de
    // eliminar usan maintenance-secondary-button / maintenance-primary-button (estándar).
    'bolsa_laboral'  => ['/assets/css/portalWeb/contenido/bolsa_laboral.css', '/assets/css/shared/mantenimientos.css'],
    // tramites.php se convirtió por completo a maintenance-* (mismo
    // criterio que mesa_partes.php/tickets.php). El tramites.css viejo
    // NO se toca ni se elimina — tipo_tramites.php lo sigue necesitando
    // completo (confirmado por grep: comparte .tramites-page/
    // .tramite-chip/.modal-backdrop/etc. con la arquitectura original).
    'tramites'       => ['/assets/css/administracion/tramites_admin.css', '/assets/css/shared/mantenimientos.css'],

    // 'importante' => assets/css/importante.css (1815 líneas: .action-modal,
    // .agenda-calendar__*, una copia vieja de .tramite-stat-card) se
    // eliminó del repositorio: ninguna página asignaba $currentSection ni
    // $currentSubsection = 'importante', así que esta entrada nunca se
    // disparaba. Confirmado además que .action-modal y .agenda-calendar__*
    // no tienen ningún consumidor en portal-intranet/ ni en assets/js/
    // (agenda.php usa la clase distinta .agenda-calendar-card, real, de
    // agenda.css). Código muerto sin conexión a ninguna vista.

    // tipo_tramites.php se convirtió por completo a maintenance-* (mismo
    // criterio que categorias.php/tramites.php). tramites.css y
    // tipo_tramites.css quedaron sin ningún otro consumidor (confirmado
    // por grep) y se eliminaron del repositorio.
    'tipo_tramites'  => ['/assets/css/shared/mantenimientos.css', '/assets/css/administracion/gestion_operativa/tipo_tramites.css'],

    // Asignar permisos (views/portalWeb/configuracion/permisos.php): la matriz
    // cargo x módulo es exclusiva de esta página; el encabezado, filtros, tabla,
    // chips y modal vienen de mantenimientos.css, como el resto de páginas.
    'gestion_permisos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/configuracion/permisos.css'],

    //mantenimiento de gestión de colegiado
    'categorias' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/shared/categorias.css'],

    // También reutiliza el bloque de columnas de categorias.php (misma
    // forma de 5 columnas: ID/Nombre/Abreviatura/Estado/Acciones).
    'estado_civil' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/shared/categorias.css'],

    'datos_generales_colegio' =>
    '/assets/css/shared/mantenimientos.css',

    'miembros_vitalicios' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/miembrosVitalicios/miembros_vitalicios.css'],

    'renuncias_orden' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/traslados/traslados_adscripcion.css', '/assets/css/colegiatura/colegiado/renuncias/renuncias_orden.css'],

    'exoneraciones_cuotas' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/traslados/traslados_adscripcion.css', '/assets/css/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas.css'],

    'reportes_colegiado' =>
    '/assets/css/shared/mantenimientos.css',

    'reportes_colegiatura' =>
    '/assets/css/shared/mantenimientos.css',

    'sanciones' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/sanciones/sanciones.css'],

    'config_constancias' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/administrar/config_constancias.css'],

    'establecer_requisitos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/requisitos/establecer_requisitos.css'],

    'ver_requisitos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/requisitos/ver_requisitos.css'],

    'expediente' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/expedienteColegiado/expediente.css'],

    'incorporar_colegiados' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/incorporar/incorporar_colegiados.css'],

    'trazabilidad_expedientes' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/incorporar/trazabilidad_expedientes.css'],

    'traslados_adscripcion' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/traslados/traslados_adscripcion.css'],

    'generar_constancias' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/constancias/generar_constancias.css'],

    'estados_habilitacion' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/administrar/estados_habilitacion.css'],

    'grados_academicos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/grados_academicos.css'],

    'situaciones_laborales' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/situaciones_laborales.css'],

    'informacion_laboral' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/informacionColegiado/informacion_laboral.css'],

    'mantenimientos' =>
    '/assets/css/shared/mantenimientos.css',

    'datos_generales' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/informacionColegiado/datos_generales.css'],

    // Tabla propia de 6 columnas (ID/Colegio/Red social/Enlace/Estado/
    // Acciones) -- no coincide con ninguna forma existente.
    'cdl_redes_sociales' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/cdl_redes_sociales.css'],

    'familiar' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/informacionColegiado/familiar.css'],

    'vinculo_familiar' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/vinculo_familiar.css'],

    'nacionalidades' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/administrar/nacionalidades.css'],

    'centros_estudio' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/informacionColegiado/centros_estudio.css'],

    'centro_laboral' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/centro_laboral.css'],

    'formaciones_profesionales' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/informacionColegiado/formaciones_profesionales.css'],

    'requisitos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiatura/administrar/requisitos.css'],

    //mantenimientos de colegiatura, eventos y Pagos (mismo patrón de listado)
    'ubigeo' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/ubigeo.css'],

    // Reutiliza el mismo bloque de columnas que categorias.php (5
    // columnas: ID/Nombre/Abreviatura/Estado/Acciones, misma forma exacta).
    'aseguradora' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/shared/categorias.css'],

    // Reutiliza el mismo bloque de columnas que categorias.php (5
    // columnas: ID/Nombre/Tipo/Estado/Acciones, misma forma exacta).
    'tipo_evento' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/shared/categorias.css', '/assets/css/eventos/administrar/tipo_evento.css'],

    'regiones' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/regiones.css'],

    // Tabla propia de 6 columnas (ID/Nombre/Abreviatura/Uso/Estado/Acciones)
    // -- no coincide con ninguna forma existente.
    'redes_sociales' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/colegiatura/colegiado/administrar/redes_sociales.css'],

    // Tabla propia de 7 columnas (ID/Nombre/Tipo/Fecha inicio/Fecha fin/
    // Estado/Acciones) -- no coincide con ninguna forma existente.
    'curso_evento' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/eventos/curso_evento.css'],

    // Tabla propia de 7 columnas (ID/Persona/Curso o evento/Costo/Fecha/
    // Estado/Acciones) -- no coincide con ninguna forma existente.
    'inscripcion' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/inscripcion.css'],

    'asistencias_evento' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/asamblea/asamblea-comun.css', '/assets/css/eventos/asamblea/asistencias_asamblea.css', '/assets/css/eventos/asistencias_evento.css'],

    'convocatoria_asamblea' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/asamblea/asamblea-comun.css', '/assets/css/eventos/asamblea/convocatoria_asamblea.css'],

    'asistencias_asamblea' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/asamblea/asamblea-comun.css', '/assets/css/eventos/asamblea/asistencias_asamblea.css'],

    'convocatoria_ceremonia' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/asamblea/asamblea-comun.css', '/assets/css/eventos/asamblea/convocatoria_asamblea.css'],

    'asistencias_ceremonia' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/eventos/asamblea/asamblea-comun.css', '/assets/css/eventos/asamblea/asistencias_asamblea.css'],

    'persona' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/personas.css'],

    'cliente' =>
    '/assets/css/shared/mantenimientos.css',

    'colegiado_pago' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css'],

    // Pagos > Colegiado: registrar deuda/pago, comprobantes, moras y multas y cierre de caja
    // comparten las tablas de colegiado_pago.css; las demás traen su propio CSS.
    'registrar_deuda' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css', '/assets/css/pagos/colegiado/pagos_deudores.css'],

    'registrar_pago' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css', '/assets/css/pagos/colegiado/pagos_deudores.css'],

    'aprobacion_deudas' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css', '/assets/css/pagos/colegiado/pagos_deudores.css'],

    'comprobante_pago' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css', '/assets/css/pagos/colegiado/pagos_deudores.css'],

    'moras_multas' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css'],

    'cierre_caja' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/colegiado_pago.css'],

    'anulaciones_pagos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/anulaciones.css'],

    'cuotas_anio' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/cuotas_anio.css'],

    'recalcular_habilitacion' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/recalcular_habilitacion.css'],

    'gestionar_pagos_eventos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/eventos/gestionar_pagos_eventos.css'],

    'concepto_cobro' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/conceptos_cobro.css'],

    'parametros_economicos' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/parametros_economicos.css'],

    'reportes_graficos_1' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_2' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_3' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_4' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_5' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_6' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_7' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_8' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'reportes_graficos_9' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/reportes_graficos.css'],

    'cuotas_extraordinarias' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/cuotas_extraordinarias.css'],

    'informe_economico' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/colegiado/informe_economico.css'],

    'forma_pago' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/formas_pago.css'],

    'tipo_comprobante_pago' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/tipos_comprobante.css'],

    'tipo_documento_identidad' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/administrar/tipos_documento_identidad.css'],

    'trabajador' =>
    ['/assets/css/shared/mantenimientos.css', '/assets/css/pagos/trabajadores.css'],

    'inicio_admin' =>
    '/assets/css/shared/inicio-admin.css',

    // Comisiones ahora también reutiliza el sistema maintenance-* (mismo
    // pedido del docente: quedarse con categorias.php como plantilla base).
    // comisiones.css/comisiones_admin.css quedan solo con lo específico de
    // esta página (icono, funciones dinámicas).
    'comisiones' =>
    ['/assets/css/portalWeb/contenido/comisiones.css', '/assets/css/administracion/gestion_contenido/comisiones_admin.css', '/assets/css/shared/mantenimientos.css', '/assets/css/administracion/gestion_contenido/comisiones_tabla.css'],

    // Documentos ahora reutiliza el sistema de tabla/paginación/modales
    // "maintenance-*" (mismo pedido del docente: quedarse con categorias.php
    // como plantilla base) — documentos.css queda solo con lo específico
    // de esta página (zona de subida de PDF, chips de categoría, etc.).
    'documentos' =>
    ['/assets/css/portalWeb/contenido/documentos.css', '/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/contenido/documentos_tabla.css'],

    // Multimedia (biblioteca de solo lectura) también reutiliza el sistema
    // maintenance-* — su CSS/JS vivían enteros dentro del .php; ahora
    // multimedia_admin.css queda solo con lo específico de esta página
    // (vista lista/tarjetas, chips de etiqueta, selección múltiple).
    'multimedia' =>
    ['/assets/css/portalWeb/contenido/multimedia_admin.css', '/assets/css/shared/mantenimientos.css'],

    // Publicaciones también reutiliza el sistema maintenance-* (mismo pedido
    // del docente: quedarse con categorias.php como plantilla base).
    // public.css queda con lo que aún comparte con nueva_publicacion.php
    // (cselect, modal-overlay); publicaciones_admin.css tiene solo lo
    // específico de esta página (chip de tipo, avatar, barra de selección).
    'publicaciones' =>
    ['/assets/css/portalWeb/contenido/public.css', '/assets/css/portalWeb/contenido/publicaciones_admin.css', '/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/contenido/publicaciones.css'],

    // Mesa de Partes también reutiliza el sistema maintenance-* (mismo
    // pedido del docente: quedarse con categorias.php como plantilla base).
    // El viejo mesa_partes.css (exclusivo de esta página, confirmado por
    // grep) se reemplazó por mesa_partes_admin.css, con solo lo específico
    // que sigue vivo: las 3 tarjetas de indicadores de arriba y el visor
    // de PDFs adjuntos.
    'mesa_partes' =>
    ['/assets/css/portalWeb/gestion_operativa/mesa_partes_admin.css', '/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/gestion_operativa/mesa_partes.css'],

    // Tickets también convertido al sistema maintenance-* (mismo pedido del
    // docente: categorias.php como plantilla base, ya extendido a
    // comisiones/documentos/publicaciones/multimedia/mesa_partes). El viejo
    // tickets.css se reemplazó por tickets_admin.css, con solo lo específico
    // que sigue vivo: las 6 tarjetas de indicadores de arriba.
    'gestion_tickets' =>
    ['/assets/css/portalWeb/gestion_operativa/tickets_admin.css', '/assets/css/shared/mantenimientos.css'],

    // El encabezado (breadcrumb > título > subtítulo) usaba clases
    // Tailwind sueltas en vez de .maintenance-header (mismo caso que
    // gestion_permisos) — se agrega mantenimientos.css solo para eso;
    // el resto de la página (pestañas, grids, modales) sigue siendo
    // exclusivo de Banners_AccesosRapidos.css.
    'accesos_rapidos' =>
    ['/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css', '/assets/css/shared/mantenimientos.css'],

    // Mismo caso que gestion_permisos/accesos_rapidos: el encabezado
    // tenía sus propias clases (.pi-page-header*) con tamaño/espaciado
    // parecido pero no idéntico a .maintenance-header — se agrega
    // mantenimientos.css solo para eso.
    // Ahora «Página de inicio» es la pantalla con pestañas (Banners, Accesos rápidos,
    // Reconocimientos y Convenios): usa los estilos de banners_accesos_rapidos.css.
    'pagina_inicio' =>
    ['/assets/css/portalWeb/configuracion/banners_accesos_rapidos.css', '/assets/css/shared/mantenimientos.css'],

    // Mismo caso que gestion_permisos/accesos_rapidos/pagina_inicio: el
    // encabezado usaba clases Tailwind sueltas en vez de
    // .maintenance-header — se agrega mantenimientos.css solo para eso.
    'identidad_visual' =>
    ['/assets/css/administracion/sistema_seguridad/identidad_visual.css', '/assets/css/shared/mantenimientos.css'],

    // Ambiente.php: la tabla (buscador, filtro, listado y paginación) ya
    // usa el sistema maintenance-* de mantenimientos.css, igual que
    // categorias.php. usuarios.css y Ambiente.css se mantienen porque los
    // 2 modales (Nuevo/Editar Ambiente) y el toast de esta página siguen
    // siendo su propia implementación (.Ambiente-modal, .Ambiente-toast,
    // .chip-estado), sin convertir todavía.
    'ambientes' =>
    ['/assets/css/administracion/usuarios.css', '/assets/css/portalWeb/configuracion/ambiente.css', '/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/configuracion/ambientes.css'],

    // Roles.php (Gestión de Cargos) solo agrega mantenimientos.css por
    // .maintenance-header -- el resto de la página (panel de cargos, tabla
    // de personal, modales) sigue siendo su propia implementación en
    // Tailwind, no convertida al sistema maintenance-* todavía.
    'gestion_cargos' =>
    ['/assets/css/portalWeb/configuracion/gestion_cargos.css', '/assets/css/shared/mantenimientos.css'],

    // etiquetas.php usa contenido.js (modal-overlay, toggle-label/dot, eti-dropdown)
    // pero nunca cargaba su hoja de estilos — causa real de varios "bugs" que
    // se venían parchando con estilos inline. Ver AUDITORIA_INTRANET.md.
    // mantenimientos.css se agrega solo por .maintenance-header (mismo caso
    // que gestion_cargos) -- el resto de la página (tabla, buscador, modales)
    // sigue siendo su propia implementación, no convertida al sistema
    // maintenance-* todavía.
    'etiquetas' =>
    ['/assets/css/portalWeb/configuracion/contenido.css', '/assets/css/portalWeb/configuracion/etiquetas.css', '/assets/css/shared/mantenimientos.css', '/assets/css/portalWeb/configuracion/etiquetas_tabla.css'],

    // Usuarios.php se convierte a la arquitectura maintenance-* (mismo
    // patrón que categorias.php: encabezado, filtros, tabla, paginación y
    // los 4 modales). usuarios.css se mantiene porque sigue siendo
    // realmente compartido -- confirmado por grep: Ambiente.php reutiliza
    // .input-principal/.select-principal de aquí para su propio modal, y
    // esta página conserva sus tarjetas resumen (.usuarios-stats) y su
    // sistema de toasts, que no forman parte del patrón base.
    'gestion_usuarios' =>
    ['/assets/css/administracion/usuarios.css', '/assets/css/shared/mantenimientos.css', '/assets/css/administracion/sistema_seguridad/usuarios_tabla.css', '/assets/css/administracion/sistema_seguridad/usuario_vigencia.css'],
    // ^ Rutas relativas iguales a antes (portal-intranet/public/assets/...);
    // adminAsset() ya las resuelve ahí primero, no hace falta tocarlas.
];

$cssFiles = $cssBase;

/* usa primero subsection si existe, si no section */
$cssKey = $currentSubsection !== '' ? $currentSubsection : $currentSection;

if (isset($cssSectionMap[$cssKey])) {
    /* Admite un solo archivo (string) o varios (array) por sección */
    $seccionCss = $cssSectionMap[$cssKey];
    $cssFiles = array_merge($cssFiles, (array) $seccionCss);
}

$moduleIconMap = [
    'dashboard'                 => 'fa-table-cells-large',
    'colegiatura_dashboard'     => 'fa-chart-line',
    'eventos_dashboard'         => 'fa-chart-pie',
    'pagos_dashboard'           => 'fa-money-bill-trend-up',
    'agenda'                    => 'fa-calendar-days',
    'bolsa_laboral'             => 'fa-briefcase',
    'comisiones'                => 'fa-rectangle-list',
    'documentos'                => 'fa-folder',
    'publicaciones'             => 'fa-newspaper',
    'multimedia'                => 'fa-image',
    'mesa_partes'               => 'fa-inbox',
    'gestion_tickets'           => 'fa-ticket',
    'tramites'                  => 'fa-file-signature',
    'accesos_rapidos'           => 'fa-images',
    'pagina_inicio'             => 'fa-house',
    'identidad_visual'          => 'fa-palette',
    'ambientes'                 => 'fa-building',
    'gestion_cargos'            => 'fa-user-tag',
    'etiquetas'                 => 'fa-tags',
    'tipo_tramites'             => 'fa-list-check',
    'gestion_permisos'          => 'fa-key',
    'gestion_usuarios'          => 'fa-users',
    'categorias'                => 'fa-tags',
    'estado_civil'              => 'fa-people-arrows',
    'datos_generales_colegio'   => 'fa-landmark',
    'miembros_vitalicios'       => 'fa-user-clock',
    'exoneraciones_cuotas'      => 'fa-hand-holding-dollar',
    'renuncias_orden'           => 'fa-person-walking-arrow-right',
    'reportes_colegiado'        => 'fa-chart-column',
    'reportes_colegiatura'      => 'fa-chart-column',
    'sanciones'                 => 'fa-gavel',
    'config_constancias'        => 'fa-file-signature',
    'establecer_requisitos'     => 'fa-square-check',
    'ver_requisitos'            => 'fa-eye',
    'expediente'                => 'fa-folder-open',
    'incorporar_colegiados'     => 'fa-user-plus',
    'trazabilidad_expedientes'  => 'fa-timeline',
    'traslados_adscripcion'     => 'fa-right-left',
    'generar_constancias'       => 'fa-file-invoice',
    'datos_generales'           => 'fa-user',
    'familiar'                  => 'fa-people-roof',
    'vinculo_familiar'          => 'fa-link',
    'estados_habilitacion'      => 'fa-id-card',
    'grados_academicos'         => 'fa-graduation-cap',
    'situaciones_laborales'     => 'fa-briefcase',
    'informacion_laboral'       => 'fa-building',
    'centros_estudio'           => 'fa-school',
    'centro_laboral'            => 'fa-building',
    'formaciones_profesionales' => 'fa-book',
    'nacionalidades'            => 'fa-flag',
    'requisitos'                => 'fa-clipboard-check',

    // Colegiatura / eventos / Pagos (mismo ícono que ya usa admin_menu.php)
    'ubigeo'                   => 'fa-location-dot',
    'aseguradora'              => 'fa-shield-halved',
    'redes_sociales'           => 'fa-share-nodes',
    'cdl_redes_sociales'       => 'fa-link',
    'tipo_evento'              => 'fa-list',
    'curso_evento'             => 'fa-calendar-check',
    'inscripcion'              => 'fa-user-plus',
    'asistencias_evento'       => 'fa-clipboard-user',
    'convocatoria_asamblea'    => 'fa-bullhorn',
    'asistencias_asamblea'     => 'fa-clipboard-check',
    'convocatoria_ceremonia'   => 'fa-award',
    'asistencias_ceremonia'    => 'fa-clipboard-check',
    'regiones'                 => 'fa-map-location-dot',
    'persona'                  => 'fa-user',
    'cliente'                  => 'fa-user-tie',
    'colegiado_pago'           => 'fa-address-card',
    'registrar_deuda'          => 'fa-file-circle-plus',
    'aprobacion_deudas'        => 'fa-file-circle-check',
    'registrar_pago'           => 'fa-cash-register',
    'comprobante_pago'         => 'fa-file-invoice',
    'anulaciones_pagos'        => 'fa-rotate-left',
    'cuotas_anio'              => 'fa-layer-group',
    'moras_multas'             => 'fa-gavel',
    'recalcular_habilitacion'  => 'fa-user-shield',
    'cierre_caja'              => 'fa-vault',
    'gestionar_pagos_eventos'  => 'fa-calendar-days',
    'concepto_cobro'           => 'fa-file-invoice-dollar',
    'parametros_economicos'    => 'fa-sliders',
    'reportes_graficos_1'      => 'fa-cash-register',
    'reportes_graficos_2'      => 'fa-chart-pie',
    'reportes_graficos_3'      => 'fa-chart-column',
    'reportes_graficos_4'      => 'fa-hourglass-half',
    'reportes_graficos_5'      => 'fa-user-shield',
    'reportes_graficos_6'      => 'fa-file-invoice',
    'reportes_graficos_7'      => 'fa-scale-balanced',
    'reportes_graficos_8'      => 'fa-calendar-days',
    'reportes_graficos_9'      => 'fa-gavel',
    'informe_economico'        => 'fa-scale-balanced',
    'cuotas_extraordinarias'   => 'fa-hand-holding-dollar',
    'forma_pago'               => 'fa-credit-card',
    'tipo_comprobante_pago'    => 'fa-receipt',
    'tipo_documento_identidad' => 'fa-id-badge',
    'trabajador'               => 'fa-user-tie',
];

$moduleIcon = $moduleIconMap[$cssKey] ?? 'fa-table-list';

$faviconPath = '';
$dbFile = PROJECT_ROOT . '/core/db.php';
if (!class_exists('DB') && file_exists($dbFile)) {
    require_once $dbFile;
}
if (class_exists('DB')) {
    try {
        $pdo = DB::connect();
        $stmtFavicon = $pdo->query("SELECT cdl_favicon FROM CDL_DATOS_GENERALES LIMIT 1");
        $faviconData = $stmtFavicon->fetch(PDO::FETCH_ASSOC);
        if (!empty($faviconData['cdl_favicon'])) {
            // cdl_favicon vive en la carpeta compartida (assets/uploads/logos/...),
            // no dentro de portal-intranet/ -- necesita MAIN_SITE_URL, igual que
            // el logo institucional en admin_topbar.php (no $basePath/INTRANET_BASE).
            $faviconPath = rtrim(MAIN_SITE_URL, '/') . '/' . ltrim($faviconData['cdl_favicon'], '/');
        }
    } catch (Throwable $e) {
        // Ignorar fallos de favicon
    }
}
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <!-- <script src="/assets/tw.js"></script> -->

    <?php foreach ($cssFiles as $css): ?>
        <?php [$cssUrl, $cssFile] = adminAsset($css, $basePath, BASE_PATH, $projectRoot); ?>
        <link rel="stylesheet" href="<?php echo $cssUrl; ?>?v=<?php echo assetVersion($cssFile); ?>">
    <?php endforeach; ?>

    <?php if (!empty($faviconPath)): ?>
        <link rel="icon" href="<?php echo htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>

    <script>
        // Hacer basePath disponible para scripts globales
        window.basePath = '<?php echo $basePath; ?>';
        window.__BASE_PATH = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES); ?>;
        // Raiz real del proyecto (no la de portal-intranet/) -- la necesitan
        // los pocos casos que arman URLs hacia recursos que viven FUERA de
        // portal-intranet/, como uploads/multimedia/ (ver _getAbsoluteImageUrl
        // en nueva_publicacion_api.js).
        window.__GLOBAL_BASE_PATH = <?php echo json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES); ?>;
        // Para mostrar archivos subidos (banners, íconos de comisiones,
        // adjuntos de trámites/tickets, etc.) que se guardan en
        // uploads/ de la raíz COMPARTIDA, no dentro de portal-intranet/ --
        // ver MAIN_SITE_URL en config/basePath.php.
        window.__MAIN_SITE_URL = <?php echo json_encode(MAIN_SITE_URL, JSON_UNESCAPED_SLASHES); ?>;
        // Una ruta guardada puede traer ya el prefijo del sitio (p. ej. /CPL_PRUEBA/uploads/... en local):
        // al anteponer __MAIN_SITE_URL quedaba duplicado (/CPL_PRUEBA/CPL_PRUEBA/...). Este helper
        // quita ese prefijo; en el servidor (sitio en la raíz) no hace nada.
        window.cplRutaMedia = function (ruta) {
            var r = String(ruta == null ? '' : ruta);
            if (!r || /^(https?:)?\/\//i.test(r) || /^(data|blob):/i.test(r)) { return r; }
            var p = '';
            try { p = new URL(window.__MAIN_SITE_URL || '', window.location.href).pathname.replace(/\/+$/, ''); } catch (e) {}
            if (p && (r === p || r.indexOf(p + '/') === 0)) { r = r.slice(p.length); }
            return r;
        };
        window.__ADMIN_USER_ID = <?php echo json_encode($_SESSION['user']['id'] ?? null); ?>;
    </script>

    <!-- JS compartido, en este orden: utils (escaparHtml, etc.) antes que el
         JS de cada módulo; permisos y pestañas de sesión; y custom-select
         (reemplaza visualmente cualquier <select data-cs-select> con el
         color institucional, ver css/shared/custom-select.css). -->
    <?php foreach (['utils', 'permissions-monitor', 'admin-session-tabs', 'custom-select'] as $sharedJs): ?>
        <?php [$jsUrl, $jsFile] = adminAsset('/assets/js/shared/' . $sharedJs . '.js', $basePath, BASE_PATH, $projectRoot); ?>
        <script src="<?php echo $jsUrl; ?>?v=<?php echo assetVersion($jsFile); ?>"></script>
    <?php endforeach; ?>
</head>