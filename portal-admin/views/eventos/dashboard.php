<?php
// ==============================================================================
// VISTA: Dashboard de eventos
// NOTA: Configuración y datos gestionados por PortalAdmin\Controllers\eventos\DashboardController.
// ==============================================================================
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
                        <i class="fa-solid <?= e($moduleIcon ?? 'fa-calendar-days'); ?>" aria-hidden="true"></i>
                        Dashboard
                    </h1>
                    <p>Cursos, eventos, inscripciones y asambleas del colegio, de un vistazo.</p>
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
                                <span class="metric-card__label"><?= e($m['titulo']); ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <!-- ======= GRÁFICOS ======= -->
                <section class="dashboard-charts-grid">

                    <div class="admin-panel chart-panel">
                        <h3 class="admin-panel__title">Eventos por tipo</h3>
                        <p class="admin-panel__subtitle">Distribución del catálogo de cursos y eventos</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartEventosPorTipo" role="img" aria-label="Gráfico de dona: eventos por tipo"></canvas>
                        </div>
                    </div>

                    <div class="admin-panel chart-panel">
                        <h3 class="admin-panel__title">Eventos con más inscripciones</h3>
                        <p class="admin-panel__subtitle">Top 8 por número de inscritos</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartTopEventos" role="img" aria-label="Gráfico de barras: eventos con más inscripciones"></canvas>
                        </div>
                    </div>

                    <div class="admin-panel chart-panel chart-panel--wide">
                        <h3 class="admin-panel__title">Inscripciones por mes</h3>
                        <p class="admin-panel__subtitle">Tendencia de los últimos 6 meses</p>
                        <div class="chart-panel__canvas">
                            <canvas id="chartTendenciaInscripciones" role="img" aria-label="Gráfico de línea: inscripciones por mes"></canvas>
                        </div>
                    </div>

                </section>

                <!-- ======= PRINCIPAL + LATERAL ======= -->
                <div class="admin-dashboard-main-side">

                    <!-- Próximos eventos -->
                    <div class="admin-panel">
                        <h3 class="admin-panel__title">Próximos eventos</h3>

                        <div class="scheduled-list">
                            <?php if (empty($proximosEventos)): ?>
                                <p class="empty-state">No hay eventos programados a futuro.</p>
                            <?php else: ?>
                                <?php foreach ($proximosEventos as $ev): ?>
                                    <div class="scheduled-item">
                                        <div class="scheduled-item__left">
                                            <div class="scheduled-item__icon">
                                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                            </div>
                                            <div class="scheduled-item__content">
                                                <p class="scheduled-item__title"><?= e($ev['ce_nombre']); ?></p>
                                                <p class="scheduled-item__type"><?= e($ev['tce_nombre']); ?></p>
                                                <p class="scheduled-item__date">
                                                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                                    <span><?= e(date('d F Y, H:i', strtotime((string) $ev['ce_fecha_inicio']))); ?></span>
                                                </p>
                                            </div>
                                        </div>

                                        <a href="<?= e(($basePath ?? '') . '/portal-admin/curso_evento'); ?>" class="btn-edit">
                                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                            <span>Ver</span>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Accesos rápidos -->
                    <div class="admin-dashboard-side">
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
                    </div>

                </div><!-- /admin-dashboard-main-side -->

            </main>
        </section>
    </div>

    <script src="<?= asset('/assets/js/vendor/chart.umd.min.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script>
        window.DASHBOARD_EVENTOS = {
            porTipo: <?= json_encode($porTipo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            topEventos: <?= json_encode($topEventos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            tendencia: <?= json_encode($tendenciaInscripciones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        };
    </script>
    <script src="<?= asset('/assets/js/eventos/dashboard.js') ?>"></script>
</body>
</html>