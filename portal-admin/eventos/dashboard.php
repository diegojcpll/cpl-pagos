<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('eventos_dashboard', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Punto de entrada del área Eventos (mismo criterio ya usado en
| Administración y en Colegiatura): antes, tanto la tarjeta de inicio.php
| como el primer ítem del sidebar llevaban directo a "Tipo de Evento".
|
| A diferencia del dashboard de Colegiatura (tarjetas + barras de
| progreso), aquí se pidió explícitamente un dashboard "modo Power BI":
| se agregan gráficos reales (dona, barras, línea de tendencia) con
| Chart.js -- primera librería de gráficos que entra al proyecto, se
| vendoriza local en assets/js/vendor/ (sin depender de un CDN externo
| en una intranet).
*/

$pageTitle = 'Dashboard';
// Ítem plano de nivel superior ahora (ver admin_menu.php), ya no anidado
// dentro de "Eventos" -- currentSection debe ser el mismo 'key' de ese
// ítem para que el sidebar lo resalte como activo.
$currentSection = 'eventos_dashboard';
$currentSubsection = 'eventos_dashboard';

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

$pdo = DB::connect();

/*
|--------------------------------------------------------------------------
| Métricas principales
|--------------------------------------------------------------------------
*/

try {
    $totalEventos = (int) $pdo->query('SELECT COUNT(*) FROM CURSO_EVENTO')->fetchColumn();
    $eventosActivos = (int) $pdo->query('SELECT COUNT(*) FROM CURSO_EVENTO WHERE ce_estado = 1')->fetchColumn();
    $totalInscripciones = (int) $pdo->query('SELECT COUNT(*) FROM INSCRIPCION')->fetchColumn();
    $totalConvocatorias = (int) $pdo->query('SELECT COUNT(*) FROM CONVOCATORIA')->fetchColumn();
} catch (Throwable $error) {
    error_log('Error al calcular métricas del dashboard de eventos: ' . $error->getMessage());

    $totalEventos = 0;
    $eventosActivos = 0;
    $totalInscripciones = 0;
    $totalConvocatorias = 0;
}

$metricas = [
    [
        'titulo' => 'Cursos y eventos',
        'valor' => $totalEventos,
        'icono' => 'fa-solid fa-calendar-days',
        'variant' => 'gray',
    ],
    [
        'titulo' => 'Eventos activos',
        'valor' => $eventosActivos,
        'icono' => 'fa-solid fa-calendar-check',
        'variant' => 'green',
    ],
    [
        'titulo' => 'Inscripciones totales',
        'valor' => $totalInscripciones,
        'icono' => 'fa-solid fa-user-plus',
        'variant' => 'yellow',
    ],
    [
        'titulo' => 'Convocatorias a asamblea',
        'valor' => $totalConvocatorias,
        'icono' => 'fa-solid fa-bullhorn',
        'variant' => 'cyan',
    ],
];

/*
|--------------------------------------------------------------------------
| Gráfico 1 (dona): eventos por tipo
|--------------------------------------------------------------------------
*/

$porTipo = ['labels' => [], 'valores' => []];

try {
    $sql = "
        SELECT COALESCE(tce.tce_nombre, 'Sin tipo') AS tipo, COUNT(*) AS total
        FROM CURSO_EVENTO ce
        LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
        GROUP BY tipo
        ORDER BY total DESC
    ";

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $porTipo['labels'][] = $fila['tipo'];
        $porTipo['valores'][] = (int) $fila['total'];
    }
} catch (Throwable $error) {
    error_log('Error al consultar eventos por tipo: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Gráfico 2 (barras): eventos con más inscripciones
|--------------------------------------------------------------------------
*/

$topEventos = ['labels' => [], 'valores' => []];

try {
    $sql = '
        SELECT ce.ce_nombre, COUNT(ins.ins_id) AS total
        FROM CURSO_EVENTO ce
        INNER JOIN INSCRIPCION ins ON ins.ce_id = ce.ce_id
        GROUP BY ce.ce_id, ce.ce_nombre
        ORDER BY total DESC, ce.ce_nombre ASC
        LIMIT 8
    ';

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $nombre = (string) $fila['ce_nombre'];
        // Recorta nombres largos para que el eje del gráfico no se
        // desborde -- el nombre completo igual queda disponible en el
        // tooltip (ver el JS más abajo, que usa este mismo arreglo).
        $topEventos['labels'][] = mb_strlen($nombre) > 28 ? mb_substr($nombre, 0, 27) . '…' : $nombre;
        $topEventos['valores'][] = (int) $fila['total'];
    }
} catch (Throwable $error) {
    error_log('Error al consultar el top de eventos por inscripciones: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Gráfico 3 (línea): inscripciones por mes (últimos 6 meses, sin huecos)
|--------------------------------------------------------------------------
*/

$inscripcionesPorMes = [];

try {
    $sql = "
        SELECT DATE_FORMAT(ins_fecha, '%Y-%m') AS ym, COUNT(*) AS total
        FROM INSCRIPCION
        WHERE ins_fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY ym
    ";

    $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $totalesPorMes = array_column($filas, 'total', 'ym');
} catch (Throwable $error) {
    error_log('Error al consultar inscripciones por mes: ' . $error->getMessage());
    $totalesPorMes = [];
}

$mesesLabels = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$tendenciaInscripciones = ['labels' => [], 'valores' => []];

for ($i = 5; $i >= 0; $i--) {
    $marca = date('Y-m', strtotime("-{$i} months"));
    $tendenciaInscripciones['labels'][] = $mesesLabels[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
    $tendenciaInscripciones['valores'][] = (int) ($totalesPorMes[$marca] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Próximos eventos
|--------------------------------------------------------------------------
*/

$proximosEventos = [];

try {
    $sql = "
        SELECT
            ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio,
            COALESCE(tce.tce_nombre, 'Sin tipo') AS tce_nombre
        FROM CURSO_EVENTO ce
        LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
        WHERE ce.ce_fecha_inicio IS NOT NULL
          AND ce.ce_fecha_inicio > NOW()
          AND ce.ce_estado = 1
        ORDER BY ce.ce_fecha_inicio ASC
        LIMIT 5
    ";

    $proximosEventos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar los próximos eventos: ' . $error->getMessage());
}

$accionesRapidas = [
    [
        'titulo' => 'Gestionar eventos',
        'href' => $basePath . '/portal-admin/eventos/curso_evento.php',
        'icono' => 'fa-solid fa-calendar-check',
    ],
    [
        'titulo' => 'Inscripción',
        'href' => $basePath . '/portal-admin/eventos/inscripcion.php',
        'icono' => 'fa-solid fa-user-plus',
    ],
    [
        'titulo' => 'Convocatoria',
        'href' => $basePath . '/portal-admin/eventos/convocatoria_asamblea.php',
        'icono' => 'fa-solid fa-bullhorn',
    ],
    [
        'titulo' => 'Asistencias',
        'href' => $basePath . '/portal-admin/eventos/asistencias_asamblea.php',
        'icono' => 'fa-solid fa-clipboard-check',
    ],
];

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

                                    <a href="<?= e($basePath . '/portal-admin/eventos/curso_evento.php'); ?>" class="btn-edit">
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

<script src="<?= e($basePath); ?>/assets/js/vendor/chart.umd.min.js?v=<?= assetVersion($projectRoot . '/assets/js/vendor/chart.umd.min.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script>
    window.DASHBOARD_EVENTOS = {
        porTipo: <?= json_encode($porTipo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        topEventos: <?= json_encode($topEventos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        tendencia: <?= json_encode($tendenciaInscripciones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/eventos/dashboard.js?v=<?= assetVersion($projectRoot . '/assets/js/eventos/dashboard.js'); ?>"></script>
</body>
</html>
