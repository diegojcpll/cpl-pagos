<?php
// ==============================================================================
// VISTA: Bolsa Laboral
// NOTA: Toda la lógica PHP fue movida a BolsaLaboralController
// ==============================================================================

// Solo presentación (clase CSS según el estado de la oferta): vive aquí y no
// en el controlador porque el controlador tiene namespace y la función
// quedaría como PortalAdmin\...\claseEstado, invisible para esta vista.
if (!function_exists('claseEstado')) {
    function claseEstado(string $estado): string
    {
        $mapa = ['Activa' => 'activa', 'Inactiva' => 'inactiva', 'Cerrada' => 'cerrada'];

        return $mapa[$estado] ?? 'activa';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page bolsa-page">

                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo e($basePath ?? ''); ?>/portal-admin/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Contenido</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span class="admin-breadcrumb__current">Bolsa laboral</span>
                </nav>

                <div id="vistaListaOfertas">
                    <header class="page__header">
                        <div>
                            <h1><i class="fa-solid <?php echo e($moduleIcon ?? 'fa-briefcase'); ?>"></i> Bolsa laboral</h1>
                            <p class="p">Administra ofertas, requisitos, habilidades, estados y enlaces oficiales de postulación.</p>
                        </div>
                        <?php if ($canExportOferta || $canCreateOferta): ?>
                            <div class="bolsa-header-actions">
                                <?php if ($canExportOferta): ?>
                                    <?php renderBotonPrincipal([
                                        'tag' => 'a', 'href' => e($urlExportar),
                                        'icon' => ($basePath ?? '') . '/portal-admin/public/assets/img/arrow.forward.folder.svg',
                                        'slot' => 'Exportar', 'bgColor' => '#858585', 'textColor' => '#FFFFFF',
                                        'borderColor' => '#858585', 'hoverBgColor' => '#FFFFFF', 'hoverTextColor' => '#858585',
                                        'extraClass' => 'bolsa-btn-secondary--filter rounded-[8px]',
                                    ]); ?>
                                <?php endif; ?>
                                <?php if ($canCreateOferta): ?>
                                    <?php renderBotonPrincipal([
                                        'id' => 'abrirNuevaOferta', 'tag' => 'button', 'type' => 'button',
                                        'icon' => ($basePath ?? '') . '/portal-admin/public/assets/img/plus_app.svg',
                                        'slot' => 'Nueva oferta', 'bgColor' => '#C90000', 'textColor' => '#FFFFFF',
                                        'borderColor' => '#C90000', 'hoverBgColor' => '#FFFFFF', 'hoverTextColor' => '#C90000',
                                        'iconColor' => '#FFFFFF', 'iconHoverColor' => '#C90000', 'extraClass' => 'bolsa-btn-primary--filter rounded-[8px]',
                                    ]); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </header>

                    <section class="bolsa-stats admin-metrics">
                        <article class="metric-card metric-card--gray bolsa-stat-card">
                            <i class="fa-solid fa-briefcase metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['total']; ?></strong>
                                <span class="metric-card__label">Total ofertas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--green bolsa-stat-card">
                            <i class="fa-solid fa-circle-check metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['activas']; ?></strong>
                                <span class="metric-card__label">Activas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--yellow bolsa-stat-card">
                            <i class="fa-solid fa-circle-pause metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['inactivas']; ?></strong>
                                <span class="metric-card__label">Inactivas</span>
                            </div>
                        </article>
                        <article class="metric-card metric-card--red bolsa-stat-card">
                            <i class="fa-solid fa-circle-xmark metric-card__icon"></i>
                            <div class="metric-card__data">
                                <strong class="metric-card__value"><?php echo $estadisticas['cerradas']; ?></strong>
                                <span class="metric-card__label">Cerradas</span>
                            </div>
                        </article>
                    </section>

                    <form method="GET" class="bolsa-filters" id="formFiltros">
                        <div class="bolsa-search">
                            <input type="text" name="q" id="inputBusqueda" value="<?php echo htmlspecialchars($busqueda ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nombre, descripción..." class="bolsa-input" autocomplete="off" />
                            <i class="fa-solid fa-magnifying-glass bolsa-search__icon"></i>
                            <button type="button" id="btnLimpiarBusqueda" class="bolsa-search__clear"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div class="bolsa-select-wrap">
                            <select name="estado" id="selectEstado" class="bolsa-select" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="Activa" <?php echo ($filtroEstado === 'Activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="Inactiva" <?php echo ($filtroEstado === 'Inactiva') ? 'selected' : ''; ?>>Inactiva</option>
                                <option value="Cerrada" <?php echo ($filtroEstado === 'Cerrada') ? 'selected' : ''; ?>>Cerrada</option>
                            </select>
                        </div>
                        <div class="bolsa-select-wrap">
                            <select name="tipo" id="selectTipo" class="bolsa-select" data-cs-select>
                                <option value="">Todos los tipos</option>
                                <option value="Tiempo Completo" <?php echo ($filtroTipo === 'Tiempo Completo') ? 'selected' : ''; ?>>Tiempo Completo</option>
                                <option value="Medio Tiempo" <?php echo ($filtroTipo === 'Medio Tiempo') ? 'selected' : ''; ?>>Medio Tiempo</option>
                                <option value="Prácticas" <?php echo ($filtroTipo === 'Prácticas') ? 'selected' : ''; ?>>Prácticas</option>
                                <option value="Freelance" <?php echo ($filtroTipo === 'Freelance') ? 'selected' : ''; ?>>Freelance</option>
                                <option value="Temporal" <?php echo ($filtroTipo === 'Temporal') ? 'selected' : ''; ?>>Temporal</option>
                            </select>
                        </div>
                        <button type="button" class="bolsa-btn-secondary bolsa-clear-btn" id="btnLimpiarFiltrosBolsa">
                            <i class="fa-solid fa-rotate-left"></i><span>Limpiar</span>
                        </button>
                    </form>

                    <?php if ($busqueda !== '' || $filtroEstado !== '' || $filtroTipo !== ''): ?>
                        <p class="bolsa-resultados-info"><i class="fa-solid fa-circle-info"></i> Se encontraron <strong><?php echo $totalFiltrado; ?></strong> resultado(s).</p>
                    <?php endif; ?>

                    <section class="bolsa-list">
                        <?php if (!empty($ofertas)): ?>
                            <?php foreach ($ofertas as $oferta): ?>
                                <?php
                                $logoUrl = !empty($oferta['imagen']) ? ($basePath ?? '') . '/' . ltrim($oferta['imagen'], '/') : '';
                                $archivoPdfUrl = !empty($oferta['archivo_pdf']) ? ($basePath ?? '') . '/' . ltrim($oferta['archivo_pdf'], '/') : '';
                                $payload = $oferta;
                                $payload['logo_url'] = $logoUrl;
                                $payload['archivo_pdf_url'] = $archivoPdfUrl;
                                $jsonOferta = e(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                                ?>
                                <article class="oferta-card oferta-card--<?php echo e(claseEstado($oferta['estado'])); ?>">
                                    <div class="oferta-card__logo">
                                        <div class="oferta-card__logo-box">
                                            <?php if ($logoUrl): ?><img src="<?php echo e($logoUrl); ?>" alt="Imagen"><?php else: ?><i class="fa-regular fa-image"></i><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="oferta-card__body">
                                        <div class="oferta-card__top">
                                            <div class="oferta-card__main">
                                                <div class="oferta-card__title-row">
                                                    <h2><?php echo e($oferta['titulo']); ?></h2>
                                                    <span class="oferta-estado oferta-estado--<?php echo e(claseEstado($oferta['estado'])); ?>"><i class="fa-regular fa-circle"></i> <?php echo e($oferta['estado']); ?></span>
                                                </div>
                                                <div class="oferta-meta">
                                                    <?php if ($oferta['ubicacion'] !== ''): ?><span><i class="fa-solid fa-location-dot"></i> <?php echo e($oferta['ubicacion']); ?></span><?php endif; ?>
                                                    <?php if ($oferta['tipo'] !== ''): ?><span><i class="fa-regular fa-handshake"></i> <?php echo e($oferta['tipo']); ?></span><?php endif; ?>
                                                </div>
                                                <p class="oferta-descripcion"><?php echo e($oferta['descripcion']); ?></p>
                                            </div>
                                            <div class="oferta-actions">
                                                <?php if ($canViewOferta): ?><button type="button" class="oferta-action-btn js-ver-oferta" data-oferta="<?php echo $jsonOferta; ?>"><i class="fa-regular fa-eye"></i></button><?php endif; ?>
                                                <?php if ($canEditOferta): ?><button type="button" class="oferta-action-btn js-editar-oferta" data-oferta="<?php echo $jsonOferta; ?>"><i class="fa-regular fa-pen-to-square"></i></button><?php endif; ?>
                                                <?php if ($canDeleteOferta): ?><button type="button" class="oferta-action-btn oferta-action-btn--danger js-eliminar-oferta" data-id="<?php echo $oferta['id']; ?>" data-titulo="<?php echo e($oferta['titulo']); ?>"><i class="fa-regular fa-trash-can"></i></button><?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="bolsa-empty-state"><i class="fa-regular fa-folder-open"></i><h3>No se encontraron oportunidades laborales</h3></div>
                        <?php endif; ?>
                    </section>

                    <!-- Paginación se mantiene igual -->
                </div>

                <!-- Tu HTML original para los Modales (vistaFormularioOferta, detalleOfertaModal, modalEliminarOferta) va exactamente aquí -->

            </main>
        </section>
    </div>

    <!-- Scripts de Interfaz y Enrutamiento JavaScript -->
    <script>
        window.basePath = <?php echo json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/portalWeb/contenido/bolsa_laboral.js') ?>"></script>
</body>
</html>