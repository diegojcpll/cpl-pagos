<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/redes_sociales.php -- PDO vía core/db.php,
| isLoggedIn() con 401 JSON (es un endpoint AJAX, no redirect),
| hasPermission() por acción con 403 JSON.
|
| CDL_REDES_SOCIALES son los enlaces reales del colegio hacia cada red
| social del catálogo (FK cdl_id -> CDL_DATOS_GENERALES, FK rs_id ->
| REDES_SOCIALES). Nadie referencia cdlrs_id como FK, así que "eliminar"
| no necesita bloqueo por relaciones.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';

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

$accionesPorPermiso = [
    'view' => ['listar', 'cdls', 'redes'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('cdl_redes_sociales', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar enlaces (con nombre de colegio y red social ya resueltos)
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    cr.cdlrs_id, cr.cdl_id, cr.rs_id, cr.cdlrs_enlace, cr.cdlrs_estado,
                    COALESCE(c.cdl_nombre, \'\') AS cdl_nombre,
                    COALESCE(r.rs_nombre, \'\') AS rs_nombre
                FROM CDL_REDES_SOCIALES cr
                LEFT JOIN CDL_DATOS_GENERALES c ON c.cdl_id = cr.cdl_id
                LEFT JOIN REDES_SOCIALES r ON r.rs_id = cr.rs_id
                ORDER BY c.cdl_nombre ASC, r.rs_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $enlaces = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['cdlrs_estado'] ?? '0');

                $enlaces[] = [
                    'id' => (int) $fila['cdlrs_id'],
                    'cdlId' => (int) $fila['cdl_id'],
                    'cdlNombre' => trim((string) ($fila['cdl_nombre'] ?? '')),
                    'rsId' => (int) $fila['rs_id'],
                    'rsNombre' => trim((string) ($fila['rs_nombre'] ?? '')),
                    'enlace' => trim((string) ($fila['cdlrs_enlace'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Enlaces obtenidos correctamente.', 'data' => $enlaces, 'total' => count($enlaces)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: colegios disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'cdls':
            $filas = $pdo->query('SELECT cdl_id, cdl_nombre FROM CDL_DATOS_GENERALES ORDER BY cdl_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            $cdls = array_map(static fn (array $fila): array => [
                'id' => (int) $fila['cdl_id'],
                'nombre' => trim((string) ($fila['cdl_nombre'] ?? '')),
            ], $filas);

            echo json_encode(['ok' => true, 'msg' => 'Colegios obtenidos correctamente.', 'data' => $cdls], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: redes sociales disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'redes':
            $filas = $pdo->query('SELECT rs_id, rs_nombre FROM REDES_SOCIALES ORDER BY rs_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            $redes = array_map(static fn (array $fila): array => [
                'id' => (int) $fila['rs_id'],
                'nombre' => trim((string) ($fila['rs_nombre'] ?? '')),
            ], $filas);

            echo json_encode(['ok' => true, 'msg' => 'Redes sociales obtenidas correctamente.', 'data' => $redes], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear enlace
        |--------------------------------------------------------------------------
        */

        case 'crear':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $cdlId = (int) ($input['cdl_id'] ?? 0);
            $rsId = (int) ($input['rs_id'] ?? 0);
            $enlace = trim((string) ($input['cdlrs_enlace'] ?? ''));
            $estado = !empty($input['cdlrs_estado']) ? '1' : '0';

            if ($cdlId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona un colegio.', 'errors' => ['cdl_id' => 'Selecciona un colegio.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($rsId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona una red social.', 'errors' => ['rs_id' => 'Selecciona una red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($enlace, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El enlace ingresado es demasiado largo.', 'errors' => ['cdlrs_enlace' => 'El enlace admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // Evita registrar dos veces la misma red social para el mismo
            // colegio -- el formulario original no lo impedía, pero
            // duplicarlo no tiene sentido de negocio (un colegio no tiene
            // dos Facebook). Mismo criterio de "nombre único" ya aplicado
            // en el resto de catálogos del sistema.
            $stmtDuplicado = $pdo->prepare('SELECT cdlrs_id FROM CDL_REDES_SOCIALES WHERE cdl_id = ? AND rs_id = ? LIMIT 1');
            $stmtDuplicado->execute([$cdlId, $rsId]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Este colegio ya tiene un enlace registrado para esta red social.', 'errors' => ['rs_id' => 'Ya existe un enlace para esta red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO CDL_REDES_SOCIALES (cdl_id, rs_id, cdlrs_enlace, cdlrs_estado) VALUES (?, ?, ?, ?)');
            $stmtCrear->execute([$cdlId, $rsId, $enlace, $estado]);

            $enlaceId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Enlace registrado correctamente.', 'data' => ['id' => $enlaceId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar enlace
        |--------------------------------------------------------------------------
        */

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $enlaceId = (int) ($input['cdlrs_id'] ?? 0);
            $cdlId = (int) ($input['cdl_id'] ?? 0);
            $rsId = (int) ($input['rs_id'] ?? 0);
            $enlace = trim((string) ($input['cdlrs_enlace'] ?? ''));
            $estado = !empty($input['cdlrs_estado']) ? '1' : '0';

            if ($enlaceId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El enlace seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT cdlrs_id FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ? LIMIT 1');
            $stmtExiste->execute([$enlaceId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El enlace no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($cdlId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona un colegio.', 'errors' => ['cdl_id' => 'Selecciona un colegio.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($rsId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona una red social.', 'errors' => ['rs_id' => 'Selecciona una red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($enlace, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El enlace ingresado es demasiado largo.', 'errors' => ['cdlrs_enlace' => 'El enlace admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT cdlrs_id FROM CDL_REDES_SOCIALES WHERE cdlrs_id <> ? AND cdl_id = ? AND rs_id = ? LIMIT 1');
            $stmtDuplicado->execute([$enlaceId, $cdlId, $rsId]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Este colegio ya tiene otro enlace registrado para esta red social.', 'errors' => ['rs_id' => 'Ya existe otro enlace para esta red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE CDL_REDES_SOCIALES SET cdl_id = ?, rs_id = ?, cdlrs_enlace = ?, cdlrs_estado = ? WHERE cdlrs_id = ?');
            $stmtActualizar->execute([$cdlId, $rsId, $enlace, $estado, $enlaceId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Enlace actualizado correctamente.', 'data' => ['id' => $enlaceId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar enlace
        |--------------------------------------------------------------------------
        */

        case 'cambiar_estado':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $enlaceId = (int) ($input['cdlrs_id'] ?? 0);

            if ($enlaceId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El enlace seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT cdlrs_id, cdlrs_estado FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ? LIMIT 1');
            $stmtActual->execute([$enlaceId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El enlace no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['cdlrs_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE CDL_REDES_SOCIALES SET cdlrs_estado = ? WHERE cdlrs_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $enlaceId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Enlace activado correctamente.' : 'Enlace desactivado correctamente.', 'data' => [
                    'id' => $enlaceId,
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar enlace
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $enlaceId = (int) ($input['cdlrs_id'] ?? 0);

            if ($enlaceId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El enlace seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtEnlace = $pdo->prepare('SELECT cdlrs_id FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ? LIMIT 1');
            $stmtEnlace->execute([$enlaceId]);

            if (!$stmtEnlace->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El enlace no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // A diferencia de aseguradora/redes_sociales, nadie referencia
            // cdlrs_id como FK -- no hace falta bloquear por relaciones.
            $stmtEliminar = $pdo->prepare('DELETE FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ?');
            $stmtEliminar->execute([$enlaceId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del enlace.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Enlace eliminado correctamente.', 'data' => ['id' => $enlaceId, 'puede_eliminar' => true]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en CDL Redes Sociales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en CDL Redes Sociales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
