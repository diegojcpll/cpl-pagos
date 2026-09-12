<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| No es un catálogo nuevo: REQUISITO ya existe y ya se administra en
| Colegiatura > Administrar > Requisitos. Y REQUISITO_COLEGIADO (el
| cruce colegiado + requisito, con su propio estado cumplido/pendiente)
| también existe -- pero NINGÚN código del proyecto escribe en ella
| (confirmado por grep: solo api/gestion_colegiado/requisitos.php la
| LEE, para bloquear el borrado de un requisito en uso). Las 14 filas
| que ya tiene son datos de siembra (mysql_data.sql), no de una
| pantalla real. Esta página es esa pantalla que faltaba: marcar, por
| colegiado, qué requisitos de su expediente ya presentó.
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
        | GET: checklist de requisitos de un colegiado
        |--------------------------------------------------------------------------
        */

        case 'listar_por_colegiado':
            $colId = (int) ($_REQUEST['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            /*
             * Se listan los requisitos activos del catálogo -- más
             * cualquier requisito ya desactivado que este colegiado
             * tuviera marcado antes (visibilidad histórica, mismo
             * criterio que 'catalogos' en informaciones_laborales.php).
             */
            $sql = '
                SELECT
                    r.req_id, r.req_nombre_app, r.req_nombre_web, r.req_abreviatura, r.req_estado,
                    rc.rc_id, COALESCE(rc.rc_estado, 0) AS rc_estado
                FROM REQUISITO r
                LEFT JOIN requisito_colegiado rc ON rc.req_id = r.req_id AND rc.col_id = ?
                WHERE r.req_estado = 1 OR rc.rc_id IS NOT NULL
                ORDER BY r.req_nombre_app ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$colId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'req_id' => (int) $f['req_id'],
                    'req_nombre_app' => (string) $f['req_nombre_app'],
                    'req_nombre_web' => (string) $f['req_nombre_web'],
                    'req_abreviatura' => (string) $f['req_abreviatura'],
                    'req_inactivo' => (int) $f['req_estado'] === 0,
                    'cumplido' => (int) $f['rc_estado'] === 1,
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Requisitos obtenidos.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: marcar un requisito como cumplido/pendiente para un colegiado
        |--------------------------------------------------------------------------
        */

        case 'establecer':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $colId = (int) ($input['col_id'] ?? 0);
            $reqId = (int) ($input['req_id'] ?? 0);
            $cumplidoRaw = $input['cumplido'] ?? null;

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Colegiado no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtColegiado = $pdo->prepare('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1');
            $stmtColegiado->execute([$colId]);

            if (!$stmtColegiado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtRequisito = $pdo->prepare('SELECT req_id FROM REQUISITO WHERE req_id = ? LIMIT 1');
            $stmtRequisito->execute([$reqId]);

            if ($reqId <= 0 || !$stmtRequisito->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El requisito no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if (!is_bool($cumplidoRaw) && $cumplidoRaw !== 0 && $cumplidoRaw !== 1 && $cumplidoRaw !== '0' && $cumplidoRaw !== '1') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Estado no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // (bool) ya trata '0' como falso en PHP, igual que 0/false.
            $cumplido = ((bool) $cumplidoRaw) ? 1 : 0;

            $stmtExiste = $pdo->prepare('SELECT rc_id FROM requisito_colegiado WHERE col_id = ? AND req_id = ? LIMIT 1');
            $stmtExiste->execute([$colId, $reqId]);
            $existente = $stmtExiste->fetch(PDO::FETCH_ASSOC);

            if ($existente) {
                $pdo->prepare('UPDATE requisito_colegiado SET rc_estado = ? WHERE rc_id = ?')
                    ->execute([$cumplido, (int) $existente['rc_id']]);
            } else {
                $pdo->prepare('INSERT INTO requisito_colegiado (col_id, req_id, rc_estado) VALUES (?, ?, ?)')
                    ->execute([$colId, $reqId, $cumplido]);
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $cumplido ? 'Requisito marcado como cumplido.' : 'Requisito marcado como pendiente.',
                    'data' => ['col_id' => $colId, 'req_id' => $reqId, 'cumplido' => (bool) $cumplido],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Establecer requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Establecer requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
