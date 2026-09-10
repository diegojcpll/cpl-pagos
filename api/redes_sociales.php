<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php -- PDO vía core/db.php,
| isLoggedIn() con 401 JSON (es un endpoint AJAX, no redirect),
| hasPermission() por acción con 403 JSON.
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
    if (in_array($action, $acciones, true) && !hasPermission('redes_sociales', $permiso)) {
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
        | GET: listar redes sociales
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT rs_id, rs_nombre, rs_abreviatura, rs_uso, rs_estado
                FROM REDES_SOCIALES
                ORDER BY rs_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $redesSociales = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['rs_estado'] ?? '0');

                $redesSociales[] = [
                    'id' => (int) $fila['rs_id'],
                    'nombre' => trim((string) ($fila['rs_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($fila['rs_abreviatura'] ?? '')),
                    'uso' => trim((string) ($fila['rs_uso'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Redes sociales obtenidas correctamente.', 'data' => $redesSociales, 'total' => count($redesSociales)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear red social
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['rs_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['rs_abreviatura'] ?? '')));
            $uso = preg_replace('/\s+/u', ' ', trim((string) ($input['rs_uso'] ?? ''))) ?? '';
            $estado = !empty($input['rs_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la red social es obligatorio.', 'errors' => ['rs_nombre' => 'Ingresa el nombre de la red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['rs_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // rs_abreviatura es VARCHAR(3) en la base de datos -- a
            // diferencia de aseguradora (VARCHAR 50), aquí el límite real
            // es mucho más corto (ej: FB, IG, WA, X).
            if (mb_strlen($abreviatura, 'UTF-8') > 3) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['rs_abreviatura' => 'La abreviatura admite como máximo 3 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($uso, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El uso ingresado es demasiado largo.', 'errors' => ['rs_uso' => 'El uso admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT rs_id FROM REDES_SOCIALES WHERE LOWER(TRIM(rs_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe una red social con este nombre.', 'errors' => ['rs_nombre' => 'Ya existe una red social con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO REDES_SOCIALES (rs_nombre, rs_abreviatura, rs_uso, rs_estado) VALUES (?, ?, ?, ?)');
            $stmtCrear->execute([$nombre, $abreviatura, $uso, $estado]);

            $redSocialId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Red social registrada correctamente.', 'data' => [
                    'id' => $redSocialId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                    'uso' => $uso,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar red social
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

            $redSocialId = (int) ($input['rs_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['rs_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['rs_abreviatura'] ?? '')));
            $uso = preg_replace('/\s+/u', ' ', trim((string) ($input['rs_uso'] ?? ''))) ?? '';
            $estado = !empty($input['rs_estado']) ? '1' : '0';

            if ($redSocialId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La red social seleccionada no es válida.', 'errors' => ['rs_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT rs_id FROM REDES_SOCIALES WHERE rs_id = ? LIMIT 1');
            $stmtExiste->execute([$redSocialId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La red social no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre de la red social es obligatorio.', 'errors' => ['rs_nombre' => 'Ingresa el nombre de la red social.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['rs_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 3) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['rs_abreviatura' => 'La abreviatura admite como máximo 3 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($uso, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El uso ingresado es demasiado largo.', 'errors' => ['rs_uso' => 'El uso admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT rs_id FROM REDES_SOCIALES WHERE rs_id <> ? AND LOWER(TRIM(rs_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$redSocialId, $nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otra red social con este nombre.', 'errors' => ['rs_nombre' => 'Ya existe otra red social con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE REDES_SOCIALES SET rs_nombre = ?, rs_abreviatura = ?, rs_uso = ?, rs_estado = ? WHERE rs_id = ?');
            $stmtActualizar->execute([$nombre, $abreviatura, $uso, $estado, $redSocialId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Red social actualizada correctamente.', 'data' => [
                    'id' => $redSocialId,
                    'nombre' => $nombre,
                    'abreviatura' => $abreviatura,
                    'uso' => $uso,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar red social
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

            $redSocialId = (int) ($input['rs_id'] ?? 0);

            if ($redSocialId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La red social seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT rs_id, rs_nombre, rs_abreviatura, rs_uso, rs_estado FROM REDES_SOCIALES WHERE rs_id = ? LIMIT 1');
            $stmtActual->execute([$redSocialId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La red social no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['rs_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE REDES_SOCIALES SET rs_estado = ? WHERE rs_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $redSocialId]);

            $estaActiva = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActiva ? 'Red social activada correctamente.' : 'Red social desactivada correctamente.', 'data' => [
                    'id' => $redSocialId,
                    'nombre' => trim((string) ($actual['rs_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($actual['rs_abreviatura'] ?? '')),
                    'uso' => trim((string) ($actual['rs_uso'] ?? '')),
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActiva ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar red social sin relaciones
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

            $redSocialId = (int) ($input['rs_id'] ?? 0);

            if ($redSocialId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La red social seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtRedSocial = $pdo->prepare('SELECT rs_id, rs_nombre FROM REDES_SOCIALES WHERE rs_id = ? LIMIT 1');
            $stmtRedSocial->execute([$redSocialId]);
            $redSocialEliminar = $stmtRedSocial->fetch(PDO::FETCH_ASSOC);

            if (!$redSocialEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La red social no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si el colegio ya tiene un enlace
            // registrado con esta red social (fk_cdl_redes_sociales_rs_id
            // en CDL_REDES_SOCIALES) -- mismo criterio que aseguradora.php:
            // no eliminar en cascada, se sugiere desactivarla en su lugar.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM CDL_REDES_SOCIALES WHERE rs_id = ?');
            $stmtRelaciones->execute([$redSocialId]);
            $cantidadEnlaces = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadEnlaces > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar la red social porque tiene '
                        . $cantidadEnlaces . ($cantidadEnlaces === 1 ? ' enlace registrado.' : ' enlaces registrados.')
                        . ' Puedes editarla o desactivarla.', 'data' => ['id' => $redSocialId, 'relaciones' => $cantidadEnlaces, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM REDES_SOCIALES WHERE rs_id = ?');
            $stmtEliminar->execute([$redSocialId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación de la red social.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Red social eliminada correctamente.', 'data' => [
                    'id' => $redSocialId,
                    'nombre' => trim((string) ($redSocialEliminar['rs_nombre'] ?? '')),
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
    error_log('Error de base de datos en Redes Sociales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Redes Sociales: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
