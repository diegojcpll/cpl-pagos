<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

// Devuelve nombres, DNI y fotos de colegiados: solo quien administra Comisiones.
requireApiPermission([
    ['mod' => 'comisiones', 'perm' => 'view'],
    ['mod' => 'comisiones', 'perm' => 'create'],
    ['mod' => 'comisiones', 'perm' => 'edit'],
]);

$pdo = DB::connect();
$action = $_GET['action'] ?? '';

switch ($action) {

    case 'colegiados':
        $rows = $pdo->query("
            SELECT c.col_id,
                   CONCAT(TRIM(p.per_nombres),' ',TRIM(p.per_ape_paterno),' ',TRIM(p.per_ape_materno)) AS nombre_completo,
                   p.per_nro_dociden,
                   p.per_foto
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            ORDER BY p.per_nombres, p.per_ape_paterno, p.per_ape_materno
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows]);
        break;

    case 'cargos':
        $rows = $pdo->query("
            SELECT cargo_id, cargo_nombre
            FROM CARGO
            WHERE cargo_estado = 1
            ORDER BY cargo_id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows]);
        break;

    case 'periodos':
        $rows = $pdo->query("
            SELECT perio_id, perio_nombre
            FROM PERIODO
            WHERE perio_estado = 1
            ORDER BY perio_nombre DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $rows]);
        break;

    default:
        echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
}
