<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/gestion_colegiado/categorias.php -- PDO vía
| core/db.php, isLoggedIn() con 401 JSON (no redirect, es un endpoint
| AJAX), hasPermission() por acción con 403 JSON.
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
    if (in_array($action, $acciones, true) && !hasPermission('aseguradora', $permiso)) {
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
        | GET: listar aseguradoras
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT aseg_id, aseg_nombre, aseg_abreviatura, aseg_estado
                FROM ASEGURADORA
                ORDER BY aseg_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $aseguradoras = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['aseg_estado'] ?? '0');

                $aseguradoras[] = [
                    'id' => (int) $fila['aseg_id'],
                    'nombre' => trim((string) ($fila['aseg_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($fila['aseg_abreviatura'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradoras obtenidas correctamente.', 'data' => $aseguradoras, 'total' => count($aseguradoras)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear aseguradora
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['aseg_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['aseg_abreviatura'] ?? '')));
            $estado = !empty($input['aseg_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la aseguradora es obligatorio.', 'errors' => ['aseg_nombre' => 'Ingresa el nombre de la aseguradora.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['aseg_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 50) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['aseg_abreviatura' => 'La abreviatura admite como máximo 50 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT aseg_id FROM ASEGURADORA WHERE LOWER(TRIM(aseg_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe una aseguradora con este nombre.', 'errors' => ['aseg_nombre' => 'Ya existe una aseguradora con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO ASEGURADORA (aseg_nombre, aseg_abreviatura, aseg_estado) VALUES (?, ?, ?)');
            $stmtCrear->execute([$nombre, $abreviatura, $estado]);

            $aseguradoraId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora registrada correctamente.', 'data' => [
                    'id' => $aseguradoraId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar aseguradora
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

            $aseguradoraId = (int) ($input['aseg_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['aseg_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['aseg_abreviatura'] ?? '')));
            $estado = !empty($input['aseg_estado']) ? '1' : '0';

            if ($aseguradoraId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La aseguradora seleccionada no es válida.', 'errors' => ['aseg_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT aseg_id FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1');
            $stmtExiste->execute([$aseguradoraId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La aseguradora no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la aseguradora es obligatorio.', 'errors' => ['aseg_nombre' => 'Ingresa el nombre de la aseguradora.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['aseg_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 50) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['aseg_abreviatura' => 'La abreviatura admite como máximo 50 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT aseg_id FROM ASEGURADORA WHERE aseg_id <> ? AND LOWER(TRIM(aseg_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$aseguradoraId, $nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otra aseguradora con este nombre.', 'errors' => ['aseg_nombre' => 'Ya existe otra aseguradora con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE ASEGURADORA SET aseg_nombre = ?, aseg_abreviatura = ?, aseg_estado = ? WHERE aseg_id = ?');
            $stmtActualizar->execute([$nombre, $abreviatura, $estado, $aseguradoraId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora actualizada correctamente.', 'data' => [
                    'id' => $aseguradoraId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar aseguradora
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

            $aseguradoraId = (int) ($input['aseg_id'] ?? 0);

            if ($aseguradoraId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La aseguradora seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT aseg_id, aseg_nombre, aseg_abreviatura, aseg_estado FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1');
            $stmtActual->execute([$aseguradoraId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La aseguradora no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['aseg_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE ASEGURADORA SET aseg_estado = ? WHERE aseg_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $aseguradoraId]);

            $estaActiva = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActiva ? 'Aseguradora activada correctamente.' : 'Aseguradora desactivada correctamente.', 'data' => [
                    'id' => $aseguradoraId,
                    'nombre' => trim((string) ($actual['aseg_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($actual['aseg_abreviatura'] ?? '')),
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActiva ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar aseguradora sin relaciones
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

            $aseguradoraId = (int) ($input['aseg_id'] ?? 0);

            if ($aseguradoraId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La aseguradora seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtAseguradora = $pdo->prepare('SELECT aseg_id, aseg_nombre FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1');
            $stmtAseguradora->execute([$aseguradoraId]);
            $aseguradoraEliminar = $stmtAseguradora->fetch(PDO::FETCH_ASSOC);

            if (!$aseguradoraEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La aseguradora no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay colegiados que usan esta
            // aseguradora (fk_colegiado_aseg_id) -- mismo criterio que
            // categorias.php: no eliminar en cascada, se sugiere
            // desactivarla en su lugar.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM COLEGIADO WHERE aseg_id = ?');
            $stmtRelaciones->execute([$aseguradoraId]);
            $cantidadColegiados = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadColegiados > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar la aseguradora porque está asignada a '
                        . $cantidadColegiados . ($cantidadColegiados === 1 ? ' colegiado.' : ' colegiados.')
                        . ' Puedes editarla o desactivarla.', 'data' => ['id' => $aseguradoraId, 'relaciones' => $cantidadColegiados, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM ASEGURADORA WHERE aseg_id = ?');
            $stmtEliminar->execute([$aseguradoraId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación de la aseguradora.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora eliminada correctamente.', 'data' => [
                    'id' => $aseguradoraId,
                    'nombre' => trim((string) ($aseguradoraEliminar['aseg_nombre'] ?? '')),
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
    error_log('Error de base de datos en Aseguradora: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Aseguradora: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
