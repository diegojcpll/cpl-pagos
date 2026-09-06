<?php

declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'msg' => 'La sesión ha finalizado.',
        'data' => []
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

try {
    $pdo = DB::connect();

    switch ($action) {
        case 'listar':
            $sql = 'SELECT f.fam_id, f.fam_apenom AS nombre, vf.vf_nombre AS vinculo, f.fam_estado AS estado FROM familiar f LEFT JOIN vinculo_familiar vf ON vf.vf_id = f.vf_id ORDER BY f.fam_id ASC';
            $stmt = $pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];
            foreach ($rows as $row) {
                $data[] = [
                    'id' => (int) ($row['fam_id'] ?? 0),
                    'nombre' => trim((string) ($row['nombre'] ?? '')),
                    'vinculo' => trim((string) ($row['vinculo'] ?? '')),
                    'estado' => (int) ($row['estado'] ?? 0),
                ];
            }

            echo json_encode([
                'ok' => true,
                'msg' => 'Registros obtenidos correctamente.',
                'data' => $data,
                'total' => count($data),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        default:
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'msg' => 'Acción no válida.',
                'data' => []
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'msg' => $e->getMessage(),
        'data' => []
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

