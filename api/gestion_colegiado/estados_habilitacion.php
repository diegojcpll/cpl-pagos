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
        | GET: listar estados de habilitación
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    esthab_id,
                    esthab_nombre,
                    esthab_abreviatura,
                    esthab_estado
                FROM ESTADO_HABILITACION
                ORDER BY esthab_id ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $estadosHabilitacion = [];

            foreach ($filas as $fila) {
                $estado = (string) (
                    $fila['esthab_estado'] ?? '0'
                );

                $estadosHabilitacion[] = [
                    'id' => (int) $fila['esthab_id'],

                    'nombre' => trim(
                        (string) (
                            $fila['esthab_nombre'] ?? ''
                        )
                    ),

                    'abreviatura' => strtoupper(
                        trim(
                            (string) (
                                $fila['esthab_abreviatura']
                                ?? ''
                            )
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
                    'msg' => 'Estados de habilitación obtenidos correctamente.',
                    'data' => $estadosHabilitacion,
                    'total' => count($estadosHabilitacion),
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear estado de habilitación
        |--------------------------------------------------------------------------
        */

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

            $nombre = trim(
                (string) ($input['esthab_nombre'] ?? '')
            );

            $abreviatura = strtoupper(
                trim(
                    (string) (
                        $input['esthab_abreviatura'] ?? ''
                    )
                )
            );

            /*
             * Normalizar espacios internos del nombre.
             */
            $nombre = preg_replace(
                '/\s+/u',
                ' ',
                $nombre
            ) ?? $nombre;

            /*
             * Validar nombre.
             */
            if ($nombre === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'El nombre de la estado de habilitación es obligatorio.',
                        'errors' => [
                            'esthab_nombre' =>
                            'Ingresa el nombre de la estado de habilitación.',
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
                        'msg' => 'El nombre ingresado es demasiado largo.',
                        'errors' => [
                            'esthab_nombre' =>
                            'El nombre admite como máximo 255 caracteres.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Validar abreviatura.
             */
            if ($abreviatura === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La abreviatura es obligatoria.',
                        'errors' => [
                            'esthab_abreviatura' =>
                            'Ingresa la abreviatura.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if (!preg_match('/^[A-Z]{3}$/', $abreviatura)) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La abreviatura no es válida.',
                        'errors' => [
                            'esthab_abreviatura' =>
                            'La abreviatura debe contener exactamente tres letras.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar duplicados sin distinguir mayúsculas
             * y minúsculas.
             */
            $sqlDuplicado = '
                SELECT
                    esthab_id,
                    esthab_nombre,
                    esthab_abreviatura
                FROM ESTADO_HABILITACION
                WHERE LOWER(TRIM(esthab_nombre)) = LOWER(?)
                   OR UPPER(TRIM(esthab_abreviatura)) = UPPER(?)
                LIMIT 1
            ';

            $stmtDuplicado = $pdo->prepare(
                $sqlDuplicado
            );

            $stmtDuplicado->execute(
                [
                    $nombre,
                    $abreviatura,
                ]
            );

            $estadoHabilitacionDuplicado = $stmtDuplicado->fetch(
                PDO::FETCH_ASSOC
            );

            if ($estadoHabilitacionDuplicado) {
                $errors = [];

                $nombreDuplicado =
                    mb_strtolower(
                        trim(
                            (string) (
                                $estadoHabilitacionDuplicado['esthab_nombre']
                                ?? ''
                            )
                        ),
                        'UTF-8'
                    )
                    === mb_strtolower(
                        $nombre,
                        'UTF-8'
                    );

                $abreviaturaDuplicada =
                    strtoupper(
                        trim(
                            (string) (
                                $estadoHabilitacionDuplicado['esthab_abreviatura'] ?? ''
                            )
                        )
                    )
                    === $abreviatura;

                if ($nombreDuplicado) {
                    $errors['esthab_nombre'] =
                        'Ya existe una estado de habilitación con este nombre.';
                }

                if ($abreviaturaDuplicada) {
                    $errors['esthab_abreviatura'] =
                        'Ya existe una estado de habilitación con esta abreviatura.';
                }

                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación ya está registrada.',
                        'errors' => $errors,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Registrar la estado de habilitación como activa.
             */
            $sqlCrear = '
                INSERT INTO ESTADO_HABILITACION (
                    esthab_nombre,
                    esthab_abreviatura,
                    esthab_estado
                )
                VALUES (?, ?, ?)
            ';

            $stmtCrear = $pdo->prepare($sqlCrear);

            $stmtCrear->execute(
                [
                    $nombre,
                    $abreviatura,
                    '1',
                ]
            );

            $estadoHabilitacionIdCreado = (int) $pdo->lastInsertId();

            http_response_code(201);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Estado de habilitación registrada correctamente.',
                    'data' => [
                        'id' => $estadoHabilitacionIdCreado,
                        'nombre' => $nombre,
                        'abreviatura' => $abreviatura,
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
        | POST: actualizar estado de habilitación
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

            $estadoHabilitacionId = (int) (
                $input['esthab_id'] ?? 0
            );

            $nombre = trim(
                (string) ($input['esthab_nombre'] ?? '')
            );

            $abreviatura = strtoupper(
                trim(
                    (string) (
                        $input['esthab_abreviatura'] ?? ''
                    )
                )
            );

            /*
             * Normalizar espacios internos del nombre.
             */
            $nombre = preg_replace(
                '/\s+/u',
                ' ',
                $nombre
            ) ?? $nombre;

            /*
             * Validar ID.
             */
            if ($estadoHabilitacionId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación seleccionada no es válida.',
                        'errors' => [
                            'esthab_id' =>
                            'No se recibió un identificador válido.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que la estado de habilitación exista.
             */
            $stmtExiste = $pdo->prepare(
                '
                    SELECT
                        esthab_id,
                        esthab_estado
                    FROM ESTADO_HABILITACION
                    WHERE esthab_id = ?
                    LIMIT 1
                '
            );

            $stmtExiste->execute([
                $estadoHabilitacionId,
            ]);

            $estadoHabilitacionExistente = $stmtExiste->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$estadoHabilitacionExistente) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación no fue encontrada.',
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
                        'msg' => 'El nombre de la estado de habilitación es obligatorio.',
                        'errors' => [
                            'esthab_nombre' =>
                            'Ingresa el nombre de la estado de habilitación.',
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
                        'msg' => 'El nombre ingresado es demasiado largo.',
                        'errors' => [
                            'esthab_nombre' =>
                            'El nombre admite como máximo 255 caracteres.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Validar abreviatura.
             */
            if ($abreviatura === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La abreviatura es obligatoria.',
                        'errors' => [
                            'esthab_abreviatura' =>
                            'Ingresa la abreviatura.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if (!preg_match('/^[A-Z]{3}$/', $abreviatura)) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La abreviatura no es válida.',
                        'errors' => [
                            'esthab_abreviatura' =>
                            'La abreviatura debe contener exactamente tres letras.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Buscar duplicados, excluyendo la estado de habilitación
             * que actualmente se está editando.
             */
            $stmtDuplicado = $pdo->prepare(
                '
                    SELECT
                        esthab_id,
                        esthab_nombre,
                        esthab_abreviatura
                    FROM ESTADO_HABILITACION
                    WHERE esthab_id <> ?
                      AND (
                            LOWER(TRIM(esthab_nombre)) = LOWER(?)
                            OR UPPER(TRIM(esthab_abreviatura)) = UPPER(?)
                      )
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $estadoHabilitacionId,
                $nombre,
                $abreviatura,
            ]);

            $estadoHabilitacionDuplicado = $stmtDuplicado->fetch(
                PDO::FETCH_ASSOC
            );

            if ($estadoHabilitacionDuplicado) {
                $errors = [];

                $nombreDuplicado = mb_strtolower(
                    trim(
                        (string) (
                            $estadoHabilitacionDuplicado['esthab_nombre']
                            ?? ''
                        )
                    ),
                    'UTF-8'
                ) === mb_strtolower(
                    $nombre,
                    'UTF-8'
                );

                $abreviaturaDuplicada = strtoupper(
                    trim(
                        (string) (
                            $estadoHabilitacionDuplicado['esthab_abreviatura'] ?? ''
                        )
                    )
                ) === $abreviatura;

                if ($nombreDuplicado) {
                    $errors['esthab_nombre'] =
                        'Ya existe otra estado de habilitación con este nombre.';
                }

                if ($abreviaturaDuplicada) {
                    $errors['esthab_abreviatura'] =
                        'Ya existe otra estado de habilitación con esta abreviatura.';
                }

                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'Los datos ingresados ya pertenecen a otra estado de habilitación.',
                        'errors' => $errors,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Actualizar nombre y abreviatura.
             *
             * No modificamos esthab_estado durante la edición.
             * El estado se gestionará mediante otra acción.
             */
            $stmtActualizar = $pdo->prepare(
                '
                    UPDATE ESTADO_HABILITACION
                    SET
                        esthab_nombre = ?,
                        esthab_abreviatura = ?
                    WHERE esthab_id = ?
                '
            );

            $stmtActualizar->execute([
                $nombre,
                $abreviatura,
                $estadoHabilitacionId,
            ]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Estado de habilitación actualizada correctamente.',
                    'data' => [
                        'id' => $estadoHabilitacionId,
                        'nombre' => $nombre,
                        'abreviatura' => $abreviatura,
                        'estado' => (string) (
                            $estadoHabilitacionExistente['esthab_estado']
                            ?? '0'
                        ),
                        'estado_texto' =>
                        (string) (
                            $estadoHabilitacionExistente['esthab_estado']
                            ?? '0'
                        ) === '1'
                            ? 'Activo'
                            : 'Inactivo',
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
        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar estado de habilitación
        |--------------------------------------------------------------------------
        */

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

            /*
             * Admite información JSON y formularios tradicionales.
             */
            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $estadoHabilitacionId = (int) (
                $input['esthab_id'] ?? 0
            );

            /*
             * Validar identificador.
             */
            if ($estadoHabilitacionId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Consultar la estado de habilitación y su estado actual.
             */
            $stmtEstadoHabilitacion = $pdo->prepare(
                '
                    SELECT
                        esthab_id,
                        esthab_nombre,
                        esthab_abreviatura,
                        esthab_estado
                    FROM ESTADO_HABILITACION
                    WHERE esthab_id = ?
                    LIMIT 1
                '
            );

            $stmtEstadoHabilitacion->execute([
                $estadoHabilitacionId,
            ]);

            $estadoHabilitacionActual = $stmtEstadoHabilitacion->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$estadoHabilitacionActual) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Alternar el estado:
             *
             * 1 = Activo
             * 0 = Inactivo
             */
            $estadoActual = (string) (
                $estadoHabilitacionActual['esthab_estado'] ?? '0'
            );

            $nuevoEstado = $estadoActual === '1'
                ? '0'
                : '1';

            /*
             * Actualizar solamente el estado.
             */
            $stmtCambiarEstado = $pdo->prepare(
                '
                    UPDATE ESTADO_HABILITACION
                    SET esthab_estado = ?
                    WHERE esthab_id = ?
                '
            );

            $stmtCambiarEstado->execute([
                $nuevoEstado,
                $estadoHabilitacionId,
            ]);

            $estaActiva = $nuevoEstado === '1';

            echo json_encode(
                [
                    'ok' => true,

                    'msg' => $estaActiva
                        ? 'Estado de habilitación activada correctamente.'
                        : 'Estado de habilitación desactivada correctamente.',

                    'data' => [
                        'id' => $estadoHabilitacionId,

                        'nombre' => trim(
                            (string) (
                                $estadoHabilitacionActual['esthab_nombre']
                                ?? ''
                            )
                        ),

                        'abreviatura' => strtoupper(
                            trim(
                                (string) (
                                    $estadoHabilitacionActual['esthab_abreviatura'] ?? ''
                                )
                            )
                        ),

                        'estado' => $nuevoEstado,

                        'estado_texto' => $estaActiva
                            ? 'Activo'
                            : 'Inactivo',
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;
        /*
        |--------------------------------------------------------------------------
        | POST: eliminar estado de habilitación sin relaciones
        |--------------------------------------------------------------------------
        */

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

            /*
             * Admite información JSON y formularios tradicionales.
             */
            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $estadoHabilitacionId = (int) (
                $input['esthab_id'] ?? 0
            );

            /*
             * Validar identificador.
             */
            if ($estadoHabilitacionId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que la estado de habilitación exista.
             */
            $stmtEstadoHabilitacion = $pdo->prepare(
                '
                    SELECT
                        esthab_id,
                        esthab_nombre,
                        esthab_abreviatura,
                        esthab_estado
                    FROM ESTADO_HABILITACION
                    WHERE esthab_id = ?
                    LIMIT 1
                '
            );

            $stmtEstadoHabilitacion->execute([
                $estadoHabilitacionId,
            ]);

            $estadoHabilitacionEliminar = $stmtEstadoHabilitacion->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$estadoHabilitacionEliminar) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La estado de habilitación no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar si la estado de habilitación está relacionada
             * con uno o más colegiados.
             */
            $stmtRelaciones = $pdo->prepare(
                '
                    SELECT COUNT(*)
                    FROM COLEGIADO
                    WHERE esthab_id = ?
                '
            );

            $stmtRelaciones->execute([
                $estadoHabilitacionId,
            ]);

            $cantidadColegiados = (int) (
                $stmtRelaciones->fetchColumn() ?: 0
            );

            /*
             * Bloquear la eliminación cuando existen relaciones.
             */
            if ($cantidadColegiados > 0) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,

                        'msg' =>
                        'No se puede eliminar la estado de habilitación porque está asignada a '
                            . $cantidadColegiados
                            . (
                                $cantidadColegiados === 1
                                ? ' colegiado.'
                                : ' colegiados.'
                            )
                            . ' Puedes editarla o desactivarla.',

                        'data' => [
                            'id' => $estadoHabilitacionId,
                            'relaciones' => $cantidadColegiados,
                            'puede_eliminar' => false,
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Eliminar permanentemente.
             *
             * Esta operación solo se alcanza cuando no existe
             * ningún colegiado relacionado.
             */
            $stmtEliminar = $pdo->prepare(
                '
                    DELETE FROM ESTADO_HABILITACION
                    WHERE esthab_id = ?
                '
            );

            $stmtEliminar->execute([
                $estadoHabilitacionId,
            ]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación de la estado de habilitación.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Estado de habilitación eliminada correctamente.',
                    'data' => [
                        'id' => $estadoHabilitacionId,

                        'nombre' => trim(
                            (string) (
                                $estadoHabilitacionEliminar['esthab_nombre']
                                ?? ''
                            )
                        ),

                        'abreviatura' => strtoupper(
                            trim(
                                (string) (
                                    $estadoHabilitacionEliminar['esthab_abreviatura'] ?? ''
                                )
                            )
                        ),

                        'puede_eliminar' => true,
                    ],
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;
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
        'Error de base de datos en Estados de habilitación: '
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
        'Error inesperado en Estados de habilitación: '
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

