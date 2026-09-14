<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Reporte: Colegiatura (Colegiatura > Reportes)
|--------------------------------------------------------------------------
|
| Rellena el cascarón deshabilitado "Reportes" del módulo Colegiatura.
| Mismo criterio que reportes_colegiado.php: PDO + admin_reporte.php.
*/

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../core/db.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('reportes_colegiatura', 'view');

$pageTitle = 'Reportes de colegiatura';
$currentSection = 'colegiatura';
$currentSubsection = 'reportes_colegiatura';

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

$totalReq = (int) $pdo->query('SELECT COUNT(*) FROM REQUISITO_COLEGIADO')->fetchColumn();
$cumplidos = (int) $pdo->query('SELECT COUNT(*) FROM REQUISITO_COLEGIADO WHERE rc_estado = 1')->fetchColumn();
$pendientes = $totalReq - $cumplidos;

$porRequisito = [];
$stmt = $pdo->query('
    SELECT r.req_nombre_web,
           SUM(CASE WHEN rc.rc_estado = 1 THEN 1 ELSE 0 END) AS cumplidos,
           SUM(CASE WHEN rc.rc_estado <> 1 THEN 1 ELSE 0 END) AS pendientes
    FROM REQUISITO_COLEGIADO rc
    LEFT JOIN REQUISITO r ON r.req_id = rc.req_id
    GROUP BY r.req_nombre_web
    ORDER BY pendientes DESC
');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $porRequisito[] = [
        e($fila['req_nombre_web'] ?? 'Sin requisito'),
        '<span class="status-badge status-badge--active">' . (int) $fila['cumplidos'] . '</span>',
        '<span class="status-badge status-badge--inactive">' . (int) $fila['pendientes'] . '</span>',
    ];
}

$porAnio = [];
$stmt = $pdo->query('
    SELECT YEAR(col_fecha_registro) AS anio, COUNT(*) AS total
    FROM COLEGIADO
    WHERE col_fecha_registro IS NOT NULL
    GROUP BY YEAR(col_fecha_registro)
    ORDER BY anio DESC
');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $porAnio[] = [e((string) $fila['anio']), '<strong>' . (int) $fila['total'] . '</strong>'];
}

$config = [
    'breadcrumbArea' => 'Colegiatura',
    'breadcrumbLabel' => 'Reportes',
    'titulo' => 'Reportes de colegiatura',
    'subtitulo' => 'Cumplimiento de requisitos e incorporaciones por año.',

    'stats' => [
        ['icon' => 'fa-solid fa-list-check', 'label' => 'Requisitos asignados', 'num' => $totalReq, 'variant' => 'gray'],
        ['icon' => 'fa-solid fa-check', 'label' => 'Cumplidos', 'num' => $cumplidos, 'variant' => 'green'],
        ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'Pendientes', 'num' => $pendientes, 'variant' => 'yellow'],
    ],

    'secciones' => [
        [
            'titulo' => 'Cumplimiento por requisito',
            'icono' => 'fa-solid fa-clipboard-check',
            'headers' => ['Requisito', 'Cumplidos', 'Pendientes'],
            'filas' => $porRequisito,
        ],
        [
            'titulo' => 'Colegiados incorporados por año',
            'icono' => 'fa-solid fa-calendar',
            'headers' => ['Año', 'Total'],
            'filas' => $porAnio,
        ],
    ],
];

require __DIR__ . '/../partials/admin_reporte.php';
