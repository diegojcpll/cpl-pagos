<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php -- PDO vía core/db.php, isLoggedIn()
| con 401 JSON, hasPermission() por acción con 403 JSON. La tabla real es
| TIPO_CURSO_EVENTO (no hay una TIPO_EVENTO separada); CURSO_EVENTO.tce_id
| es una FK real hacia ella -- "eliminar" bloquea contando esa relación,
| igual que categorias.php/aseguradora.php/ubigeo.php.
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
    if (in_array($action, $acciones, true) && !hasPermission('tipo_evento', $permiso)) {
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
        | GET: listar tipos de curso/evento
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT tce_id, tce_nombre, tce_tipo, tce_estado
                FROM TIPO_CURSO_EVENTO
                ORDER BY tce_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $tipos = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['tce_estado'] ?? '0');

                $tipos[] = [
                    'id' => (int) $fila['tce_id'],
                    'nombre' => trim((string) ($fila['tce_nombre'] ?? '')),
                    'tipo' => trim((string) ($fila['tce_tipo'] ?? '')),
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipos de curso/evento obtenidos correctamente.', 'data' => $tipos, 'total' => count($tipos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear tipo de curso/evento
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['tce_nombre'] ?? ''))) ?? '';
            $tipo = strtoupper(trim((string) ($input['tce_tipo'] ?? '')));
            $estado = !empty($input['tce_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre es obligatorio.', 'errors' => ['tce_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['tce_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($tipo !== '' && mb_strlen($tipo, 'UTF-8') > 1) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El tipo ingresado no es válido.', 'errors' => ['tce_tipo' => 'El tipo admite como máximo 1 carácter.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT tce_id FROM TIPO_CURSO_EVENTO WHERE LOWER(TRIM(tce_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe un tipo con este nombre.', 'errors' => ['tce_nombre' => 'Ya existe un tipo con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO TIPO_CURSO_EVENTO (tce_nombre, tce_tipo, tce_estado) VALUES (?, ?, ?)');
            $stmtCrear->execute([$nombre, $tipo !== '' ? $tipo : null, $estado]);

            $tipoId = (int) $pdo->lastInsertId();

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de curso/evento registrado correctamente.', 'data' => [
                    'id' => $tipoId,
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar tipo de curso/evento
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

            $tipoId = (int) ($input['tce_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['tce_nombre'] ?? ''))) ?? '';
            $tipo = strtoupper(trim((string) ($input['tce_tipo'] ?? '')));
            $estado = !empty($input['tce_estado']) ? '1' : '0';

            if ($tipoId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El tipo seleccionado no es válido.', 'errors' => ['tce_id' => 'No se recibió un identificador válido.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT tce_id FROM TIPO_CURSO_EVENTO WHERE tce_id = ? LIMIT 1');
            $stmtExiste->execute([$tipoId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre es obligatorio.', 'errors' => ['tce_nombre' => 'Ingresa el nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['tce_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($tipo !== '' && mb_strlen($tipo, 'UTF-8') > 1) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El tipo ingresado no es válido.', 'errors' => ['tce_tipo' => 'El tipo admite como máximo 1 carácter.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtDuplicado = $pdo->prepare('SELECT tce_id FROM TIPO_CURSO_EVENTO WHERE tce_id <> ? AND LOWER(TRIM(tce_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$tipoId, $nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otro tipo con este nombre.', 'errors' => ['tce_nombre' => 'Ya existe otro tipo con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE TIPO_CURSO_EVENTO SET tce_nombre = ?, tce_tipo = ?, tce_estado = ? WHERE tce_id = ?');
            $stmtActualizar->execute([$nombre, $tipo !== '' ? $tipo : null, $estado, $tipoId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de curso/evento actualizado correctamente.', 'data' => [
                    'id' => $tipoId,
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar tipo de curso/evento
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

            $tipoId = (int) ($input['tce_id'] ?? 0);

            if ($tipoId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El tipo seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT tce_id, tce_nombre, tce_tipo, tce_estado FROM TIPO_CURSO_EVENTO WHERE tce_id = ? LIMIT 1');
            $stmtActual->execute([$tipoId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['tce_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE TIPO_CURSO_EVENTO SET tce_estado = ? WHERE tce_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $tipoId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Tipo activado correctamente.' : 'Tipo desactivado correctamente.', 'data' => [
                    'id' => $tipoId,
                    'nombre' => trim((string) ($actual['tce_nombre'] ?? '')),
                    'tipo' => trim((string) ($actual['tce_tipo'] ?? '')),
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar tipo de curso/evento sin relaciones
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

            $tipoId = (int) ($input['tce_id'] ?? 0);

            if ($tipoId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El tipo seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtTipo = $pdo->prepare('SELECT tce_id, tce_nombre FROM TIPO_CURSO_EVENTO WHERE tce_id = ? LIMIT 1');
            $stmtTipo->execute([$tipoId]);
            $tipoEliminar = $stmtTipo->fetch(PDO::FETCH_ASSOC);

            if (!$tipoEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El tipo no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay cursos/eventos registrados con
            // este tipo (fk_curso_evento_tce_id) -- mismo criterio que
            // categorias.php/aseguradora.php: no eliminar en cascada, se
            // sugiere editarlo o desactivarlo.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM CURSO_EVENTO WHERE tce_id = ?');
            $stmtRelaciones->execute([$tipoId]);
            $cantidadCursosEventos = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadCursosEventos > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar el tipo porque está asignado a '
                        . $cantidadCursosEventos . ($cantidadCursosEventos === 1 ? ' curso/evento.' : ' cursos/eventos.')
                        . ' Puedes editarlo o desactivarlo.', 'data' => ['id' => $tipoId, 'relaciones' => $cantidadCursosEventos, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM TIPO_CURSO_EVENTO WHERE tce_id = ?');
            $stmtEliminar->execute([$tipoId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del tipo.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de curso/evento eliminado correctamente.', 'data' => [
                    'id' => $tipoId,
                    'nombre' => trim((string) ($tipoEliminar['tce_nombre'] ?? '')),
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
    error_log('Error de base de datos en Tipo de Evento: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Tipo de Evento: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
