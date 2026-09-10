<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php / api/gestion_colegiado/categorias.php.
| A diferencia de esas dos, ninguna tabla referencia todavía ESTADO_CIVIL
| (es un catálogo nuevo), así que "eliminar" no necesita bloqueo por
| relaciones -- se deja el chequeo listo para cuando PERSONA u otra tabla
| le agregue su FK.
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
    if (in_array($action, $acciones, true) && !hasPermission('estado_civil', $permiso)) {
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
        | GET: listar estados civiles
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT ecv_id, ecv_nombre, ecv_abreviatura, ecv_estado
                FROM ESTADO_CIVIL
                ORDER BY ecv_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $estadosCiviles = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['ecv_estado'] ?? '0');

                $estadosCiviles[] = [
                    'id' => (int) $fila['ecv_id'],
                    'nombre' => trim((string) ($fila['ecv_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($fila['ecv_abreviatura'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Estados civiles obtenidos correctamente.', 'data' => $estadosCiviles, 'total' => count($estadosCiviles)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear estado civil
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['ecv_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['ecv_abreviatura'] ?? '')));
            $estado = !empty($input['ecv_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del estado civil es obligatorio.', 'errors' => ['ecv_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['ecv_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($abreviatura === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura es obligatoria.', 'errors' => ['ecv_abreviatura' => 'Ingresa la abreviatura.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 3) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['ecv_abreviatura' => 'La abreviatura admite como máximo 3 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT ecv_id FROM ESTADO_CIVIL WHERE LOWER(TRIM(ecv_nombre)) = LOWER(?) OR UPPER(TRIM(ecv_abreviatura)) = UPPER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre, $abreviatura]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe un estado civil con ese nombre o abreviatura.', 'errors' => ['ecv_nombre' => 'Verifica el nombre y la abreviatura.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO ESTADO_CIVIL (ecv_nombre, ecv_abreviatura, ecv_estado) VALUES (?, ?, ?)');
            $stmtCrear->execute([$nombre, $abreviatura, $estado]);

            $estadoCivilId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Estado civil registrado correctamente.', 'data' => [
                    'id' => $estadoCivilId,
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
        | POST: actualizar estado civil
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

            $estadoCivilId = (int) ($input['ecv_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['ecv_nombre'] ?? ''))) ?? '';
            $abreviatura = strtoupper(trim((string) ($input['ecv_abreviatura'] ?? '')));
            $estado = !empty($input['ecv_estado']) ? '1' : '0';

            if ($estadoCivilId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El estado civil seleccionado no es válido.', 'errors' => ['ecv_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ecv_id FROM ESTADO_CIVIL WHERE ecv_id = ? LIMIT 1');
            $stmtExiste->execute([$estadoCivilId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El estado civil no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del estado civil es obligatorio.', 'errors' => ['ecv_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['ecv_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($abreviatura, 'UTF-8') > 3) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La abreviatura ingresada es demasiado larga.', 'errors' => ['ecv_abreviatura' => 'La abreviatura admite como máximo 3 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT ecv_id FROM ESTADO_CIVIL WHERE ecv_id <> ? AND (LOWER(TRIM(ecv_nombre)) = LOWER(?) OR UPPER(TRIM(ecv_abreviatura)) = UPPER(?)) LIMIT 1');
            $stmtDuplicado->execute([$estadoCivilId, $nombre, $abreviatura]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otro estado civil con ese nombre o abreviatura.', 'errors' => ['ecv_nombre' => 'Verifica el nombre y la abreviatura.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE ESTADO_CIVIL SET ecv_nombre = ?, ecv_abreviatura = ?, ecv_estado = ? WHERE ecv_id = ?');
            $stmtActualizar->execute([$nombre, $abreviatura, $estado, $estadoCivilId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Estado civil actualizado correctamente.', 'data' => [
                    'id' => $estadoCivilId,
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
        | POST: activar o desactivar estado civil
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

            $estadoCivilId = (int) ($input['ecv_id'] ?? 0);

            if ($estadoCivilId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El estado civil seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT ecv_id, ecv_nombre, ecv_abreviatura, ecv_estado FROM ESTADO_CIVIL WHERE ecv_id = ? LIMIT 1');
            $stmtActual->execute([$estadoCivilId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El estado civil no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['ecv_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE ESTADO_CIVIL SET ecv_estado = ? WHERE ecv_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $estadoCivilId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Estado civil activado correctamente.' : 'Estado civil desactivado correctamente.', 'data' => [
                    'id' => $estadoCivilId,
                    'nombre' => trim((string) ($actual['ecv_nombre'] ?? '')),
                    'abreviatura' => trim((string) ($actual['ecv_abreviatura'] ?? '')),
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar estado civil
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

            $estadoCivilId = (int) ($input['ecv_id'] ?? 0);

            if ($estadoCivilId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El estado civil seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtEstadoCivil = $pdo->prepare('SELECT ecv_id, ecv_nombre FROM ESTADO_CIVIL WHERE ecv_id = ? LIMIT 1');
            $stmtEstadoCivil->execute([$estadoCivilId]);
            $estadoCivilEliminar = $stmtEstadoCivil->fetch(PDO::FETCH_ASSOC);

            if (!$estadoCivilEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El estado civil no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Ninguna tabla referencia ESTADO_CIVIL todavía (catálogo
            // nuevo) -- sin bloqueo por relaciones por ahora. Cuando
            // PERSONA u otra tabla le agregue su FK, replicar aquí el
            // mismo criterio de conteo que aseguradora.php/ubigeo.php.
            $stmtEliminar = $pdo->prepare('DELETE FROM ESTADO_CIVIL WHERE ecv_id = ?');
            $stmtEliminar->execute([$estadoCivilId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del estado civil.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Estado civil eliminado correctamente.', 'data' => [
                    'id' => $estadoCivilId,
                    'nombre' => trim((string) ($estadoCivilEliminar['ecv_nombre'] ?? '')),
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
    error_log('Error de base de datos en Estado civil: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Estado civil: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
