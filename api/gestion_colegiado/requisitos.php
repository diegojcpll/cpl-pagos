<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

/*
|--------------------------------------------------------------------------
| Configuración de la respuesta
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Validar sesión administrativa
|--------------------------------------------------------------------------
*/

if (!isLoggedIn()) {
    http_response_code(401);

    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| Acción solicitada
|--------------------------------------------------------------------------
*/

$action = trim((string) ($_REQUEST['action'] ?? ''));

function requerirMetodoPost(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);

    echo json_encode(
        ['ok' => false, 'msg' => 'Método no permitido.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    return false;
}

try {
    /*
    |--------------------------------------------------------------------------
    | Conexión PDO
    |--------------------------------------------------------------------------
    */

    $pdo = DB::connect();

    /*
    |--------------------------------------------------------------------------
    | Procesar acción
    |--------------------------------------------------------------------------
    */

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar requisitos
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    req_id,
                    req_nombre_web,
                    req_nombre_app,
                    req_abreviatura,
                    req_estado
                FROM REQUISITO
                ORDER BY req_id ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $requisitos = [];

            foreach ($filas as $fila) {
                $estado = (string) ($fila['req_estado'] ?? '0');
                $isActivo = $estado === '1';

                $requisitos[] = [
                    'id' => (int) $fila['req_id'],
                    'nombre_web' => trim((string) ($fila['req_nombre_web'] ?? '')),
                    'nombre_app' => trim((string) ($fila['req_nombre_app'] ?? '')),
                    'abreviatura' => trim((string) ($fila['req_abreviatura'] ?? '')),
                    'estado' => $isActivo ? '1' : '0',
                    'estado_texto' => $isActivo ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Requisitos obtenidos correctamente.',
                    'data' => $requisitos,
                    'total' => count($requisitos),
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener un requisito puntual
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $reqId = (int) ($_REQUEST['req_id'] ?? 0);

            if ($reqId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmt = $pdo->prepare(
                'SELECT req_id, req_nombre_web, req_nombre_app, req_abreviatura, req_estado
                 FROM REQUISITO WHERE req_id = ? LIMIT 1'
            );
            $stmt->execute([$reqId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Requisito no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $isActivo = ((string) ($fila['req_estado'] ?? '0')) === '1';

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Requisito obtenido.',
                    'data' => [
                        'id' => (int) $fila['req_id'],
                        'nombre_web' => trim((string) ($fila['req_nombre_web'] ?? '')),
                        'nombre_app' => trim((string) ($fila['req_nombre_app'] ?? '')),
                        'abreviatura' => trim((string) ($fila['req_abreviatura'] ?? '')),
                        'estado' => $isActivo ? '1' : '0',
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear o actualizar un requisito
        |--------------------------------------------------------------------------
        */

        case 'crear':
        case 'actualizar':
            if (!requerirMetodoPost()) {
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $reqId = (int) ($input['req_id'] ?? 0);
            $nombreWeb = trim((string) ($input['req_nombre_web'] ?? ''));
            $nombreWeb = preg_replace('/\s+/u', ' ', $nombreWeb) ?? $nombreWeb;
            $nombreApp = trim((string) ($input['req_nombre_app'] ?? ''));
            $abreviatura = strtoupper(trim((string) ($input['req_abreviatura'] ?? '')));

            $errores = [];

            if ($nombreWeb === '') {
                $errores['req_nombre_web'] = 'Ingresa la descripción del requisito.';
            } elseif (mb_strlen($nombreWeb, 'UTF-8') > 255) {
                $errores['req_nombre_web'] = 'La descripción admite como máximo 255 caracteres.';
            }

            if ($abreviatura === '') {
                $errores['req_abreviatura'] = 'Ingresa la abreviatura/código del requisito.';
            } elseif (mb_strlen($abreviatura, 'UTF-8') > 12) {
                $errores['req_abreviatura'] = 'La abreviatura admite como máximo 12 caracteres.';
            }

            if (!empty($errores)) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * En actualizaciones, se valida el id y se confirma que el
             * registro exista ANTES de la búsqueda de duplicados: antes,
             * un id inválido con una abreviatura coincidente devolvía
             * "ya existe" en vez del "registro no válido/no encontrado" real.
             */
            if ($action === 'actualizar') {
                if ($reqId <= 0) {
                    http_response_code(422);

                    echo json_encode(
                        ['ok' => false, 'msg' => 'Requisito no válido.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    break;
                }

                $stmtExisteReq = $pdo->prepare('SELECT req_id FROM REQUISITO WHERE req_id = ? LIMIT 1');
                $stmtExisteReq->execute([$reqId]);

                if (!$stmtExisteReq->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(404);

                    echo json_encode(
                        ['ok' => false, 'msg' => 'Requisito no encontrado.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    break;
                }
            }

            /*
             * Duplicados por abreviatura — es el "código" que se usa
             * para referenciar el requisito en otras pantallas.
             */
            $sqlDuplicado = 'SELECT req_id FROM REQUISITO WHERE UPPER(TRIM(req_abreviatura)) = UPPER(?)';
            $parametrosDuplicado = [$abreviatura];

            if ($action === 'actualizar') {
                $sqlDuplicado .= ' AND req_id <> ?';
                $parametrosDuplicado[] = $reqId;
            }

            $stmtDuplicado = $pdo->prepare($sqlDuplicado);
            $stmtDuplicado->execute($parametrosDuplicado);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Ya existe un requisito con esa abreviatura.',
                        'errors' => ['req_abreviatura' => 'Ya existe un requisito con esta abreviatura.'],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if ($action === 'actualizar') {
                $stmt = $pdo->prepare(
                    'UPDATE REQUISITO SET req_nombre_web = ?, req_nombre_app = ?, req_abreviatura = ? WHERE req_id = ?'
                );
                $stmt->execute([$nombreWeb, $nombreApp, $abreviatura, $reqId]);

                $msg = 'Requisito actualizado correctamente.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO REQUISITO (req_nombre_web, req_nombre_app, req_abreviatura, req_estado) VALUES (?, ?, ?, 1)'
                );
                $stmt->execute([$nombreWeb, $nombreApp, $abreviatura]);

                $msg = 'Requisito registrado correctamente.';
            }

            echo json_encode(
                ['ok' => true, 'msg' => $msg],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar un requisito
        |--------------------------------------------------------------------------
        */

        case 'cambiar_estado':
            if (!requerirMetodoPost()) {
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $reqId = (int) ($input['req_id'] ?? 0);

            if ($reqId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Requisito no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtActual = $pdo->prepare('SELECT req_estado FROM REQUISITO WHERE req_id = ? LIMIT 1');
            $stmtActual->execute([$reqId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Requisito no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $nuevoEstado = ((string) ($actual['req_estado'] ?? '0')) === '1' ? 0 : 1;

            $stmtUpdate = $pdo->prepare('UPDATE REQUISITO SET req_estado = ? WHERE req_id = ?');
            $stmtUpdate->execute([$nuevoEstado, $reqId]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $nuevoEstado === 1 ? 'Requisito activado.' : 'Requisito desactivado.',
                    'data' => ['id' => $reqId, 'estado' => (string) $nuevoEstado],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar un requisito sin relaciones
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (!requerirMetodoPost()) {
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $reqId = (int) ($input['req_id'] ?? 0);

            if ($reqId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Requisito no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtExiste = $pdo->prepare('SELECT req_id FROM REQUISITO WHERE req_id = ? LIMIT 1');
            $stmtExiste->execute([$reqId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Requisito no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * requisito_colegiado.req_id referencia esta tabla —
             * bloquear el borrado si algún colegiado ya tiene este
             * requisito registrado.
             */
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM requisito_colegiado WHERE req_id = ?');
            $stmtRelaciones->execute([$reqId]);
            $cantidad = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidad > 0) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'No se puede eliminar el requisito porque está asignado a '
                            . $cantidad . ($cantidad === 1 ? ' colegiado.' : ' colegiados.')
                            . ' Puedes editarlo o desactivarlo.',
                        'data' => ['id' => $reqId, 'relaciones' => $cantidad, 'puede_eliminar' => false],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmt = $pdo->prepare('DELETE FROM REQUISITO WHERE req_id = ?');
            $stmt->execute([$reqId]);

            if ($stmt->rowCount() !== 1) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'El requisito ya no existe; puede que haya sido eliminado por otra persona.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Requisito eliminado correctamente.', 'data' => ['id' => $reqId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | Acción desconocida
        |--------------------------------------------------------------------------
        */

        default:
            http_response_code(400);

            echo json_encode(
                ['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $error) {
    error_log('Error inesperado en Requisitos: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
