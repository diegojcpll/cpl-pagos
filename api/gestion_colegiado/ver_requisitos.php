<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Hermano de sólo lectura de establecer_requisitos.php: ese endpoint
| permite marcar/desmarcar (mutar) el checklist de un colegiado uno a
| la vez; este es la contraparte "Ver" -- deliberadamente NO expone
| ninguna acción de escritura (a diferencia de simplemente ocultar el
| botón en el HTML), para que el límite entre "Establecer" y "Ver" sea
| real también a nivel de API, no solo de interfaz.
|
| Mismo patrón que api/gestion_colegiado/categorias.php (la referencia
| de arquitectura): solo isLoggedIn(), sin hasPermission() todavía --
| ningún módulo del área 'colegiatura' lo usa aún.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados (con su avance de requisitos cumplidos)
        |--------------------------------------------------------------------------
        */

        case 'listar_colegiados':
            $totalActivos = (int) $pdo->query('SELECT COUNT(*) FROM REQUISITO WHERE req_estado = 1')->fetchColumn();

            $sql = '
                SELECT
                    c.col_id,
                    c.col_nro_registro_cpp,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nombres,
                    SUM(CASE WHEN rc.rc_estado = 1 THEN 1 ELSE 0 END) AS cumplidos
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN requisito_colegiado rc ON rc.col_id = c.col_id
                GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                if ($nombreCompleto === ',') {
                    $nombreCompleto = 'Colegiado #' . $f['col_id'];
                }

                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto,
                    'cumplidos' => (int) $f['cumplidos'],
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Colegiados listados.',
                    'data' => $data,
                    'total' => count($data),
                    'total_requisitos_activos' => $totalActivos,
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: checklist de requisitos de un colegiado (solo lectura)
        |--------------------------------------------------------------------------
        */

        case 'obtener_detalle':
            $colId = (int) ($_REQUEST['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtColegiado = $pdo->prepare('
                SELECT c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                WHERE c.col_id = ?
                LIMIT 1
            ');
            $stmtColegiado->execute([$colId]);
            $colegiado = $stmtColegiado->fetch(PDO::FETCH_ASSOC);

            if (!$colegiado) {
                http_response_code(404);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // Mismo criterio de visibilidad que establecer_requisitos.php:
            // requisitos activos del catálogo, más cualquiera ya
            // desactivado que este colegiado tuviera marcado antes.
            $sql = '
                SELECT
                    r.req_id, r.req_nombre_app, r.req_nombre_web, r.req_abreviatura, r.req_estado,
                    COALESCE(rc.rc_estado, 0) AS rc_estado
                FROM REQUISITO r
                LEFT JOIN requisito_colegiado rc ON rc.req_id = r.req_id AND rc.col_id = ?
                WHERE r.req_estado = 1 OR rc.rc_id IS NOT NULL
                ORDER BY r.req_nombre_app ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$colId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $requisitos = [];

            foreach ($filas as $f) {
                $requisitos[] = [
                    'req_id' => (int) $f['req_id'],
                    'req_nombre_app' => (string) $f['req_nombre_app'],
                    'req_nombre_web' => (string) $f['req_nombre_web'],
                    'req_abreviatura' => (string) $f['req_abreviatura'],
                    'req_inactivo' => (int) $f['req_estado'] === 0,
                    'cumplido' => (int) $f['rc_estado'] === 1,
                ];
            }

            $nombreCompleto = trim(
                ($colegiado['per_ape_paterno'] ?? '') . ' ' . ($colegiado['per_ape_materno'] ?? '') . ', ' . ($colegiado['per_nombres'] ?? '')
            );

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Checklist obtenido.',
                    'data' => [
                        'col_id' => (int) $colegiado['col_id'],
                        'num_colegiatura' => trim((string) ($colegiado['col_nro_registro_cpp'] ?? (string) $colegiado['col_id'])),
                        'nombre_colegiado' => $nombreCompleto !== ',' ? $nombreCompleto : ('Colegiado #' . $colegiado['col_id']),
                        'requisitos' => $requisitos,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Ver requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Ver requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
