<?php
$pageTitle = $pageTitle ?? 'Panel Admin';
$basePath = $basePath ?? '/portal_cpl_1';
$currentSection = $currentSection ?? '';
$currentSubsection = $currentSubsection ?? '';

$projectRoot = dirname(__DIR__, 2);

function assetVersion(string $absolutePath): int
{
    return is_file($absolutePath) ? filemtime($absolutePath) : time();
}

$cssBase = [
    '/assets/css/global.css',
    '/assets/css/components.css',
    '/assets/css/admin.css',
    '/assets/css/custom-select.css',
];

$cssSectionMap = [
    'dashboard'      => '/assets/css/dashboard.css',
    'colegiatura_dashboard' => '/assets/css/dashboard.css',
    'eventos_dashboard' => '/assets/css/dashboard.css',
    'agenda'         => '/assets/css/agenda.css',
    'bolsa_laboral'  => '/assets/css/bolsa_laboral.css',
    // tramites.php se convirtió por completo a maintenance-* (mismo
    // criterio que mesa_partes.php/tickets.php). El tramites.css viejo
    // NO se toca ni se elimina — tipo_tramites.php lo sigue necesitando
    // completo (confirmado por grep: comparte .tramites-page/
    // .tramite-chip/.modal-backdrop/etc. con la arquitectura original).
    'tramites'       => ['/assets/css/tramites_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css'],
    'importante'     => '/assets/css/importante.css',

    // tipo_tramites.php se convirtió por completo a maintenance-* (mismo
    // criterio que categorias.php/tramites.php). tramites.css y
    // tipo_tramites.css quedaron sin ningún otro consumidor (confirmado
    // por grep) y se eliminaron del repositorio.
    'tipo_tramites'  => ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/tipo_tramites.css'],

    // Permisos.php solo usaba gestion_permisos.css (su matriz de roles x
    // permisos, que sigue siendo exclusiva de esta página) — el
    // encabezado (breadcrumb > título > subtítulo > botón) nunca cargó
    // mantenimientos.css, por eso no compartía el mismo tamaño/espaciado
    // de .maintenance-header que el resto de páginas ya convertidas.
    'gestion_permisos' =>
    ['/assets/css/gestion_permisos.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    //mantenimiento de gestión de colegiado
    'categorias' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/categorias.css'],

    // También reutiliza el bloque de columnas de categorias.php (misma
    // forma de 5 columnas: ID/Nombre/Abreviatura/Estado/Acciones).
    'estado_civil' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/categorias.css'],

    'datos_generales_colegio' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'miembros_vitalicios' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/miembros_vitalicios.css'],

    'reportes_colegiado' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'reportes_colegiatura' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'reportes_pagos_colegiado' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'reportes_pagos_eventos' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'sanciones' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/sanciones.css'],

    'config_constancias' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/config_constancias.css'],

    'establecer_requisitos' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/establecer_requisitos.css'],

    'ver_requisitos' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/ver_requisitos.css'],

    'expediente' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/expediente.css'],

    'incorporar_colegiados' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/incorporar_colegiados.css'],

    'generar_constancias' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/generar_constancias.css'],

    'estados_habilitacion' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/estados_habilitacion.css'],

    'grados_academicos' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/grados_academicos.css'],

    'situaciones_laborales' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/situaciones_laborales.css'],

    'informacion_laboral' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/informacion_laboral.css'],

    'mantenimientos' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'datos_generales' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/datos_generales.css'],

    // Tabla propia de 6 columnas (ID/Colegio/Red social/Enlace/Estado/
    // Acciones) -- no coincide con ninguna forma existente.
    'cdl_redes_sociales' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/cdl_redes_sociales.css'],

    'familiar' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/familiar.css'],

    'vinculo_familiar' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/vinculo_familiar.css'],

    'nacionalidades' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/nacionalidades.css'],

    'centros_estudio' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/centros_estudio.css'],

    'centro_laboral' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/centro_laboral.css'],

    'formaciones_profesionales' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/formaciones_profesionales.css'],

    'requisitos' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/requisitos.css'],

    //mantenimientos de colegiatura, eventos y pagos (mismo patrón de listado)
    'ubigeo' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/ubigeo.css'],

    // Reutiliza el mismo bloque de columnas que categorias.php (5
    // columnas: ID/Nombre/Abreviatura/Estado/Acciones, misma forma exacta).
    'aseguradora' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/categorias.css'],

    // Reutiliza el mismo bloque de columnas que categorias.php (5
    // columnas: ID/Nombre/Tipo/Estado/Acciones, misma forma exacta).
    'tipo_evento' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/categorias.css'],

    'regiones' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/regiones.css'],

    // Tabla propia de 6 columnas (ID/Nombre/Abreviatura/Uso/Estado/Acciones)
    // -- no coincide con ninguna forma existente.
    'redes_sociales' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/redes_sociales.css'],

    // Tabla propia de 7 columnas (ID/Nombre/Tipo/Fecha inicio/Fecha fin/
    // Estado/Acciones) -- no coincide con ninguna forma existente.
    'curso_evento' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/curso_evento.css'],

    // Tabla propia de 7 columnas (ID/Persona/Curso o evento/Costo/Fecha/
    // Estado/Acciones) -- no coincide con ninguna forma existente.
    'inscripcion' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/inscripcion.css'],

    'convocatoria_asamblea' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/convocatoria_asamblea.css'],

    'asistencias_asamblea' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/asistencias_asamblea.css'],

    'persona' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/personas.css'],

    'cliente' =>
    '/assets/css/gestion_colegiado/mantenimientos.css',

    'colegiado_pago' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/colegiado_pago.css'],

    'gestionar_pagos_eventos' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/gestionar_pagos_eventos.css'],

    'concepto_cobro' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/conceptos_cobro.css'],

    'forma_pago' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/formas_pago.css'],

    'tipo_comprobante_pago' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/tipos_comprobante.css'],

    'tipo_documento_identidad' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/tipos_documento_identidad.css'],

    'trabajador' =>
    ['/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/trabajadores.css'],

    'inicio_admin' =>
    '/assets/css/inicio-admin.css',

    // Comisiones ahora también reutiliza el sistema maintenance-* (mismo
    // pedido del docente: quedarse con categorias.php como plantilla base).
    // comisiones.css/comisiones_admin.css quedan solo con lo específico de
    // esta página (icono, funciones dinámicas).
    'comisiones' =>
    ['/assets/css/comisiones.css', '/assets/css/comisiones_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/comisiones.css'],

    // Documentos ahora reutiliza el sistema de tabla/paginación/modales
    // "maintenance-*" (mismo pedido del docente: quedarse con categorias.php
    // como plantilla base) — documentos.css queda solo con lo específico
    // de esta página (zona de subida de PDF, chips de categoría, etc.).
    'documentos' =>
    ['/assets/css/documentos.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/documentos.css'],

    // Multimedia (biblioteca de solo lectura) también reutiliza el sistema
    // maintenance-* — su CSS/JS vivían enteros dentro del .php; ahora
    // multimedia_admin.css queda solo con lo específico de esta página
    // (vista lista/tarjetas, chips de etiqueta, selección múltiple).
    'multimedia' =>
    ['/assets/css/multimedia_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // Publicaciones también reutiliza el sistema maintenance-* (mismo pedido
    // del docente: quedarse con categorias.php como plantilla base).
    // public.css queda con lo que aún comparte con nueva_publicacion.php
    // (cselect, modal-overlay); publicaciones_admin.css tiene solo lo
    // específico de esta página (chip de tipo, avatar, barra de selección).
    'publicaciones' =>
    ['/assets/css/public.css', '/assets/css/publicaciones_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/publicaciones.css'],

    // Mesa de Partes también reutiliza el sistema maintenance-* (mismo
    // pedido del docente: quedarse con categorias.php como plantilla base).
    // El viejo mesa_partes.css (exclusivo de esta página, confirmado por
    // grep) se reemplazó por mesa_partes_admin.css, con solo lo específico
    // que sigue vivo: las 3 tarjetas de indicadores de arriba y el visor
    // de PDFs adjuntos.
    'mesa_partes' =>
    ['/assets/css/mesa_partes_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/mesa_partes.css'],

    // Tickets también convertido al sistema maintenance-* (mismo pedido del
    // docente: categorias.php como plantilla base, ya extendido a
    // comisiones/documentos/publicaciones/multimedia/mesa_partes). El viejo
    // tickets.css se reemplazó por tickets_admin.css, con solo lo específico
    // que sigue vivo: las 6 tarjetas de indicadores de arriba.
    'gestion_tickets' =>
    ['/assets/css/tickets_admin.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // El encabezado (breadcrumb > título > subtítulo) usaba clases
    // Tailwind sueltas en vez de .maintenance-header (mismo caso que
    // gestion_permisos) — se agrega mantenimientos.css solo para eso;
    // el resto de la página (pestañas, grids, modales) sigue siendo
    // exclusivo de Banners_AccesosRapidos.css.
    'accesos_rapidos' =>
    ['/assets/css/Banners_AccesosRapidos.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // Mismo caso que gestion_permisos/accesos_rapidos: el encabezado
    // tenía sus propias clases (.pi-page-header*) con tamaño/espaciado
    // parecido pero no idéntico a .maintenance-header — se agrega
    // mantenimientos.css solo para eso.
    'pagina_inicio' =>
    ['/assets/css/pagina_inicio.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // Mismo caso que gestion_permisos/accesos_rapidos/pagina_inicio: el
    // encabezado usaba clases Tailwind sueltas en vez de
    // .maintenance-header — se agrega mantenimientos.css solo para eso.
    'identidad_visual' =>
    ['/assets/css/identidad_visual.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // ambiente.php: la tabla (buscador, filtro, listado y paginación) ya
    // usa el sistema maintenance-* de mantenimientos.css, igual que
    // categorias.php. usuarios.css y ambiente.css se mantienen porque los
    // 2 modales (Nuevo/Editar Ambiente) y el toast de esta página siguen
    // siendo su propia implementación (.ambiente-modal, .ambiente-toast,
    // .chip-estado), sin convertir todavía.
    'ambientes' =>
    ['/assets/css/usuarios.css', '/assets/css/ambiente.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/ambientes.css'],

    // Roles.php (Gestión de Cargos) solo agrega mantenimientos.css por
    // .maintenance-header -- el resto de la página (panel de cargos, tabla
    // de personal, modales) sigue siendo su propia implementación en
    // Tailwind, no convertida al sistema maintenance-* todavía.
    'gestion_cargos' =>
    ['/assets/css/gestion_cargos.css', '/assets/css/gestion_colegiado/mantenimientos.css'],

    // etiquetas.php usa contenido.js (modal-overlay, toggle-label/dot, eti-dropdown)
    // pero nunca cargaba su hoja de estilos — causa real de varios "bugs" que
    // se venían parchando con estilos inline. Ver AUDITORIA_INTRANET.md.
    // mantenimientos.css se agrega solo por .maintenance-header (mismo caso
    // que gestion_cargos) -- el resto de la página (tabla, buscador, modales)
    // sigue siendo su propia implementación, no convertida al sistema
    // maintenance-* todavía.
    'etiquetas' =>
    ['/assets/css/contenido.css', '/assets/css/etiquetas.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/etiquetas.css'],

    // Usuarios.php se convierte a la arquitectura maintenance-* (mismo
    // patrón que categorias.php: encabezado, filtros, tabla, paginación y
    // los 4 modales). usuarios.css se mantiene porque sigue siendo
    // realmente compartido -- confirmado por grep: ambiente.php reutiliza
    // .input-principal/.select-principal de aquí para su propio modal, y
    // esta página conserva sus tarjetas resumen (.usuarios-stats) y su
    // sistema de toasts, que no forman parte del patrón base.
    'gestion_usuarios' =>
    ['/assets/css/usuarios.css', '/assets/css/gestion_colegiado/mantenimientos.css', '/assets/css/gestion_colegiado/tablas/usuarios.css'],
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
    'reportes_colegiado'        => 'fa-chart-column',
    'reportes_colegiatura'      => 'fa-chart-column',
    'reportes_pagos_colegiado'  => 'fa-chart-column',
    'reportes_pagos_eventos'    => 'fa-chart-column',
    'sanciones'                 => 'fa-gavel',
    'config_constancias'        => 'fa-file-signature',
    'establecer_requisitos'     => 'fa-square-check',
    'ver_requisitos'            => 'fa-eye',
    'expediente'                => 'fa-folder-open',
    'incorporar_colegiados'     => 'fa-user-plus',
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

    // Colegiatura / Eventos / Pagos (mismo ícono que ya usa admin_menu.php)
    'ubigeo'                   => 'fa-location-dot',
    'aseguradora'              => 'fa-shield-halved',
    'redes_sociales'           => 'fa-share-nodes',
    'cdl_redes_sociales'       => 'fa-link',
    'tipo_evento'              => 'fa-list',
    'curso_evento'             => 'fa-calendar-check',
    'inscripcion'              => 'fa-user-plus',
    'convocatoria_asamblea'    => 'fa-bullhorn',
    'asistencias_asamblea'     => 'fa-clipboard-check',
    'regiones'                 => 'fa-map-location-dot',
    'persona'                  => 'fa-user',
    'cliente'                  => 'fa-user-tie',
    'colegiado_pago'           => 'fa-address-card',
    'gestionar_pagos_eventos'  => 'fa-calendar-days',
    'concepto_cobro'           => 'fa-file-invoice-dollar',
    'forma_pago'               => 'fa-credit-card',
    'tipo_comprobante_pago'    => 'fa-receipt',
    'tipo_documento_identidad' => 'fa-id-badge',
    'trabajador'               => 'fa-user-tie',
];

$moduleIcon = $moduleIconMap[$cssKey] ?? 'fa-table-list';

$faviconPath = '';
$dbFile = dirname(__DIR__, 2) . '/core/db.php';
if (!class_exists('DB') && file_exists($dbFile)) {
    require_once $dbFile;
}
if (class_exists('DB')) {
    try {
        $pdo = DB::connect();
        $stmtFavicon = $pdo->query("SELECT cdl_favicon FROM CDL_DATOS_GENERALES LIMIT 1");
        $faviconData = $stmtFavicon->fetch(PDO::FETCH_ASSOC);
        if (!empty($faviconData['cdl_favicon'])) {
            $faviconPath = rtrim($basePath, '/') . '/' . ltrim($faviconData['cdl_favicon'], '/');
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
        <?php $absoluteCssPath = $projectRoot . $css; ?>
        <link rel="stylesheet" href="<?php echo $basePath . $css; ?>?v=<?php echo assetVersion($absoluteCssPath); ?>">
    <?php endforeach; ?>

    <?php if (!empty($faviconPath)): ?>
        <link rel="icon" href="<?php echo htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>

    <script>
        // Hacer basePath disponible para scripts globales
        window.basePath = '<?php echo $basePath; ?>';
        window.__BASE_PATH = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES); ?>;
        window.__ADMIN_USER_ID = <?php echo json_encode($_SESSION['user']['id'] ?? null); ?>;
    </script>

    <!-- Script de monitoreo de permisos -->
    <script src="<?php echo $basePath; ?>/assets/js/permissions-monitor.js?v=<?php echo assetVersion($projectRoot . '/assets/js/permissions-monitor.js'); ?>"></script>
    <script src="<?php echo $basePath; ?>/assets/js/admin-session-tabs.js?v=<?php echo assetVersion($projectRoot . '/assets/js/admin-session-tabs.js'); ?>"></script>

    <!-- Combo box personalizado (assets/css/custom-select.css): reemplaza
         visualmente cualquier <select data-cs-select> para que el color de
         la opción resaltada sea el institucional, no el del navegador. -->
    <script src="<?php echo $basePath; ?>/assets/js/custom-select.js?v=<?php echo assetVersion($projectRoot . '/assets/js/custom-select.js'); ?>"></script>
</head>