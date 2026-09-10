<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php / api/ubigeo.php -- PDO vía
| core/db.php, isLoggedIn() con 401 JSON, hasPermission() por acción con
| 403 JSON. TRABAJADOR.tra_id tiene una FK real desde PAGO
| (fk_pago_tra_id) -- "eliminar" bloquea contando esa relación, igual
| que categorias.php/aseguradora.php/ubigeo.php.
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
    'view' => ['listar'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('trabajador', $permiso)) {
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
        | GET: listar trabajadores
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT tra_id, tra_apellidos_nombres, tra_nro_dociden, tra_estado
                FROM TRABAJADOR
                ORDER BY tra_apellidos_nombres ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $trabajadores = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['tra_estado'] ?? '0');

                $trabajadores[] = [
                    'id' => (int) $fila['tra_id'],
                    'nombre' => trim((string) ($fila['tra_apellidos_nombres'] ?? '')),
                    'documento' => trim((string) ($fila['tra_nro_dociden'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Trabajadores obtenidos correctamente.', 'data' => $trabajadores, 'total' => count($trabajadores)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear trabajador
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['tra_apellidos_nombres'] ?? ''))) ?? '';
            $documento = trim((string) ($input['tra_nro_dociden'] ?? ''));
            $estado = !empty($input['tra_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Los apellidos y nombres son obligatorios.', 'errors' => ['tra_apellidos_nombres' => 'Ingresa los apellidos y nombres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['tra_apellidos_nombres' => 'Admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($documento !== '' && !preg_match('/^\d{6,15}$/', $documento)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El número de documento no es válido.', 'errors' => ['tra_nro_dociden' => 'Ingresa solo números (6 a 15 dígitos).']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($documento !== '') {
                $stmtDuplicado = $pdo->prepare('SELECT tra_id FROM TRABAJADOR WHERE tra_nro_dociden = ? LIMIT 1');
                $stmtDuplicado->execute([$documento]);

                if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(409);
                    echo json_encode(
                        ['ok' => false, 'msg' => 'Ya existe un trabajador con este número de documento.', 'errors' => ['tra_nro_dociden' => 'Ya existe un trabajador con este número de documento.']],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;
                }
            }

            $stmtCrear = $pdo->prepare('INSERT INTO TRABAJADOR (tra_apellidos_nombres, tra_nro_dociden, tra_estado) VALUES (?, ?, ?)');
            $stmtCrear->execute([$nombre, $documento !== '' ? $documento : null, $estado]);

            $trabajadorId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Trabajador registrado correctamente.', 'data' => [
                    'id' => $trabajadorId,
                    'nombre' => $nombre,
                    'documento' => $documento,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar trabajador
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

            $trabajadorId = (int) ($input['tra_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['tra_apellidos_nombres'] ?? ''))) ?? '';
            $documento = trim((string) ($input['tra_nro_dociden'] ?? ''));
            $estado = !empty($input['tra_estado']) ? '1' : '0';

            if ($trabajadorId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El trabajador seleccionado no es válido.', 'errors' => ['tra_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT tra_id FROM TRABAJADOR WHERE tra_id = ? LIMIT 1');
            $stmtExiste->execute([$trabajadorId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El trabajador no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Los apellidos y nombres son obligatorios.', 'errors' => ['tra_apellidos_nombres' => 'Ingresa los apellidos y nombres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['tra_apellidos_nombres' => 'Admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($documento !== '' && !preg_match('/^\d{6,15}$/', $documento)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El número de documento no es válido.', 'errors' => ['tra_nro_dociden' => 'Ingresa solo números (6 a 15 dígitos).']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($documento !== '') {
                $stmtDuplicado = $pdo->prepare('SELECT tra_id FROM TRABAJADOR WHERE tra_id <> ? AND tra_nro_dociden = ? LIMIT 1');
                $stmtDuplicado->execute([$trabajadorId, $documento]);

                if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(409);
                    echo json_encode(
                        ['ok' => false, 'msg' => 'Ya existe otro trabajador con este número de documento.', 'errors' => ['tra_nro_dociden' => 'Ya existe otro trabajador con este número de documento.']],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;
                }
            }

            $stmtActualizar = $pdo->prepare('UPDATE TRABAJADOR SET tra_apellidos_nombres = ?, tra_nro_dociden = ?, tra_estado = ? WHERE tra_id = ?');
            $stmtActualizar->execute([$nombre, $documento !== '' ? $documento : null, $estado, $trabajadorId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Trabajador actualizado correctamente.', 'data' => [
                    'id' => $trabajadorId,
                    'nombre' => $nombre,
                    'documento' => $documento,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar trabajador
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

            $trabajadorId = (int) ($input['tra_id'] ?? 0);

            if ($trabajadorId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El trabajador seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT tra_id, tra_apellidos_nombres, tra_nro_dociden, tra_estado FROM TRABAJADOR WHERE tra_id = ? LIMIT 1');
            $stmtActual->execute([$trabajadorId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El trabajador no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['tra_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE TRABAJADOR SET tra_estado = ? WHERE tra_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $trabajadorId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Trabajador activado correctamente.' : 'Trabajador desactivado correctamente.', 'data' => [
                    'id' => $trabajadorId,
                    'nombre' => trim((string) ($actual['tra_apellidos_nombres'] ?? '')),
                    'documento' => trim((string) ($actual['tra_nro_dociden'] ?? '')),
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar trabajador sin relaciones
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

            $trabajadorId = (int) ($input['tra_id'] ?? 0);

            if ($trabajadorId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El trabajador seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtTrabajador = $pdo->prepare('SELECT tra_id, tra_apellidos_nombres FROM TRABAJADOR WHERE tra_id = ? LIMIT 1');
            $stmtTrabajador->execute([$trabajadorId]);
            $trabajadorEliminar = $stmtTrabajador->fetch(PDO::FETCH_ASSOC);

            if (!$trabajadorEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El trabajador no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay pagos registrados a nombre de
            // este trabajador (fk_pago_tra_id) -- mismo criterio que
            // categorias.php/aseguradora.php/ubigeo.php: no eliminar en
            // cascada, sugerir editar o desactivar en su lugar.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM PAGO WHERE tra_id = ?');
            $stmtRelaciones->execute([$trabajadorId]);
            $cantidadPagos = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadPagos > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar el trabajador porque tiene '
                        . $cantidadPagos . ($cantidadPagos === 1 ? ' pago registrado.' : ' pagos registrados.')
                        . ' Puedes editarlo o desactivarlo.', 'data' => ['id' => $trabajadorId, 'relaciones' => $cantidadPagos, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM TRABAJADOR WHERE tra_id = ?');
            $stmtEliminar->execute([$trabajadorId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del trabajador.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Trabajador eliminado correctamente.', 'data' => [
                    'id' => $trabajadorId,
                    'nombre' => trim((string) ($trabajadorEliminar['tra_apellidos_nombres'] ?? '')),
                    'puede_eliminar' => true,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Trabajador: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Trabajador: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
