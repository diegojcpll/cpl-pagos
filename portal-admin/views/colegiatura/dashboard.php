<?php
// ==============================================================================
// VISTA: Dashboard de Colegiatura
// NOTA: Configuración y datos gestionados por PortalAdmin\Controllers\Colegiatura\DashboardController.
// ==============================================================================

// Solo presentación: vive aquí y no en el controlador porque el controlador
// tiene namespace y la función quedaría invisible para esta vista.
if (!function_exists('tiempoTranscurridoColegiatura')) {
    function tiempoTranscurridoColegiatura(?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return 'Sin fecha';
        }

        $diff = time() - strtotime($fecha);

        if ($diff < 86400) {
            return 'Hoy';
        }

        if ($diff < 2592000) {
            return 'Hace ' . (int) floor($diff / 86400) . ' días';
        }

        return 'Hace ' . (int) floor($diff / 2592000) . ' meses';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page page">

                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <span class="admin-breadcrumb__current" aria-current="page">Dashboard</span>
                </nav>

                <header class="admin-page__header">
                    <h1>
                        <i class="fa-solid <?= e($moduleIcon ?? 'fa-chart-pie'); ?>" aria-hidden="true"></i>
                        Dashboard
                    </h1>
                    <p>Resumen del registro de colegiados: habilitación, incorporaciones, sanciones y requisitos.</p>
                </header>

                <!-- ======= TARJETAS DE MÉTRICAS ======= -->
                <section class="admin-metrics">
                    <?php foreach ($metricas as $m): ?>
                        <article class="metric-card metric-card--<?= e($m['variant']); ?>">
                            <div class="metric-card__icon">
                                <i class="<?= e($m['icono']); ?>" aria-hidden="true"></i>
                            </div>
                            <div class="metric-card__data">
                                <span class="metric-card__value"><?= e($m['valor']); ?></span>
                                <span class="metric-card__label">
                                    <?= e($m['titulo']); ?>
                                    <?php if (!empty($m['nota'])): ?>
                                        <br><small><?= e($m['nota']); ?></small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <!-- ======= GRÁFICOS ======= -->
                <section class="dashboard-charts-grid">

                    <div class="admin-panel chart-panel">
                        <h3 class="admin-panel__title">Colegiados por categoría</h3>
                        <p class="admin-panel__subtitle">Distribución del padrón según el Art. 17 del Estatuto</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartPorCategoria" role="img" aria-label="Gráfico de dona: colegiados por categoría"></canvas>
                        </div>
                    </div>

                    <div class="admin-panel chart-panel">
                        <h3 class="admin-panel__title">Colegiados por estado de habilitación</h3>
                        <p class="admin-panel__subtitle">Habilitados, suspendidos y demás estados vigentes</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartPorEstadoHabilitacion" role="img" aria-label="Gráfico de barras: colegiados por estado de habilitación"></canvas>
                        </div>
                    </div>

                    <div class="admin-panel chart-panel chart-panel--wide">
                        <h3 class="admin-panel__title">Incorporaciones por mes</h3>
                        <p class="admin-panel__subtitle">Tendencia de los últimos 6 meses</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartTendenciaIncorporaciones" role="img" aria-label="Gráfico de línea: incorporaciones por mes"></canvas>
                        </div>
                    </div>

                </section>

                <!-- ======= PRINCIPAL + LATERAL ======= -->
                <div class="admin-dashboard-main-side">

                    <!-- Últimos colegiados incorporados -->
                    <div class="admin-panel">
                        <h3 class="admin-panel__title">Últimos colegiados incorporados</h3>

                        <div class="recent-list">
                            <?php if (empty($ultimosColegiados)): ?>
                                <p class="empty-state">Aún no hay colegiados registrados.</p>
                            <?php else: ?>
                                <?php foreach ($ultimosColegiados as $col):
                                    $nombre = trim(
                                        ($col['per_nombres'] ?? '') . ' '
                                            . ($col['per_ape_paterno'] ?? '') . ' '
                                            . ($col['per_ape_materno'] ?? '')
                                    );
                                    $estaHabilitado = ($col['esthab_abreviatura'] ?? '') === 'HAB';
                                ?>
                                    <div class="recent-item">
                                        <div class="recent-item__left">
                                            <div class="recent-item__action-icon">
                                                <i class="fa-solid fa-address-card" aria-hidden="true"></i>
                                            </div>
                                            <div class="recent-item__content">
                                                <p class="recent-item__title"><?= e($nombre); ?></p>
                                                <p class="recent-item__meta">
                                                    <span><?= $col['col_nro_registro_cpp'] ? 'Nº ' . e($col['col_nro_registro_cpp']) : 'Sin nº de colegiatura'; ?></span>
                                                    <span>-</span>
                                                    <span><?= e($col['cat_nombre'] ?? 'Sin categoría'); ?></span>
                                                </p>
                                                <p class="recent-item__date">
                                                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                                    <span><?= e(tiempoTranscurridoColegiatura($col['col_fecha_registro'] ?? null)); ?></span>
                                                </p>
                                            </div>
                                        </div>

                                        <span class="status-chip status-chip--<?= $estaHabilitado ? 'publicado' : 'borrador'; ?>">
                                            <i class="fa-solid <?= $estaHabilitado ? 'fa-user-check' : 'fa-user-clock'; ?>" aria-hidden="true"></i>
                                            <?= e($col['esthab_nombre'] ?? 'Sin estado'); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Columna lateral -->
                    <div class="admin-dashboard-side">

                        <!-- Accesos rápidos -->
                        <div class="admin-panel">
                            <h3 class="admin-panel__title">Accesos rápidos</h3>
                            <p class="admin-panel__subtitle">Tareas más frecuentes de esta área</p>

                            <div class="quick-actions">
                                <?php foreach ($accionesRapidas as $accion): ?>
                                    <a href="<?= e($accion['href']); ?>" class="quick-action">
                                        <i class="<?= e($accion['icono']); ?>" aria-hidden="true"></i>
                                        <span><?= e($accion['titulo']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Postulantes pendientes -->
                        <div class="admin-panel">
                            <h3 class="admin-panel__title">Postulantes pendientes</h3>
                            <p class="admin-panel__subtitle">Expedientes esperando incorporación</p>

                            <div class="scheduled-list">
                                <?php if (empty($postulantesRecientes)): ?>
                                    <p class="empty-state">No hay postulantes pendientes.</p>
                                <?php else: ?>
                                    <?php foreach ($postulantesRecientes as $post): ?>
                                        <div class="scheduled-item">
                                            <div class="scheduled-item__left">
                                                <div class="scheduled-item__icon">
                                                    <i class="fa-solid fa-user-clock" aria-hidden="true"></i>
                                                </div>
                                                <div class="scheduled-item__content">
                                                    <p class="scheduled-item__title"><?= e($post['nombre_completo'] ?: '(Sin nombre registrado)'); ?></p>
                                                    <p class="scheduled-item__type">DNI: <?= e($post['per_nro_dociden'] ?: '-'); ?></p>
                                                    <p class="scheduled-item__date">
                                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                        <span><?= e(tiempoTranscurridoColegiatura($post['tra_fecha_creacion'] ?? null)); ?></span>
                                                    </p>
                                                </div>
                                            </div>

                                            <a href="<?= e(($basePath ?? '') . '/portal-admin/incorporar_colegiados'); ?>" class="btn-edit">
                                                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                                                <span>Incorporar</span>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div><!-- /admin-dashboard-side -->
                </div><!-- /admin-dashboard-main-side -->

            </main>
        </section>
    </div>

    <script src="<?= asset('/assets/js/vendor/chart.umd.min.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script>
        window.DASHBOARD_COLEGIATURA = {
            porCategoria: <?= json_encode($porCategoria, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            porEstadoHabilitacion: <?= json_encode($porEstadoHabilitacion, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            tendencia: <?= json_encode($tendenciaIncorporaciones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        };
    </script>
    <script src="<?= asset('/assets/js/colegiatura/dashboard.js') ?>"></script>
</body>
</html>