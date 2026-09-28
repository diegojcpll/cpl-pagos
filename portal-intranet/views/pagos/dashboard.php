<?php

declare(strict_types=1);

// ==============================================================================
// VISTA: Dashboard de Pagos (métricas + 3 gráficos Chart.js)
// NOTA: Cálculos y permisos manejados por DashboardController; helpers
// formatearMontoPagosDashboard/nombrePersonaPagosDashboard/
// tiempoTranscurridoPagosDashboard definidos ahí mismo.
// ==============================================================================

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <span class="admin-breadcrumb__current" aria-current="page">Dashboard</span>
            </nav>

            <header class="admin-page__header">
                <h1>
                    <i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i>
                    Dashboard
                </h1>
                <p>Recaudación, deudas pendientes y pagos del colegio, de un vistazo.</p>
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

                <div class="admin-panel chart-panel chart-panel--wide">
                    <h3 class="admin-panel__title">Recaudación por mes</h3>
                    <p class="admin-panel__subtitle">Tendencia de los últimos 6 meses (S/)</p>
                    <div class="chart-panel__canvas">
                        <canvas id="chartTendenciaRecaudacion" role="img" aria-label="Gráfico de línea: recaudación por mes"></canvas>
                    </div>
                </div>

                <div class="admin-panel chart-panel">
                    <h3 class="admin-panel__title">Recaudado por concepto</h3>
                    <p class="admin-panel__subtitle">Distribución según el concepto de cobro</p>
                    <div class="chart-panel__canvas">
                        <canvas id="chartPorConcepto" role="img" aria-label="Gráfico de dona: recaudado por concepto de cobro"></canvas>
                    </div>
                </div>

                <div class="admin-panel chart-panel">
                    <h3 class="admin-panel__title">Formas de pago más usadas</h3>
                    <p class="admin-panel__subtitle">Cantidad de pagos por medio utilizado</p>
                    <div class="chart-panel__canvas">
                        <canvas id="chartFormasPago" role="img" aria-label="Gráfico de barras: formas de pago más usadas"></canvas>
                    </div>
                </div>

            </section>

            <!-- ======= PRINCIPAL + LATERAL ======= -->
            <div class="admin-dashboard-main-side">

                <!-- Últimos pagos registrados -->
                <div class="admin-panel">
                    <h3 class="admin-panel__title">Últimos pagos registrados</h3>

                    <div class="recent-list">
                        <?php if (empty($ultimosPagos)): ?>
                            <p class="empty-state">Aún no hay pagos registrados.</p>
                        <?php else: ?>
                            <?php foreach ($ultimosPagos as $pago): ?>
                                <div class="recent-item">
                                    <div class="recent-item__left">
                                        <div class="recent-item__action-icon">
                                            <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                        </div>
                                        <div class="recent-item__content">
                                            <p class="recent-item__title"><?= e($servicio->nombrePersona($pago)); ?></p>
                                            <p class="recent-item__meta">
                                                <span><?= e($pago['conc_nombre'] ?? 'Sin concepto'); ?></span>
                                                <span>-</span>
                                                <span><?= e($pago['fp_nombre'] ?? 'Sin forma de pago'); ?></span>
                                            </p>
                                            <p class="recent-item__date">
                                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                                <span><?= e($servicio->tiempoTranscurrido($pago['pago_fecha'] ?? null)); ?></span>
                                            </p>
                                        </div>
                                    </div>

                                    <span class="status-chip status-chip--publicado">
                                        <?= e($servicio->formatearMonto($pago['dp_monto_pagado'] ?? 0)); ?>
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

                    <!-- Deudas con mayor saldo pendiente -->
                    <div class="admin-panel">
                        <h3 class="admin-panel__title">Mayores deudas pendientes</h3>
                        <p class="admin-panel__subtitle">Saldo por cobrar más alto</p>

                        <div class="scheduled-list">
                            <?php if (empty($deudasPendientes)): ?>
                                <p class="empty-state">No hay deudas pendientes de cobro.</p>
                            <?php else: ?>
                                <?php foreach ($deudasPendientes as $deuda): ?>
                                    <div class="scheduled-item">
                                        <div class="scheduled-item__left">
                                            <div class="scheduled-item__icon">
                                                <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                                            </div>
                                            <div class="scheduled-item__content">
                                                <p class="scheduled-item__title"><?= e($servicio->nombrePersona($deuda)); ?></p>
                                                <p class="scheduled-item__type"><?= e($deuda['conc_nombre'] ?? 'Sin concepto'); ?></p>
                                                <p class="scheduled-item__date">
                                                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                    <span><?= e($servicio->formatearMonto($deuda['deu_saldo'] ?? 0)); ?></span>
                                                </p>
                                            </div>
                                        </div>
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
    window.DASHBOARD_PAGOS = {
        tendencia: <?= json_encode($tendenciaRecaudacion, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        porConcepto: <?= json_encode($porConcepto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        porFormaPago: <?= json_encode($porFormaPago, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    };
</script>
<script src="<?= asset('/assets/js/pagos/dashboard.js') ?>"></script>
</body>

</html>
