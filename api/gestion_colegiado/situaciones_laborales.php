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
        [
            'ok' => false,
            'msg' => 'La sesión ha finalizado.',
            'data' => [],
        ],
        JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| Acción solicitada
|--------------------------------------------------------------------------
*/

$action = trim(
    (string) ($_REQUEST['action'] ?? '')
);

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
        | GET: listar situaciones laborales
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    sl_id,
                    sl_nombre,
                    sl_estado
                FROM SITUACION_LABORAL
                ORDER BY sl_id ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $situacionesLaborales = [];

            foreach ($filas as $fila) {
                $estado = (string) (
                    $fila['sl_estado'] ?? '0'
                );

                $situacionesLaborales[] = [
                    'id' => (int) $fila['sl_id'],

                    'nombre' => trim(
                        (string) (
                            $fila['sl_nombre'] ?? ''
                        )
                    ),

                    'estado' => $estado,

                    'estado_texto' => $estado === '1'
                        ? 'Activo'
                        : 'Inactivo',
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Situaciones laborales obtenidas correctamente.',
                    'data' => $situacionesLaborales,
                    'total' => count($situacionesLaborales),
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        case 'crear':
            if (
                strtoupper(
                    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
                ) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $nombre = trim(
                (string) ($input['sl_nombre'] ?? '')
            );

            $nombre = preg_replace(
                '/\s+/u',
                ' ',
                $nombre
            ) ?? $nombre;

            if ($nombre === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre del situación laboral es obligatorio.',
                        'errors' => [
                            'sl_nombre' =>
                            'Ingresa el nombre del situación laboral.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre ingresado es demasiado largo.',
                        'errors' => [
                            'sl_nombre' =>
                            'El nombre admite como máximo 255 caracteres.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtDuplicado = $pdo->prepare(
                '
                    SELECT
                        sl_id,
                        sl_nombre
                    FROM SITUACION_LABORAL
                    WHERE LOWER(TRIM(sl_nombre)) = LOWER(?)
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $nombre,
            ]);

            $situacionLaboralDuplicado =
                $stmtDuplicado->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($situacionLaboralDuplicado) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral ya está registrado.',
                        'errors' => [
                            'sl_nombre' =>
                            'Ya existe un situación laboral con este nombre.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtCrear = $pdo->prepare(
                '
                    INSERT INTO SITUACION_LABORAL (
                        sl_nombre,
                        sl_estado
                    )
                    VALUES (?, ?)
                '
            );

            $stmtCrear->execute([
                $nombre,
                '1',
            ]);

            $situacionLaboralIdCreado =
                (int) $pdo->lastInsertId();

            http_response_code(201);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Situación laboral registrado correctamente.',
                    'data' => [
                        'id' => $situacionLaboralIdCreado,
                        'nombre' => $nombre,
                        'estado' => '1',
                        'estado_texto' => 'Activo',
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | POST: actualizar situación laboral
        |--------------------------------------------------------------------------
        */

        case 'actualizar':
            if (
                strtoupper(
                    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
                ) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Admite datos JSON y formularios tradicionales.
             */
            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $situacionLaboralId = (int) (
                $input['sl_id'] ?? 0
            );

            $nombre = trim(
                (string) ($input['sl_nombre'] ?? '')
            );

            /*
             * Normalizar espacios internos.
             */
            $nombre = preg_replace(
                '/\s+/u',
                ' ',
                $nombre
            ) ?? $nombre;

            /*
             * Validar identificador.
             */
            if ($situacionLaboralId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral seleccionado no es válido.',
                        'errors' => [
                            'sl_id' =>
                            'No se recibió un identificador válido.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que el situación laboral exista.
             */
            $stmtExiste = $pdo->prepare(
                '
                    SELECT
                        sl_id,
                        sl_estado
                    FROM SITUACION_LABORAL
                    WHERE sl_id = ?
                    LIMIT 1
                '
            );

            $stmtExiste->execute([
                $situacionLaboralId,
            ]);

            $situacionLaboralExistente =
                $stmtExiste->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$situacionLaboralExistente) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Validar nombre.
             */
            if ($nombre === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre del situación laboral es obligatorio.',
                        'errors' => [
                            'sl_nombre' =>
                            'Ingresa el nombre del situación laboral.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre ingresado es demasiado largo.',
                        'errors' => [
                            'sl_nombre' =>
                            'El nombre admite como máximo 255 caracteres.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Buscar duplicados excluyendo al registro actual.
             */
            $stmtDuplicado = $pdo->prepare(
                '
                    SELECT
                        sl_id,
                        sl_nombre
                    FROM SITUACION_LABORAL
                    WHERE sl_id <> ?
                      AND LOWER(TRIM(sl_nombre)) = LOWER(?)
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $situacionLaboralId,
                $nombre,
            ]);

            $situacionLaboralDuplicado =
                $stmtDuplicado->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($situacionLaboralDuplicado) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre ingresado pertenece a otro situación laboral.',
                        'errors' => [
                            'sl_nombre' =>
                            'Ya existe otro situación laboral con este nombre.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Actualizar únicamente el nombre.
             *
             * El estado se administra mediante
             * la acción cambiar_estado.
             */
            $stmtActualizar = $pdo->prepare(
                '
                    UPDATE SITUACION_LABORAL
                    SET sl_nombre = ?
                    WHERE sl_id = ?
                '
            );

            $stmtActualizar->execute([
                $nombre,
                $situacionLaboralId,
            ]);

            $estado = (string) (
                $situacionLaboralExistente['sl_estado']
                ?? '0'
            );

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Situación laboral actualizado correctamente.',
                    'data' => [
                        'id' => $situacionLaboralId,
                        'nombre' => $nombre,
                        'estado' => $estado,
                        'estado_texto' => $estado === '1'
                            ? 'Activo'
                            : 'Inactivo',
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        case 'cambiar_estado':
            if (
                strtoupper(
                    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
                ) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $situacionLaboralId = (int) (
                $input['sl_id'] ?? 0
            );

            if ($situacionLaboralId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral seleccionado no es válido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtSituacionLaboral = $pdo->prepare(
                '
                    SELECT
                        sl_id,
                        sl_nombre,
                        sl_estado
                    FROM SITUACION_LABORAL
                    WHERE sl_id = ?
                    LIMIT 1
                '
            );

            $stmtSituacionLaboral->execute([
                $situacionLaboralId,
            ]);

            $situacionLaboralActual =
                $stmtSituacionLaboral->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$situacionLaboralActual) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $estadoActual = (string) (
                $situacionLaboralActual['sl_estado']
                ?? '0'
            );

            $nuevoEstado = $estadoActual === '1'
                ? '0'
                : '1';

            $stmtCambiarEstado = $pdo->prepare(
                '
                    UPDATE SITUACION_LABORAL
                    SET sl_estado = ?
                    WHERE sl_id = ?
                '
            );

            $stmtCambiarEstado->execute([
                $nuevoEstado,
                $situacionLaboralId,
            ]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                [
                    'ok' => true,

                    'msg' => $estaActivo
                        ? 'Situación laboral activado correctamente.'
                        : 'Situación laboral desactivado correctamente.',

                    'data' => [
                        'id' => $situacionLaboralId,

                        'nombre' => trim(
                            (string) (
                                $situacionLaboralActual['sl_nombre']
                                ?? ''
                            )
                        ),

                        'estado' => $nuevoEstado,

                        'estado_texto' => $estaActivo
                            ? 'Activo'
                            : 'Inactivo',
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        case 'eliminar':
            if (
                strtoupper(
                    (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
                ) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $situacionLaboralId = (int) (
                $input['sl_id'] ?? 0
            );

            if ($situacionLaboralId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral seleccionado no es válido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que el situación laboral exista.
             */
            $stmtSituacionLaboral = $pdo->prepare(
                '
                    SELECT
                        sl_id,
                        sl_nombre,
                        sl_estado
                    FROM SITUACION_LABORAL
                    WHERE sl_id = ?
                    LIMIT 1
                '
            );

            $stmtSituacionLaboral->execute([
                $situacionLaboralId,
            ]);

            $situacionLaboralEliminar =
                $stmtSituacionLaboral->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$situacionLaboralEliminar) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El situación laboral no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar relaciones con trámites de colegiatura.
             */
            $stmtRelaciones = $pdo->prepare(
                '
                    SELECT COUNT(*)
                    FROM TRAMITE_COLEGIATURA
                    WHERE sl_id = ?
                '
            );

            $stmtRelaciones->execute([
                $situacionLaboralId,
            ]);

            $cantidadTramites = (int) (
                $stmtRelaciones->fetchColumn() ?: 0
            );

            if ($cantidadTramites > 0) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,

                        'msg' =>
                        'No se puede eliminar el situación laboral '
                            . 'porque está asignado a '
                            . $cantidadTramites
                            . (
                                $cantidadTramites === 1
                                ? ' trámite de colegiatura.'
                                : ' trámites de colegiatura.'
                            )
                            . ' Puedes editarlo o desactivarlo.',

                        'data' => [
                            'id' => $situacionLaboralId,
                            'relaciones' => $cantidadTramites,
                            'puede_eliminar' => false,
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Eliminar únicamente cuando no existen relaciones.
             */
            $stmtEliminar = $pdo->prepare(
                '
                    DELETE FROM SITUACION_LABORAL
                    WHERE sl_id = ?
                '
            );

            $stmtEliminar->execute([
                $situacionLaboralId,
            ]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación '
                        . 'del situación laboral.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Situación laboral eliminado correctamente.',
                    'data' => [
                        'id' => $situacionLaboralId,

                        'nombre' => trim(
                            (string) (
                                $situacionLaboralEliminar['sl_nombre']
                                ?? ''
                            )
                        ),

                        'puede_eliminar' => true,
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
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
                [
                    'ok' => false,
                    'msg' => 'Acción no reconocida.',
                    'data' => [],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );
    }
} catch (PDOException $error) {
    error_log(
        'Error de base de datos en Situaciones laborales: '
            . $error->getMessage()
    );

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,
            'msg' => 'No se pudo consultar la información.',
            'data' => [],
        ],
        JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $error) {
    error_log(
        'Error inesperado en Situaciones laborales: '
            . $error->getMessage()
    );

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,
            'msg' => 'Ocurrió un error inesperado.',
            'data' => [],
        ],
        JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
    );
}

