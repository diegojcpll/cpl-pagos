<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Reporte: Colegiado (Colegiado > Reportes)
|--------------------------------------------------------------------------
|
| Rellena el cascarón deshabilitado "Reportes" del módulo Colegiado.
| Reporte de solo lectura -- toda la consulta va por PDO (core/db.php),
| igual que el resto del proyecto; se apoya en
| portal-admin/partials/admin_reporte.php para el layout (tarjetas de
| métricas + tablas), que a su vez es agnóstico de cómo se calculó el
| dato.
*/

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../core/db.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('reportes_colegiado', 'view');

$pageTitle = 'Reportes de colegiado';
$currentSection = 'colegiado';
$currentSubsection = 'reportes_colegiado';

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

$totalColegiados = (int) $pdo->query('SELECT COUNT(*) FROM COLEGIADO')->fetchColumn();

// esthab_id no es un booleano "habilitado/no habilitado" fijo (hay
// varios estados: Habilitado, Suspendido, Expulsado, etc.) -- se
// resuelve el id de "Habilitado" por su abreviatura, mismo criterio
// que api/gestion_colegiado/sanciones.php, en vez de asumir que
// siempre es el id 1.
$idHabilitado = $pdo->query("SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = 'HAB' LIMIT 1")->fetchColumn();

$habilitados = 0;
if ($idHabilitado !== false) {
    $stmtHabilitados = $pdo->prepare('SELECT COUNT(*) FROM COLEGIADO WHERE esthab_id = ?');
    $stmtHabilitados->execute([(int) $idHabilitado]);
    $habilitados = (int) $stmtHabilitados->fetchColumn();
}

$noHabilitados = $totalColegiados - $habilitados;

$porCategoria = [];
$stmt = $pdo->query('
    SELECT cat.cat_nombre, COUNT(*) AS total
    FROM COLEGIADO c LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
    GROUP BY cat.cat_nombre
    ORDER BY total DESC
');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $porCategoria[] = [e($fila['cat_nombre'] ?? 'Sin categoría'), '<strong>' . (int) $fila['total'] . '</strong>'];
}

$porGrado = [];
$stmt = $pdo->query('
    SELECT ga.ga_nombre, COUNT(*) AS total
    FROM COLEGIADO c LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = c.ga_id
    GROUP BY ga.ga_nombre
    ORDER BY total DESC
');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $porGrado[] = [e($fila['ga_nombre'] ?? 'Sin grado académico'), '<strong>' . (int) $fila['total'] . '</strong>'];
}

$config = [
    'breadcrumbArea' => 'Colegiado',
    'breadcrumbLabel' => 'Reportes',
    'titulo' => 'Reportes de colegiado',
    'subtitulo' => 'Resumen de los colegiados registrados en el sistema.',

    'stats' => [
        ['icon' => 'fa-solid fa-user-graduate', 'label' => 'Total colegiados', 'num' => $totalColegiados, 'variant' => 'gray'],
        ['icon' => 'fa-solid fa-check', 'label' => 'Habilitados', 'num' => $habilitados, 'variant' => 'green'],
        ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'No habilitados', 'num' => $noHabilitados, 'variant' => 'yellow'],
    ],

    'secciones' => [
        [
            'titulo' => 'Colegiados por categoría',
            'icono' => 'fa-solid fa-tags',
            'headers' => ['Categoría', 'Total'],
            'filas' => $porCategoria,
        ],
        [
            'titulo' => 'Colegiados por grado académico',
            'icono' => 'fa-solid fa-graduation-cap',
            'headers' => ['Grado académico', 'Total'],
            'filas' => $porGrado,
        ],
    ],
];

require __DIR__ . '/../partials/admin_reporte.php';
