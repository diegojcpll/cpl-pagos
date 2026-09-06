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
        | GET: listar grados académicos
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    ga_id,
                    ga_nombre,
                    ga_estado
                FROM GRADO_ACADEMICO
                ORDER BY ga_id ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $gradosAcademicos = [];

            foreach ($filas as $fila) {
                $estado = (string) (
                    $fila['ga_estado'] ?? '0'
                );

                $gradosAcademicos[] = [
                    'id' => (int) $fila['ga_id'],

                    'nombre' => trim(
                        (string) (
                            $fila['ga_nombre'] ?? ''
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
                    'Grados académicos obtenidos correctamente.',
                    'data' => $gradosAcademicos,
                    'total' => count($gradosAcademicos),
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
                (string) ($input['ga_nombre'] ?? '')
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
                        'El nombre del grado académico es obligatorio.',
                        'errors' => [
                            'ga_nombre' =>
                            'Ingresa el nombre del grado académico.',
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
                            'ga_nombre' =>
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
                        ga_id,
                        ga_nombre
                    FROM GRADO_ACADEMICO
                    WHERE LOWER(TRIM(ga_nombre)) = LOWER(?)
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $nombre,
            ]);

            $gradoAcademicoDuplicado =
                $stmtDuplicado->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($gradoAcademicoDuplicado) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico ya está registrado.',
                        'errors' => [
                            'ga_nombre' =>
                            'Ya existe un grado académico con este nombre.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtCrear = $pdo->prepare(
                '
                    INSERT INTO GRADO_ACADEMICO (
                        ga_nombre,
                        ga_estado
                    )
                    VALUES (?, ?)
                '
            );

            $stmtCrear->execute([
                $nombre,
                '1',
            ]);

            $gradoAcademicoIdCreado =
                (int) $pdo->lastInsertId();

            http_response_code(201);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Grado académico registrado correctamente.',
                    'data' => [
                        'id' => $gradoAcademicoIdCreado,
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
        | POST: actualizar grado académico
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

            $gradoAcademicoId = (int) (
                $input['ga_id'] ?? 0
            );

            $nombre = trim(
                (string) ($input['ga_nombre'] ?? '')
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
            if ($gradoAcademicoId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico seleccionado no es válido.',
                        'errors' => [
                            'ga_id' =>
                            'No se recibió un identificador válido.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que el grado académico exista.
             */
            $stmtExiste = $pdo->prepare(
                '
                    SELECT
                        ga_id,
                        ga_estado
                    FROM GRADO_ACADEMICO
                    WHERE ga_id = ?
                    LIMIT 1
                '
            );

            $stmtExiste->execute([
                $gradoAcademicoId,
            ]);

            $gradoAcademicoExistente =
                $stmtExiste->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$gradoAcademicoExistente) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico no fue encontrado.',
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
                        'El nombre del grado académico es obligatorio.',
                        'errors' => [
                            'ga_nombre' =>
                            'Ingresa el nombre del grado académico.',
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
                            'ga_nombre' =>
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
                        ga_id,
                        ga_nombre
                    FROM GRADO_ACADEMICO
                    WHERE ga_id <> ?
                      AND LOWER(TRIM(ga_nombre)) = LOWER(?)
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $gradoAcademicoId,
                $nombre,
            ]);

            $gradoAcademicoDuplicado =
                $stmtDuplicado->fetch(
                    PDO::FETCH_ASSOC
                );

            if ($gradoAcademicoDuplicado) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El nombre ingresado pertenece a otro grado académico.',
                        'errors' => [
                            'ga_nombre' =>
                            'Ya existe otro grado académico con este nombre.',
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
                    UPDATE GRADO_ACADEMICO
                    SET ga_nombre = ?
                    WHERE ga_id = ?
                '
            );

            $stmtActualizar->execute([
                $nombre,
                $gradoAcademicoId,
            ]);

            $estado = (string) (
                $gradoAcademicoExistente['ga_estado']
                ?? '0'
            );

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Grado académico actualizado correctamente.',
                    'data' => [
                        'id' => $gradoAcademicoId,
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

            $gradoAcademicoId = (int) (
                $input['ga_id'] ?? 0
            );

            if ($gradoAcademicoId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico seleccionado no es válido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtGradoAcademico = $pdo->prepare(
                '
                    SELECT
                        ga_id,
                        ga_nombre,
                        ga_estado
                    FROM GRADO_ACADEMICO
                    WHERE ga_id = ?
                    LIMIT 1
                '
            );

            $stmtGradoAcademico->execute([
                $gradoAcademicoId,
            ]);

            $gradoAcademicoActual =
                $stmtGradoAcademico->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$gradoAcademicoActual) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $estadoActual = (string) (
                $gradoAcademicoActual['ga_estado']
                ?? '0'
            );

            $nuevoEstado = $estadoActual === '1'
                ? '0'
                : '1';

            $stmtCambiarEstado = $pdo->prepare(
                '
                    UPDATE GRADO_ACADEMICO
                    SET ga_estado = ?
                    WHERE ga_id = ?
                '
            );

            $stmtCambiarEstado->execute([
                $nuevoEstado,
                $gradoAcademicoId,
            ]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                [
                    'ok' => true,

                    'msg' => $estaActivo
                        ? 'Grado académico activado correctamente.'
                        : 'Grado académico desactivado correctamente.',

                    'data' => [
                        'id' => $gradoAcademicoId,

                        'nombre' => trim(
                            (string) (
                                $gradoAcademicoActual['ga_nombre']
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

            $gradoAcademicoId = (int) (
                $input['ga_id'] ?? 0
            );

            if ($gradoAcademicoId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico seleccionado no es válido.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que el grado académico exista.
             */
            $stmtGradoAcademico = $pdo->prepare(
                '
                    SELECT
                        ga_id,
                        ga_nombre,
                        ga_estado
                    FROM GRADO_ACADEMICO
                    WHERE ga_id = ?
                    LIMIT 1
                '
            );

            $stmtGradoAcademico->execute([
                $gradoAcademicoId,
            ]);

            $gradoAcademicoEliminar =
                $stmtGradoAcademico->fetch(
                    PDO::FETCH_ASSOC
                );

            if (!$gradoAcademicoEliminar) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'El grado académico no fue encontrado.',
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
                    WHERE ga_id = ?
                '
            );

            $stmtRelaciones->execute([
                $gradoAcademicoId,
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
                        'No se puede eliminar el grado académico '
                            . 'porque está asignado a '
                            . $cantidadTramites
                            . (
                                $cantidadTramites === 1
                                ? ' trámite de colegiatura.'
                                : ' trámites de colegiatura.'
                            )
                            . ' Puedes editarlo o desactivarlo.',

                        'data' => [
                            'id' => $gradoAcademicoId,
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
                    DELETE FROM GRADO_ACADEMICO
                    WHERE ga_id = ?
                '
            );

            $stmtEliminar->execute([
                $gradoAcademicoId,
            ]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación '
                        . 'del grado académico.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' =>
                    'Grado académico eliminado correctamente.',
                    'data' => [
                        'id' => $gradoAcademicoId,

                        'nombre' => trim(
                            (string) (
                                $gradoAcademicoEliminar['ga_nombre']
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
        'Error de base de datos en Grados académicos: '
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
        'Error inesperado en Grados académicos: '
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
