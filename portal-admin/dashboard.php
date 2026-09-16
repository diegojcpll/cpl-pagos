<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../api/auth.php';
requireLogin('/login_admin.php');
requirePermission('dashboard', 'view');

require_once __DIR__ . '/partials/admin_menu.php';

function menuItemVisible(array $item): bool
{
    if (!empty($item['permission'])) {
        return hasPermission($item['permission']['mod'], $item['permission']['perm']);
    }

    if (!empty($item['children'])) {
        foreach ($item['children'] as $child) {
            if (menuItemVisible($child)) {
                return true;
            }
        }
        return false;
    }

    return true;
}

function getQuickActions(array $menu): array
{
    $actions = [];

    foreach ($menu as $item) {
        if ($item['key'] === 'dashboard') {
            continue;
        }

        if (!menuItemVisible($item)) {
            continue;
        }

        if (!empty($item['children'])) {
            foreach ($item['children'] as $child) {
                if (!empty($child['url']) && menuItemVisible($child)) {
                    $actions[] = [
                        'titulo' => $child['label'],
                        'href' => $child['url'],
                        'icono' => $child['icon'],
                    ];
                }
            }
        } elseif (!empty($item['url'])) {
            $actions[] = [
                'titulo' => $item['label'],
                'href' => $item['url'],
                'icono' => $item['icon'],
            ];
        }

        if (count($actions) >= 4) {
            break;
        }
    }

    return array_slice($actions, 0, 4);
}

$pdo = DB::connect();
/* =========================
   FUNCIONES AUXILIARES
========================= */
function tiempoTranscurrido($fecha)
{
    $diff = time() - strtotime($fecha);

    if ($diff < 60)
        return "Hace segundos";
    if ($diff < 3600)
        return "Hace " . floor($diff / 60) . " min";
    if ($diff < 86400)
        return "Hace " . floor($diff / 3600) . " horas";
    return "Hace " . floor($diff / 86400) . " días";
}

// Obtener conteos dinámicos de la base de datos
try {
    $countPub = $pdo->query("SELECT COUNT(*) FROM publicacion")->fetchColumn();
    $countMult = $pdo->query("SELECT COUNT(*) FROM multimedia")->fetchColumn();
    $countDoc = $pdo->query("SELECT COUNT(*) FROM documento_institucional")->fetchColumn();
    $countMes = $pdo->query("SELECT COUNT(*) FROM publicacion 
                             WHERE pub_estado = 'publicado' 
                             AND MONTH(pub_created_at) = MONTH(NOW()) 
                             AND YEAR(pub_created_at) = YEAR(NOW())")->fetchColumn();
} catch (Exception $e) {
    // En caso de error, mostrar 0 o manejar el error
    $countPub = 0;
    $countMult = 0;
    $countDoc = 0;
    $countMes = 0;
}

$pageTitle = 'Dashboard';
$currentSection = 'dashboard';
// Dashboard ahora vive dentro del ítem "Portal web" (ver admin_menu.php)
// en vez de ser un ítem de nivel superior -- sin currentSubsection el
// acordeón "Portal web" no se abría solo al entrar aquí.
$currentSubsection = 'dashboard';

$metricas = [
    [
        'titulo' => 'Total publicaciones',
        'valor' => $countPub,
        'icono' => 'fa-regular fa-file-lines',
        'variant' => 'gray',
    ],
    [
        'titulo' => 'Archivos multimedia',
        'valor' => $countMult,
        'icono' => 'fa-regular fa-image',
        'variant' => 'green',
    ],
    [
        'titulo' => 'Documentos',
        'valor' => $countDoc,
        'icono' => 'fa-regular fa-folder-open',
        'variant' => 'yellow',
    ],
    [
        'titulo' => 'Publicaciones este mes',
        'valor' => $countMes,
        'icono' => 'fa-regular fa-calendar',
        'variant' => 'cyan',
    ],
];

$publicaciones = [];

try {
    $sql = "SELECT 
                p.pub_id,
                p.pub_titulo,
                p.pub_estado,
                p.pub_created_at,
                tc.tc_nombre AS tipo,
                COALESCE(u.usu_nombre_usuario, 'Sistema') AS autor
            FROM publicacion p
            INNER JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
            LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
            ORDER BY p.pub_created_at DESC
            LIMIT 7";

    $stmt = $pdo->query($sql);
    $publicaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log('Error al consultar publicaciones recientes (dashboard): ' . $e->getMessage());
}

// Iconos por tipo de accion
$accionIconos = [
    'creacion' => 'fa-regular fa-file',
    'edicion' => 'fa-regular fa-pen-to-square',
    'programado' => 'fa-regular fa-clock',
];

// Labels de estado
$estadoLabels = [
    'publicado' => 'Publicado',
    'borrador' => 'Borrador',
    'programado' => 'Programado',
];

$acciones_rapidas = getQuickActions($adminMenu);

$programados = [];
try {
    $sql = "SELECT p.pub_id, p.pub_titulo, tc.tc_nombre AS tipo,
               p.pub_fecha_pub
        FROM publicacion p
        INNER JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
        WHERE p.pub_estado = 'programado'
          AND p.pub_fecha_pub > NOW()
        ORDER BY p.pub_fecha_pub ASC
        LIMIT 5";

    $stmt = $pdo->query($sql);
    $programados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $programados = [];
}

$status_counts = [
    'publicado' => 0,
    'borrador' => 0,
    'programado' => 0,
];

try {
    $sql = "SELECT pub_estado, COUNT(*) as total FROM publicacion GROUP BY pub_estado";
    $stmt = $pdo->query($sql);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (isset($status_counts[$row['pub_estado']])) {
            $status_counts[$row['pub_estado']] = (int) $row['total'];
        }
    }
} catch (Exception $e) {
    // Manejar error si es necesario
}

