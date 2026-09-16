<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Reporte: Pagos del colegiado (Pagos > Colegiado > Reportes)
|--------------------------------------------------------------------------
|
| Incluye deudas/pagos de conceptos de colegiatura (código COL-*, ver
| CONCEPTO_COBRO). Mismo criterio que reportes_colegiado.php: PDO +
| admin_reporte.php.
|
| Un DETALLE_PAGO puede repartir un mismo PAGO entre varias DEUDA (la
| propia siembra de datos ya tiene un pago que cubre 3 deudas a la
| vez) -- por eso "Últimos pagos" lista por DETALLE_PAGO (un pago que
| cubrió 2 deudas aparece 2 veces, una por cada una) y no por PAGO.
*/

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../core/db.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('reportes_pagos_colegiado', 'view');

$pageTitle = 'Reportes';
$currentSection = 'pagos';
$currentSubsection = 'reportes_pagos_colegiado';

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

if (!function_exists('formatearMonto')) {
    function formatearMonto(float|string|null $valor): string
    {
        return 'S/ ' . number_format((float) $valor, 2);
    }
}

$pdo = DB::connect();

$totalGenerado = (float) $pdo->query("
    SELECT COALESCE(SUM(d.deu_monto_original), 0)
    FROM DEUDA d
    INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
    WHERE cc.conc_codigo LIKE 'COL-%'
")->fetchColumn();

$totalSaldo = (float) $pdo->query("
    SELECT COALESCE(SUM(d.deu_saldo), 0)
    FROM DEUDA d
    INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
    WHERE cc.conc_codigo LIKE 'COL-%'
")->fetchColumn();

$totalPagado = $totalGenerado - $totalSaldo;

$porConcepto = [];
$stmt = $pdo->query("
    SELECT cc.conc_nombre, COUNT(*) AS total, COALESCE(SUM(d.deu_monto_original), 0) AS monto
    FROM DEUDA d
    INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
    WHERE cc.conc_codigo LIKE 'COL-%'
    GROUP BY cc.conc_nombre
    ORDER BY monto DESC
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $porConcepto[] = [e($fila['conc_nombre'] ?? 'Sin concepto'), (int) $fila['total'], formatearMonto($fila['monto'])];
}

$ultimosPagos = [];
$stmt = $pdo->query("
    SELECT p.pago_fecha, per.per_ape_paterno, per.per_ape_materno, per.per_nombres, per.per_razon_social,
           dp.dp_monto_pagado, fp.fp_nombre
    FROM DETALLE_PAGO dp
    INNER JOIN PAGO p ON p.pago_id = dp.pago_id
    INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
    INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
    LEFT JOIN PERSONA per ON per.per_id = p.per_id
    LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
    WHERE cc.conc_codigo LIKE 'COL-%'
    ORDER BY p.pago_fecha DESC
    LIMIT 15
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));
    $nombre = $razonSocial !== ''
        ? $razonSocial
        : trim(trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? '')) . ', ' . ($fila['per_nombres'] ?? ''), ', ');

    $timestamp = !empty($fila['pago_fecha']) ? strtotime((string) $fila['pago_fecha']) : false;

    $ultimosPagos[] = [
        $timestamp !== false ? date('d/m/Y', $timestamp) : '-',
        '<strong>' . e($nombre !== '' ? $nombre : 'Sin nombre') . '</strong>',
        formatearMonto($fila['dp_monto_pagado']),
        e($fila['fp_nombre'] ?? '-'),
    ];
}

$config = [
    'breadcrumbArea' => 'Pagos',
    'breadcrumbGroup' => 'Colegiado',
    'breadcrumbLabel' => 'Reportes',
    'titulo' => 'Reportes de pagos del colegiado',
    'subtitulo' => 'Deudas y pagos generados por conceptos de colegiatura.',

    'stats' => [
        ['icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Total generado', 'num' => formatearMonto($totalGenerado), 'variant' => 'gray'],
        ['icon' => 'fa-solid fa-check', 'label' => 'Total pagado', 'num' => formatearMonto($totalPagado), 'variant' => 'green'],
        ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'Saldo pendiente', 'num' => formatearMonto($totalSaldo), 'variant' => 'yellow'],
    ],

    'secciones' => [
        [
            'titulo' => 'Deudas por concepto',
            'icono' => 'fa-solid fa-file-invoice-dollar',
            'headers' => ['Concepto', 'Cantidad', 'Monto generado'],
            'filas' => $porConcepto,
        ],
        [
            'titulo' => 'Últimos pagos',
            'icono' => 'fa-solid fa-money-check-dollar',
            'headers' => ['Fecha', 'Colegiado / Persona', 'Monto pagado', 'Forma de pago'],
            'filas' => $ultimosPagos,
        ],
    ],
];

require __DIR__ . '/../partials/admin_reporte.php';
