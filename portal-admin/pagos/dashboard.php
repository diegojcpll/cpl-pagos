<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('pagos_dashboard', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Punto de entrada del área Pagos (mismo criterio ya usado en
| Colegiatura y en Eventos): antes, tanto la tarjeta de inicio.php como
| el primer ítem del sidebar llevaban directo a "Datos generales de
| personas". Mismo formato "modo Power BI" (Chart.js) que el dashboard
| de Eventos -- Pagos tiene datos numéricos reales (DEUDA/PAGO) que se
| prestan igual de bien a gráficos que las inscripciones de Eventos.
*/

$pageTitle = 'Dashboard';
// Ítem plano de nivel superior (ver admin_menu.php), no anidado dentro
// de "Pagos" -- currentSection debe ser el mismo 'key' de ese ítem
// para que el sidebar lo resalte como activo.
$currentSection = 'pagos_dashboard';
$currentSubsection = 'pagos_dashboard';

$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

if (!is_file($adminHead) || !is_file($adminTopbar) || !is_file($adminSidebar)) {
    exit('Faltan componentes administrativos.');
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatearMontoPagosDashboard')) {
    function formatearMontoPagosDashboard(float|string|null $valor): string
    {
        return 'S/ ' . number_format((float) $valor, 2);
    }
}

if (!function_exists('nombrePersonaPagosDashboard')) {
    function nombrePersonaPagosDashboard(array $p): string
    {
        $nombre = trim(
            ($p['per_nombres'] ?? '') . ' ' . ($p['per_ape_paterno'] ?? '') . ' ' . ($p['per_ape_materno'] ?? '')
        );

        if ($nombre === '') {
            $nombre = trim((string) ($p['per_razon_social'] ?? ''));
        }

        return $nombre !== '' ? $nombre : '(Sin nombre registrado)';
    }
}

$pdo = DB::connect();

/*
|--------------------------------------------------------------------------
| Métricas principales
|--------------------------------------------------------------------------
|
| Cuatro indicadores de un vistazo: cuánto se ha recaudado en total,
| cuánto sigue pendiente de cobro, a cuántas personas se les debe
| cobrar todavía, y cuántos pagos se registraron este mes.
*/

try {
    $totalRecaudado = (float) $pdo->query('SELECT COALESCE(SUM(pago_total_pagado), 0) FROM PAGO')->fetchColumn();

    $totalPendiente = (float) $pdo->query('SELECT COALESCE(SUM(deu_saldo), 0) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();

    $deudoresActivos = (int) $pdo->query('SELECT COUNT(DISTINCT per_id) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();

    $pagosEsteMes = (int) $pdo->query("
        SELECT COUNT(*)
        FROM PAGO
        WHERE DATE_FORMAT(pago_fecha, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
    ")->fetchColumn();
} catch (Throwable $error) {
    error_log('Error al calcular métricas del dashboard de pagos: ' . $error->getMessage());

    $totalRecaudado = 0.0;
    $totalPendiente = 0.0;
    $deudoresActivos = 0;
    $pagosEsteMes = 0;
}

$metricas = [
    [
        'titulo' => 'Total recaudado',
        'valor' => formatearMontoPagosDashboard($totalRecaudado),
        'icono' => 'fa-solid fa-sack-dollar',
        'variant' => 'green',
    ],
    [
        'titulo' => 'Pendiente de cobro',
        'valor' => formatearMontoPagosDashboard($totalPendiente),
        'icono' => 'fa-solid fa-file-invoice-dollar',
        'variant' => 'yellow',
    ],
    [
        'titulo' => 'Deudores activos',
        'valor' => (string) $deudoresActivos,
        'icono' => 'fa-solid fa-user-clock',
        'variant' => 'cyan',
    ],
    [
        'titulo' => 'Pagos este mes',
        'valor' => (string) $pagosEsteMes,
        'icono' => 'fa-solid fa-receipt',
        'variant' => 'gray',
    ],
];

/*
|--------------------------------------------------------------------------
| Gráfico 1 (línea): recaudación por mes (últimos 6 meses, sin huecos)
|--------------------------------------------------------------------------
*/

$recaudacionPorMes = [];

try {
    $sql = "
        SELECT DATE_FORMAT(pago_fecha, '%Y-%m') AS ym, COALESCE(SUM(pago_total_pagado), 0) AS total
        FROM PAGO
        WHERE pago_fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY ym
    ";

    $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $totalesPorMes = array_column($filas, 'total', 'ym');
} catch (Throwable $error) {
    error_log('Error al consultar recaudación por mes: ' . $error->getMessage());
    $totalesPorMes = [];
}

$mesesLabelsPagos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$tendenciaRecaudacion = ['labels' => [], 'valores' => []];

for ($i = 5; $i >= 0; $i--) {
    $marca = date('Y-m', strtotime("-{$i} months"));
    $tendenciaRecaudacion['labels'][] = $mesesLabelsPagos[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
    $tendenciaRecaudacion['valores'][] = round((float) ($totalesPorMes[$marca] ?? 0), 2);
}

/*
|--------------------------------------------------------------------------
| Gráfico 2 (dona): recaudado por concepto de cobro
|--------------------------------------------------------------------------
*/

$porConcepto = ['labels' => [], 'valores' => []];

try {
    $sql = '
        SELECT cc.conc_nombre, COALESCE(SUM(dp.dp_monto_pagado), 0) AS total
        FROM DETALLE_PAGO dp
        INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
        INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
        GROUP BY cc.conc_id, cc.conc_nombre
        ORDER BY total DESC
        LIMIT 8
    ';

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $porConcepto['labels'][] = (string) $fila['conc_nombre'];
        $porConcepto['valores'][] = round((float) $fila['total'], 2);
    }
} catch (Throwable $error) {
    error_log('Error al consultar recaudación por concepto de cobro: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Gráfico 3 (barras): formas de pago más usadas
|--------------------------------------------------------------------------
*/

$porFormaPago = ['labels' => [], 'valores' => []];

try {
    $sql = '
        SELECT COALESCE(fp.fp_nombre, p.fp_codigo) AS forma, COUNT(*) AS total
        FROM PAGO p
        LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
        GROUP BY forma
        ORDER BY total DESC
    ';

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $porFormaPago['labels'][] = (string) $fila['forma'];
        $porFormaPago['valores'][] = (int) $fila['total'];
    }
} catch (Throwable $error) {
    error_log('Error al consultar formas de pago más usadas: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Últimos pagos registrados
|--------------------------------------------------------------------------
|
| Un PAGO puede repartirse entre varias DEUDA a la vez (1 PAGO -> N
| DETALLE_PAGO); se lista por DETALLE_PAGO, mismo criterio que
| reportes_pagos_colegiado.php, para no perder de vista a qué concepto
| se aplicó cada monto.
*/

$ultimosPagos = [];

try {
    $sql = '
        SELECT
            p.pago_fecha, dp.dp_monto_pagado, cc.conc_nombre, fp.fp_nombre,
            per.per_nombres, per.per_ape_paterno, per.per_ape_materno, per.per_razon_social
        FROM DETALLE_PAGO dp
        INNER JOIN PAGO p ON p.pago_id = dp.pago_id
        INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
        LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
        LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
        LEFT JOIN PERSONA per ON per.per_id = p.per_id
        ORDER BY p.pago_fecha DESC, p.pago_id DESC
        LIMIT 6
    ';

    $ultimosPagos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar los últimos pagos registrados: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Deudas con mayor saldo pendiente
|--------------------------------------------------------------------------
*/

$deudasPendientes = [];

try {
    $sql = '
        SELECT
            d.deu_saldo, d.deu_fecha_vencimiento, cc.conc_nombre,
            per.per_nombres, per.per_ape_paterno, per.per_ape_materno, per.per_razon_social
        FROM DEUDA d
        LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
        LEFT JOIN PERSONA per ON per.per_id = d.per_id
        WHERE d.deu_saldo > 0
        ORDER BY d.deu_saldo DESC
        LIMIT 5
    ';

    $deudasPendientes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar las deudas con mayor saldo pendiente: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Accesos rápidos (curados a mano: son las tareas más frecuentes de
| esta área, no todas las páginas del menú)
|--------------------------------------------------------------------------
*/

$accionesRapidas = [
    [
        'titulo' => 'Pagos del colegiado',
        'href' => $basePath . '/portal-admin/pagos/colegiados.php',
        'icono' => 'fa-solid fa-address-card',
    ],
    [
        'titulo' => 'Pagos de eventos',
        'href' => $basePath . '/portal-admin/pagos/gestionar_pagos_eventos.php',
        'icono' => 'fa-solid fa-calendar-days',
    ],
    [
        'titulo' => 'Concepto de cobro',
        'href' => $basePath . '/portal-admin/pagos/conceptos_cobro.php',
        'icono' => 'fa-solid fa-file-invoice-dollar',
    ],
    [
        'titulo' => 'Formas de pago',
        'href' => $basePath . '/portal-admin/pagos/formas_pago.php',
        'icono' => 'fa-solid fa-credit-card',
    ],
];

function tiempoTranscurridoPagosDashboard(?string $fecha): string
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

?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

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
                                            <p class="recent-item__title"><?= e(nombrePersonaPagosDashboard($pago)); ?></p>
                                            <p class="recent-item__meta">
                                                <span><?= e($pago['conc_nombre'] ?? 'Sin concepto'); ?></span>
                                                <span>-</span>
                                                <span><?= e($pago['fp_nombre'] ?? 'Sin forma de pago'); ?></span>
                                            </p>
                                            <p class="recent-item__date">
                                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                                <span><?= e(tiempoTranscurridoPagosDashboard($pago['pago_fecha'] ?? null)); ?></span>
                                            </p>
                                        </div>
                                    </div>

                                    <span class="status-chip status-chip--publicado">
                                        <?= e(formatearMontoPagosDashboard($pago['dp_monto_pagado'] ?? 0)); ?>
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
                                                <p class="scheduled-item__title"><?= e(nombrePersonaPagosDashboard($deuda)); ?></p>
                                                <p class="scheduled-item__type"><?= e($deuda['conc_nombre'] ?? 'Sin concepto'); ?></p>
                                                <p class="scheduled-item__date">
                                                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                                    <span><?= e(formatearMontoPagosDashboard($deuda['deu_saldo'] ?? 0)); ?></span>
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

<script src="<?= e($basePath); ?>/assets/js/vendor/chart.umd.min.js?v=<?= assetVersion($projectRoot . '/assets/js/vendor/chart.umd.min.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script>
    window.DASHBOARD_PAGOS = {
        tendencia: <?= json_encode($tendenciaRecaudacion, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        porConcepto: <?= json_encode($porConcepto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        porFormaPago: <?= json_encode($porFormaPago, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/pagos/dashboard.js?v=<?= assetVersion($projectRoot . '/assets/js/pagos/dashboard.js'); ?>"></script>
</body>

</html>
