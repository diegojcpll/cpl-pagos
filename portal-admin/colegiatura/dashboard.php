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

$pageTitle = 'Dashboard de Colegiatura';
$currentSection = 'colegiado';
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

$porCategoria = [];

try {
    $sql = '
        SELECT cat.cat_nombre, COUNT(c.col_id) AS total
        FROM CATEGORIA cat
        LEFT JOIN COLEGIADO c ON c.cat_id = cat.cat_id
        GROUP BY cat.cat_id, cat.cat_nombre
        ORDER BY cat.cat_nombre ASC
    ';

    $porCategoria = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $error) {
    error_log('Error al consultar colegiados por categoría: ' . $error->getMessage());
}

// Colores reutilizados de .type-chip (ver admin.css) -- no son
// "de publicaciones", son simplemente 4 acentos de color ya definidos.
$variantesCategoria = ['noticia', 'comunicado', 'evento', 'boletin', 'documento', 'galeria'];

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
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Colegiatura</span>
            </nav>

            <header class="admin-page__header">
                <h1>
                    <i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i>
                    Dashboard de Colegiatura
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

            <!-- ======= DISTRIBUCIÓN POR CATEGORÍA ======= -->
            <div class="admin-panel">
                <h3 class="admin-panel__title">Colegiados por categoría</h3>
                <p class="admin-panel__subtitle">Distribución del padrón según el Art. 17 del Estatuto</p>

                <div class="view-stats-list">
                    <?php if (empty($porCategoria)): ?>
                        <p class="empty-state">No hay categorías registradas.</p>
                    <?php else: ?>
                        <?php foreach ($porCategoria as $indice => $fila):
                            $cantidad = (int) $fila['total'];
                            $pct = $totalColegiados > 0 ? round(($cantidad / $totalColegiados) * 100) : 0;
                            $variant = $variantesCategoria[$indice % count($variantesCategoria)];
                            ?>
                            <div class="view-stat-item">
                                <div class="view-stat-item__main">
                                    <p class="view-stat-item__title"><?= e($fila['cat_nombre']); ?></p>
                                    <div class="view-stat-item__bar-row">
                                        <div class="progress-bar">
                                            <div class="progress-bar__fill" style="width: <?= (int) $pct; ?>%"></div>
                                        </div>
                                        <span class="view-stat-item__views">
                                            <?= e($cantidad); ?> colegiados (<?= (int) $pct; ?>%)
                                        </span>
                                    </div>
                                </div>

                                <span class="type-chip type-chip--<?= e($variant); ?>">
                                    <?= e($fila['cat_nombre']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </section>
</div>

<script src="<?= e($basePath); ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
</body>
</html>
