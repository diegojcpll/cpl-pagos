<?php
// ==============================================================================
// VISTA: Dashboard
// NOTA: Esta vista es "tonta". No hay consultas SQL aquí.
// Todas las variables ($metricas, $publicaciones, $programados, $status_counts, etc.)
// ya fueron inyectadas por el DashboardController.
// ==============================================================================

// 1. Configuraciones visuales (Iconos y colores)
$accionIconos = [
    'creacion'   => 'fa-regular fa-file',
    'edicion'    => 'fa-regular fa-pen-to-square',
    'programado' => 'fa-regular fa-clock',
];

$estadoLabels = [
    'publicado'  => 'Publicado',
    'borrador'   => 'Borrador',
    'programado' => 'Programado',
];

$tipo_labels = [
    'publicado'  => 'Publicado',
    'borrador'   => 'Borrador',
    'programado' => 'Programado',
];

$status_variants = [
    'publicado'  => 'noticia',
    'borrador'   => 'documento',
    'programado' => 'comunicado',
];

// 2. Extraer la función de tiempo del Controlador
$tiempoTranscurrido = $funciones['tiempoTranscurrido'];

// 3. Lógica del menú (Acciones rápidas). Se asume que admin_menu.php fue movido a layout/
require_once VIEWS_PATH . '/layout/admin_menu.php';

if (!function_exists('menuItemVisible')) {
    function menuItemVisible(array $item): bool {
        if (!empty($item['permission'])) {
            return hasPermission($item['permission']['mod'], $item['permission']['perm']);
        }
        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if (menuItemVisible($child)) return true;
            }
            return false;
        }
        return true;
    }
}

if (!function_exists('getQuickActions')) {
    function getQuickActions(array $menu): array {
        $actions = [];
        foreach ($menu as $item) {
            if ($item['key'] === 'dashboard') continue;
            if (!menuItemVisible($item)) continue;

            if (!empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (!empty($child['url']) && menuItemVisible($child)) {
                        $actions[] = ['titulo' => $child['label'], 'href' => $child['url'], 'icono' => $child['icon']];
                    }
                }
            } elseif (!empty($item['url'])) {
                $actions[] = ['titulo' => $item['label'], 'href' => $item['url'], 'icono' => $item['icon']];
            }
            if (count($actions) >= 4) break;
        }
        return array_slice($actions, 0, 4);
    }
}

