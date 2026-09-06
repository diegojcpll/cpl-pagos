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
            $sql = 'SELECT cdl_id, cdl_razon_social_sunat AS razon_social, cdl_email AS email, cdl_telefono AS telefono, cdl_celular AS celular, cdl_horario_atencion AS horario, cdl_estado AS estado FROM cdl_datos_generales ORDER BY cdl_id ASC';
            $stmt = $pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];
            foreach ($rows as $row) {
                $data[] = [
                    'id' => (int) ($row['cdl_id'] ?? 0),
                    'razonSocial' => trim((string) ($row['razon_social'] ?? '')),
                    'email' => trim((string) ($row['email'] ?? '')),
                    'telefono' => trim((string) ($row['telefono'] ?? '')),
                    'celular' => trim((string) ($row['celular'] ?? '')),
                    'horario' => trim((string) ($row['horario'] ?? '')),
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

