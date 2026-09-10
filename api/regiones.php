<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php -- PDO vía core/db.php, isLoggedIn()
| con 401 JSON, hasPermission() por acción con 403 JSON. REGION_NATURAL no
| tiene columna de estado (solo id/nombre/abreviatura) -- no hay acción
| cambiar_estado. UBIGEO.regnat_id es una FK real hacia ella (ya usada en
| api/ubigeo.php para "asignar región") -- "eliminar" bloquea contando esa
| relación, igual que categorias.php/aseguradora.php/ubigeo.php.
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
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('regiones', $permiso)) {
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
        | GET: listar regiones naturales
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT regnat_id, regnat_nombre, regnat_abreviatura
                FROM REGION_NATURAL
                ORDER BY regnat_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $regiones = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $regiones[] = [
                    'id' => (int) $fila['regnat_id'],
                    'nombre' => trim((string) ($fila['regnat_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($fila['regnat_abreviatura'] ?? '')),
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Regiones naturales obtenidas correctamente.', 'data' => $regiones, 'total' => count($regiones)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear región natural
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['regnat_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['regnat_abreviatura'] ?? '')));

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la región natural es obligatorio.', 'errors' => ['regnat_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['regnat_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['regnat_abreviatura' => 'La abreviatura admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT regnat_id FROM REGION_NATURAL WHERE LOWER(TRIM(regnat_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe una región natural con este nombre.', 'errors' => ['regnat_nombre' => 'Ya existe una región natural con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO REGION_NATURAL (regnat_nombre, regnat_abreviatura) VALUES (?, ?)');
            $stmtCrear->execute([$nombre, $abreviatura !== '' ? $abreviatura : null]);

            $regionId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Región natural registrada correctamente.', 'data' => [
                    'id' => $regionId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar región natural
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

            $regionId = (int) ($input['regnat_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['regnat_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['regnat_abreviatura'] ?? '')));

            if ($regionId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La región natural seleccionada no es válida.', 'errors' => ['regnat_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT regnat_id FROM REGION_NATURAL WHERE regnat_id = ? LIMIT 1');
            $stmtExiste->execute([$regionId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La región natural no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la región natural es obligatorio.', 'errors' => ['regnat_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['regnat_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['regnat_abreviatura' => 'La abreviatura admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT regnat_id FROM REGION_NATURAL WHERE regnat_id <> ? AND LOWER(TRIM(regnat_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$regionId, $nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otra región natural con este nombre.', 'errors' => ['regnat_nombre' => 'Ya existe otra región natural con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE REGION_NATURAL SET regnat_nombre = ?, regnat_abreviatura = ? WHERE regnat_id = ?');
            $stmtActualizar->execute([$nombre, $abreviatura !== '' ? $abreviatura : null, $regionId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Región natural actualizada correctamente.', 'data' => [
                    'id' => $regionId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar región natural sin relaciones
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

            $regionId = (int) ($input['regnat_id'] ?? 0);

            if ($regionId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La región natural seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtRegion = $pdo->prepare('SELECT regnat_id, regnat_nombre FROM REGION_NATURAL WHERE regnat_id = ? LIMIT 1');
            $stmtRegion->execute([$regionId]);
            $regionEliminar = $stmtRegion->fetch(PDO::FETCH_ASSOC);

            if (!$regionEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La región natural no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay ubigeos asignados a esta
            // región (fk_ubigeo_regnat_id) -- mismo criterio que
            // categorias.php/aseguradora.php/ubigeo.php: no eliminar en
            // cascada, se sugiere editarla en su lugar.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM UBIGEO WHERE regnat_id = ?');
            $stmtRelaciones->execute([$regionId]);
            $cantidadUbigeos = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadUbigeos > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar la región natural porque tiene '
                        . $cantidadUbigeos . ($cantidadUbigeos === 1 ? ' ubigeo asignado.' : ' ubigeos asignados.')
                        . ' Puedes editarla o reasignar esos ubigeos primero.', 'data' => ['id' => $regionId, 'relaciones' => $cantidadUbigeos, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM REGION_NATURAL WHERE regnat_id = ?');
            $stmtEliminar->execute([$regionId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación de la región natural.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Región natural eliminada correctamente.', 'data' => [
                    'id' => $regionId,
                    'nombre' => trim((string) ($regionEliminar['regnat_nombre'] ?? '')),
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
    error_log('Error de base de datos en Regiones naturales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Regiones naturales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