$acciones_rapidas = getQuickActions($adminMenu ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">

        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page page">

                <!-- Ruta de navegación -->
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <span class="admin-breadcrumb__current" aria-current="page">Dashboard</span>
                </nav>

                <!-- Page Header -->
                <header class="admin-page__header">
                    <h1>
                        <i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i>
                        Dashboard
                    </h1>
                    <p>Bienvenido al panel de administración del colegio de periodistas de lambayeque</p>
                </header>

                <!-- ======= METRIC CARDS ======= -->
                <section class="admin-metrics">
                    <?php foreach ($metricas as $m): ?>
                        <article class="metric-card metric-card--<?php echo htmlspecialchars($m['variant']); ?>">
                            <div class="metric-card__icon">
                                <i class="<?php echo htmlspecialchars($m['icono']); ?>"></i>
                            </div>
                            <div class="metric-card__data">
                                <span class="metric-card__value"><?php echo htmlspecialchars($m['valor']); ?></span>
                                <span class="metric-card__label"><?php echo htmlspecialchars($m['titulo']); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <!-- ======= MAIN + SIDE ======= -->
                <div class="admin-dashboard-main-side">

                    <!-- Publicaciones Recientes -->
                    <div class="admin-panel">
                        <h3 class="admin-panel__title">Publicaciones recientes</h3>

                        <div class="recent-list">
                            <?php if (empty($publicaciones)): ?>
                                <p class="empty-state">No hay publicaciones recientes.</p>
                            <?php else: ?>
                                <?php foreach ($publicaciones as $pub):
                                    if ($pub['pub_estado'] === 'programado') {
                                        $accion = 'programado';
                                    } elseif ($pub['pub_estado'] === 'borrador') {
                                        $accion = 'edicion';
                                    } else {
                                        $accion = 'creacion';
                                    }
                                    $icono = $accionIconos[$accion] ?? 'fa-regular fa-file-lines';
                                    $estadoLabel = $estadoLabels[$pub['pub_estado']] ?? ucfirst($pub['pub_estado']);
                                    ?>
                                    <div class="recent-item">
                                        <div class="recent-item__left">
                                            <div class="recent-item__action-icon">
                                                <i class="<?php echo htmlspecialchars($icono); ?>"></i>
                                            </div>
                                            <div class="recent-item__content">
                                                <p class="recent-item__title"><?php echo htmlspecialchars($pub['pub_titulo']); ?></p>
                                                <p class="recent-item__meta">
                                                    <span><?php echo htmlspecialchars($pub['autor']); ?></span>
                                                    <span>-</span>
                                                    <span><?php echo htmlspecialchars($pub['tipo']); ?></span>
                                                </p>
                                                <p class="recent-item__date">
                                                    <i class="fa-regular fa-clock"></i>
                                                    <span>
                                                        <?php echo !empty($pub['pub_created_at']) ? htmlspecialchars($tiempoTranscurrido($pub['pub_created_at'])) : 'Sin fecha'; ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>

                                        <span class="status-chip status-chip--<?php echo htmlspecialchars($pub['pub_estado']); ?>">
                                            <?php if ($pub['pub_estado'] === 'publicado'): ?>
                                                <i class="fa-solid fa-globe"></i>
                                            <?php elseif ($pub['pub_estado'] === 'borrador'): ?>
                                                <i class="fa-regular fa-pen-to-square"></i>
                                            <?php else: ?>
                                                <i class="fa-regular fa-clock"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($estadoLabel); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Columna derecha -->
                    <div class="admin-dashboard-side">

                        <!-- Acciones Rapidas -->
                        <div class="admin-panel">
                            <h3 class="admin-panel__title">Acciones rápidas</h3>
                            <p class="admin-panel__subtitle">Accesos directos a las tareas más comunes</p>

                            <div class="quick-actions">
                                <?php foreach ($acciones_rapidas as $accion): ?>
                                    <a href="<?php echo htmlspecialchars($accion['href']); ?>" class="quick-action">
                                        <i class="<?php echo htmlspecialchars($accion['icono']); ?>"></i>
                                        <span><?php echo htmlspecialchars($accion['titulo']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Contenido Programado -->
                        <div class="admin-panel">
                            <h3 class="admin-panel__title">Contenido programado</h3>
                            <p class="admin-panel__subtitle">Publicaciones pendientes de publicar</p>

                            <div class="scheduled-list">
                                <?php if (empty($programados)): ?>
                                    <p class="empty-state">No hay contenido programado.</p>
                                <?php else: ?>
                                    <?php foreach ($programados as $prog): ?>
                                        <div class="scheduled-item">
                                            <div class="scheduled-item__left">
                                                <div class="scheduled-item__icon">
                                                    <i class="fa-regular fa-clock"></i>
                                                </div>
                                                <div class="scheduled-item__content">
                                                    <p class="scheduled-item__title"><?php echo htmlspecialchars($prog['pub_titulo']); ?></p>
                                                    <p class="scheduled-item__type"><?php echo htmlspecialchars($prog['tipo']); ?></p>
                                                    <p class="scheduled-item__date">
                                                        <i class="fa-regular fa-calendar"></i>
                                                        <span><?php echo date('d F Y, H:i', strtotime($prog['pub_fecha_pub'])); ?></span>
                                                    </p>
                                                </div>
                                            </div>

                                            <a href="<?php echo $basePath ?? ''; ?>/portal-admin/gestion_contenido/publicaciones.php?edit=<?php echo $prog['pub_id']; ?>" class="btn-edit">
                                                <i class="fa-regular fa-pen-to-square"></i>
                                                <span>Editar</span>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ======= ESTADO DE PUBLICACIONES ======= -->
                <div class="admin-panel">
                    <h3 class="admin-panel__title">Estado de publicaciones</h3>
                    <p class="admin-panel__subtitle">Resumen general de publicaciones por estado</p>

                    <div class="view-stats-list">
                        <?php foreach ($status_counts as $estado => $cantidad):
                            $pct = $total_publicaciones > 0 ? round(($cantidad / $total_publicaciones) * 100) : 0;
                            $label = $tipo_labels[$estado];
                            $variant = $status_variants[$estado];
                            ?>
                            <div class="view-stat-item">
                                <div class="view-stat-item__main">
                                    <p class="view-stat-item__title"><?php echo htmlspecialchars($label); ?></p>
                                    <div class="view-stat-item__bar-row">
                                        <div class="progress-bar">
                                            <div class="progress-bar__fill" style="width: <?php echo $pct; ?>%"></div>
                                        </div>
                                        <span class="view-stat-item__views">
                                            <?php echo $cantidad; ?> publicaciones (<?php echo $pct; ?>%)
                                        </span>
                                    </div>
                                </div>

                                <span class="type-chip type-chip--<?php echo htmlspecialchars($variant); ?>">
                                    <?php echo htmlspecialchars($label); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </main>
        </section>
    </div>

    <!-- Ajuste estricto del archivo JS de assets -->
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
</body>
</html>