$total_publicaciones = array_sum($status_counts);

$tipo_labels = [
    'publicado' => 'Publicado',
    'borrador' => 'Borrador',
    'programado' => 'Programado',
];

$status_variants = [
    'publicado' => 'noticia', // Usamos variantes existentes para colores
    'borrador' => 'documento',
    'programado' => 'comunicado',
];
?>

<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/partials/admin_head.php'; ?>

<body>
    <?php require_once __DIR__ . '/partials/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">

        <?php require_once __DIR__ . '/partials/admin_sidebar.php'; ?>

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
                                        <!-- Izquierda: icono + contenido -->
                                        <div class="recent-item__left">
                                            <div class="recent-item__action-icon">
                                                <i class="<?php echo htmlspecialchars($icono); ?>"></i>
                                            </div>
                                            <div class="recent-item__content">
                                                <p class="recent-item__title">
                                                    <?php echo htmlspecialchars($pub['pub_titulo']); ?></p>
                                                <p class="recent-item__meta">
                                                    <span><?php echo htmlspecialchars($pub['autor']); ?></span>
                                                    <span>-</span>
                                                    <span><?php echo htmlspecialchars($pub['tipo']); ?></span>
                                                </p>
                                                <p class="recent-item__date">
                                                    <i class="fa-regular fa-clock"></i>
                                                    <span>
                                                        <?php
                                                        echo !empty($pub['pub_created_at'])
                                                            ? htmlspecialchars(tiempoTranscurrido($pub['pub_created_at']))
                                                            : 'Sin fecha';
                                                        ?>
                                                    </span>
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Derecha: status chip -->
                                        <span
                                            class="status-chip status-chip--<?php echo htmlspecialchars($pub['pub_estado']); ?>">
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
                                            <!-- Izquierda -->
                                            <div class="scheduled-item__left">
                                                <div class="scheduled-item__icon">
                                                    <i class="fa-regular fa-clock"></i>
                                                </div>
                                                <div class="scheduled-item__content">
                                                    <p class="scheduled-item__title">
                                                        <?php echo htmlspecialchars($prog['pub_titulo']); ?></p>
                                                    <p class="scheduled-item__type">
                                                        <?php echo htmlspecialchars($prog['tipo']); ?></p>
                                                    <p class="scheduled-item__date">
                                                        <i class="fa-regular fa-calendar"></i>
                                                        <span><?php echo date('d F Y, H:i', strtotime($prog['pub_fecha_pub'])); ?></span>
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Boton Editar -->
                                            <a href="<?php echo $basePath . '/portal-admin/gestion_contenido/publicaciones.php?edit=' . $prog['pub_id']; ?>"
                                                class="btn-edit">
                                                <i class="fa-regular fa-pen-to-square"></i>
                                                <span>Editar</span>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div><!-- /admin-dashboard-side -->
                </div><!-- /admin-dashboard-main-side -->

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
                                <!-- Barra + titulo -->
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

                                <!-- Type chip -->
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

    <script src="<?php echo BASE_PATH; ?>/assets/js/shared/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
</body>

</html>