<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('colegiatura_dashboard', 'view');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
|
| Punto de entrada del área "Colegiatura" (que agrupa los dos grupos del
| sidebar, Colegiado y Colegiatura -- ver admin_sidebar.php). Antes, tanto
| la tarjeta de inicio.php como el primer ítem del sidebar llevaban
| directo a una pantalla de trabajo cualquiera (categorias.php); ahora
| llevan aquí primero, mismo criterio que "Portal web" ya tiene su propio
| dashboard.php en la raíz de portal-admin.
*/

$pageTitle = 'Dashboard';
// Ítem plano de nivel superior ahora (ver admin_menu.php), ya no anidado
// dentro de "Colegiado" -- currentSection debe ser el mismo 'key' de ese
// ítem para que el sidebar lo resalte como activo.
$currentSection = 'colegiatura_dashboard';
$currentSubsection = 'colegiatura_dashboard';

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
|
| Cuatro indicadores de un vistazo, cada uno respondiendo una pregunta de
| negocio concreta (no cifras "de vanidad"): cuántos colegiados hay,
| cuántos están habilitados para ejercer, cuántos expedientes esperan
| convertirse en colegiado, y cuántas sanciones siguen activas.
*/

try {
    $totalColegiados = (int) $pdo->query('SELECT COUNT(*) FROM COLEGIADO')->fetchColumn();

    $totalHabilitados = (int) $pdo->query("
        SELECT COUNT(*)
        FROM COLEGIADO c
        INNER JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
        WHERE eh.esthab_abreviatura = 'HAB'
    ")->fetchColumn();

    $postulantesPendientes = (int) $pdo->query('
        SELECT COUNT(*)
        FROM TRAMITE_COLEGIATURA
        WHERE col_id IS NULL
    ')->fetchColumn();

    $sancionesVigentes = (int) $pdo->query('
        SELECT COUNT(*)
        FROM SANCION
        WHERE sanc_estado = 1
    ')->fetchColumn();
} catch (Throwable $error) {
    error_log('Error al calcular métricas del dashboard de colegiatura: ' . $error->getMessage());

    $totalColegiados = 0;
    $totalHabilitados = 0;
    $postulantesPendientes = 0;
    $sancionesVigentes = 0;
}

$pctHabilitados = $totalColegiados > 0
    ? (int) round(($totalHabilitados / $totalColegiados) * 100)
    : 0;

$metricas = [
    [
        'titulo' => 'Colegiados registrados',
        'valor' => $totalColegiados,
        'icono' => 'fa-solid fa-address-card',
        'variant' => 'gray',
    ],
    [
        'titulo' => 'Habilitados',
        'valor' => $totalHabilitados,
        'icono' => 'fa-solid fa-user-check',
        'variant' => 'green',
        'nota' => $pctHabilitados . '% del total',
    ],
    [
        'titulo' => 'Postulantes por incorporar',
        'valor' => $postulantesPendientes,
        'icono' => 'fa-solid fa-user-plus',
        'variant' => 'yellow',
    ],
    [
        'titulo' => 'Sanciones vigentes',
        'valor' => $sancionesVigentes,
        'icono' => 'fa-solid fa-gavel',
        'variant' => 'cyan',
    ],
];

/*
|--------------------------------------------------------------------------
| Colegiados por categoría (Ordinario / Transitorio / Honorario / Vitalicio)
|--------------------------------------------------------------------------
*/

$porCategoria = ['labels' => [], 'valores' => []];

try {
    $sql = '
        SELECT cat.cat_nombre, COUNT(c.col_id) AS total
        FROM CATEGORIA cat
        LEFT JOIN COLEGIADO c ON c.cat_id = cat.cat_id
        GROUP BY cat.cat_id, cat.cat_nombre
        ORDER BY total DESC
    ';

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $porCategoria['labels'][] = $fila['cat_nombre'];
        $porCategoria['valores'][] = (int) $fila['total'];
    }
} catch (Throwable $error) {
    error_log('Error al consultar colegiados por categoría: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Colegiados por estado de habilitación
|--------------------------------------------------------------------------
*/

$porEstadoHabilitacion = ['labels' => [], 'valores' => []];

try {
    $sql = '
        SELECT eh.esthab_nombre, COUNT(c.col_id) AS total
        FROM ESTADO_HABILITACION eh
        LEFT JOIN COLEGIADO c ON c.esthab_id = eh.esthab_id
        GROUP BY eh.esthab_id, eh.esthab_nombre
        ORDER BY total DESC
    ';

    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $porEstadoHabilitacion['labels'][] = $fila['esthab_nombre'];
        $porEstadoHabilitacion['valores'][] = (int) $fila['total'];
    }
} catch (Throwable $error) {
    error_log('Error al consultar colegiados por estado de habilitación: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Incorporaciones por mes (últimos 6 meses, sin huecos)
|--------------------------------------------------------------------------
*/

$incorporacionesPorMes = [];

try {
    $sql = "
        SELECT DATE_FORMAT(col_fecha_registro, '%Y-%m') AS ym, COUNT(*) AS total
        FROM COLEGIADO
        WHERE col_fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
        GROUP BY ym
    ";

    $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $incorporacionesPorMes = array_column($filas, 'total', 'ym');
} catch (Throwable $error) {
    error_log('Error al consultar incorporaciones por mes: ' . $error->getMessage());
}

$mesesLabelsColegiatura = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$tendenciaIncorporaciones = ['labels' => [], 'valores' => []];

for ($i = 5; $i >= 0; $i--) {
    $marca = date('Y-m', strtotime("-{$i} months"));
    $tendenciaIncorporaciones['labels'][] = $mesesLabelsColegiatura[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
    $tendenciaIncorporaciones['valores'][] = (int) ($incorporacionesPorMes[$marca] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Últimos colegiados incorporados
|--------------------------------------------------------------------------
*/

$ultimosColegiados = [];

try {
    $sql = "
        SELECT
            c.col_id,
            c.col_nro_registro_cpp,
            c.col_fecha_registro,
            cat.cat_nombre,
            eh.esthab_nombre,
            eh.esthab_abreviatura,
            p.per_nombres,
            p.per_ape_paterno,
            p.per_ape_materno
        FROM COLEGIADO c
        INNER JOIN PERSONA p ON p.per_id = c.per_id
        LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
        LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
        ORDER BY c.col_fecha_registro DESC, c.col_id DESC
        LIMIT 7
    ";

    $ultimosColegiados = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar los últimos colegiados incorporados: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Postulantes pendientes de incorporar (los 5 más antiguos)
|--------------------------------------------------------------------------
*/

$postulantesRecientes = [];

try {
    $sql = "
        SELECT
            tc.tc_id,
            tc.per_nro_dociden,
            TRIM(CONCAT_WS(' ', tc.per_nombres, tc.per_ape_paterno, tc.per_ape_materno)) AS nombre_completo,
            t.tra_fecha_creacion
        FROM TRAMITE_COLEGIATURA tc
        LEFT JOIN TRAMITE t ON t.tra_id = tc.tra_id
        WHERE tc.col_id IS NULL
        ORDER BY t.tra_fecha_creacion ASC, tc.tc_id ASC
        LIMIT 5
    ";

    $postulantesRecientes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar postulantes pendientes: ' . $error->getMessage());
}

/*
|--------------------------------------------------------------------------
| Accesos rápidos (curados a mano: son las 4 tareas más frecuentes de
| esta área, no todas las páginas del menú)
|--------------------------------------------------------------------------
*/

$accionesRapidas = [
    [
        'titulo' => 'Incorporar colegiados',
        'href' => $basePath . '/portal-admin/gestion_colegiado/incorporar_colegiados.php',
        'icono' => 'fa-solid fa-user-plus',
    ],
    [
        'titulo' => 'Sanciones',
        'href' => $basePath . '/portal-admin/gestion_colegiado/sanciones.php',
        'icono' => 'fa-solid fa-gavel',
    ],
    [
        'titulo' => 'Establecer requisitos',
        'href' => $basePath . '/portal-admin/gestion_colegiado/establecer_requisitos.php',
        'icono' => 'fa-solid fa-square-check',
    ],
    [
        'titulo' => 'Generar constancias',
        'href' => $basePath . '/portal-admin/gestion_colegiado/generar_constancias.php',
        'icono' => 'fa-solid fa-file-invoice',
    ],
];

function tiempoTranscurridoColegiatura(?string $fecha): string
{
    if ($fecha === null || $fecha === '') {
        return 'Sin fecha';
    }

    $diff = time() - strtotime($fecha);

    if ($diff < 0) {
        return 'Hoy';
    }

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

                                        <a href="<?= e($basePath . '/portal-admin/gestion_colegiado/incorporar_colegiados.php'); ?>" class="btn-edit">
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

<script src="<?= e($basePath); ?>/assets/js/vendor/chart.umd.min.js?v=<?= assetVersion($projectRoot . '/assets/js/vendor/chart.umd.min.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script>
    window.DASHBOARD_COLEGIATURA = {
        porCategoria: <?= json_encode($porCategoria, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        porEstadoHabilitacion: <?= json_encode($porEstadoHabilitacion, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
        tendencia: <?= json_encode($tendenciaIncorporaciones, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/colegiatura/dashboard.js?v=<?= assetVersion($projectRoot . '/assets/js/colegiatura/dashboard.js'); ?>"></script>
</body>

</html>