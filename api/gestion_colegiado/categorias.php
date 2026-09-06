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
        | GET: listar categorías
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    cat_id,
                    cat_nombre,
                    cat_abreviatura,
                    cat_estado
                FROM CATEGORIA
                ORDER BY cat_id ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $categorias = [];

            foreach ($filas as $fila) {
                $estado = (string) (
                    $fila['cat_estado'] ?? '0'
                );

                $categorias[] = [
                    'id' => (int) $fila['cat_id'],

                    'nombre' => trim(
                        (string) (
                            $fila['cat_nombre'] ?? ''
                        )
                    ),

                    'abreviatura' => strtoupper(
                        trim(
                            (string) (
                                $fila['cat_abreviatura']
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
                    'msg' => 'Categorías obtenidas correctamente.',
                    'data' => $categorias,
                    'total' => count($categorias),
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear categoría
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
                (string) ($input['cat_nombre'] ?? '')
            );

            $abreviatura = strtoupper(
                trim(
                    (string) (
                        $input['cat_abreviatura'] ?? ''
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
                        'msg' => 'El nombre de la categoría es obligatorio.',
                        'errors' => [
                            'cat_nombre' =>
                            'Ingresa el nombre de la categoría.',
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
                            'cat_nombre' =>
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
                            'cat_abreviatura' =>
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
                            'cat_abreviatura' =>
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
                    cat_id,
                    cat_nombre,
                    cat_abreviatura
                FROM CATEGORIA
                WHERE LOWER(TRIM(cat_nombre)) = LOWER(?)
                   OR UPPER(TRIM(cat_abreviatura)) = UPPER(?)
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

            $categoriaDuplicada = $stmtDuplicado->fetch(
                PDO::FETCH_ASSOC
            );

            if ($categoriaDuplicada) {
                $errors = [];

                $nombreDuplicado =
                    mb_strtolower(
                        trim(
                            (string) (
                                $categoriaDuplicada['cat_nombre']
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
                                $categoriaDuplicada['cat_abreviatura'] ?? ''
                            )
                        )
                    )
                    === $abreviatura;

                if ($nombreDuplicado) {
                    $errors['cat_nombre'] =
                        'Ya existe una categoría con este nombre.';
                }

                if ($abreviaturaDuplicada) {
                    $errors['cat_abreviatura'] =
                        'Ya existe una categoría con esta abreviatura.';
                }

                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría ya está registrada.',
                        'errors' => $errors,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Registrar la categoría como activa.
             */
            $sqlCrear = '
                INSERT INTO CATEGORIA (
                    cat_nombre,
                    cat_abreviatura,
                    cat_estado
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

            $categoriaIdCreada = (int) $pdo->lastInsertId();

            http_response_code(201);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Categoría registrada correctamente.',
                    'data' => [
                        'id' => $categoriaIdCreada,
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
        | POST: actualizar categoría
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

            $categoriaId = (int) (
                $input['cat_id'] ?? 0
            );

            $nombre = trim(
                (string) ($input['cat_nombre'] ?? '')
            );

            $abreviatura = strtoupper(
                trim(
                    (string) (
                        $input['cat_abreviatura'] ?? ''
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
            if ($categoriaId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría seleccionada no es válida.',
                        'errors' => [
                            'cat_id' =>
                            'No se recibió un identificador válido.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que la categoría exista.
             */
            $stmtExiste = $pdo->prepare(
                '
                    SELECT
                        cat_id,
                        cat_estado
                    FROM CATEGORIA
                    WHERE cat_id = ?
                    LIMIT 1
                '
            );

            $stmtExiste->execute([
                $categoriaId,
            ]);

            $categoriaExistente = $stmtExiste->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$categoriaExistente) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría no fue encontrada.',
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
                        'msg' => 'El nombre de la categoría es obligatorio.',
                        'errors' => [
                            'cat_nombre' =>
                            'Ingresa el nombre de la categoría.',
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
                            'cat_nombre' =>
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
                            'cat_abreviatura' =>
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
                            'cat_abreviatura' =>
                            'La abreviatura debe contener exactamente tres letras.',
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Buscar duplicados, excluyendo la categoría
             * que actualmente se está editando.
             */
            $stmtDuplicado = $pdo->prepare(
                '
                    SELECT
                        cat_id,
                        cat_nombre,
                        cat_abreviatura
                    FROM CATEGORIA
                    WHERE cat_id <> ?
                      AND (
                            LOWER(TRIM(cat_nombre)) = LOWER(?)
                            OR UPPER(TRIM(cat_abreviatura)) = UPPER(?)
                      )
                    LIMIT 1
                '
            );

            $stmtDuplicado->execute([
                $categoriaId,
                $nombre,
                $abreviatura,
            ]);

            $categoriaDuplicada = $stmtDuplicado->fetch(
                PDO::FETCH_ASSOC
            );

            if ($categoriaDuplicada) {
                $errors = [];

                $nombreDuplicado = mb_strtolower(
                    trim(
                        (string) (
                            $categoriaDuplicada['cat_nombre']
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
                            $categoriaDuplicada['cat_abreviatura'] ?? ''
                        )
                    )
                ) === $abreviatura;

                if ($nombreDuplicado) {
                    $errors['cat_nombre'] =
                        'Ya existe otra categoría con este nombre.';
                }

                if ($abreviaturaDuplicada) {
                    $errors['cat_abreviatura'] =
                        'Ya existe otra categoría con esta abreviatura.';
                }

                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' =>
                        'Los datos ingresados ya pertenecen a otra categoría.',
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
             * No modificamos cat_estado durante la edición.
             * El estado se gestionará mediante otra acción.
             */
            $stmtActualizar = $pdo->prepare(
                '
                    UPDATE CATEGORIA
                    SET
                        cat_nombre = ?,
                        cat_abreviatura = ?
                    WHERE cat_id = ?
                '
            );

            $stmtActualizar->execute([
                $nombre,
                $abreviatura,
                $categoriaId,
            ]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Categoría actualizada correctamente.',
                    'data' => [
                        'id' => $categoriaId,
                        'nombre' => $nombre,
                        'abreviatura' => $abreviatura,
                        'estado' => (string) (
                            $categoriaExistente['cat_estado']
                            ?? '0'
                        ),
                        'estado_texto' =>
                        (string) (
                            $categoriaExistente['cat_estado']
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
        | POST: activar o desactivar categoría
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

            $categoriaId = (int) (
                $input['cat_id'] ?? 0
            );

            /*
             * Validar identificador.
             */
            if ($categoriaId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Consultar la categoría y su estado actual.
             */
            $stmtCategoria = $pdo->prepare(
                '
                    SELECT
                        cat_id,
                        cat_nombre,
                        cat_abreviatura,
                        cat_estado
                    FROM CATEGORIA
                    WHERE cat_id = ?
                    LIMIT 1
                '
            );

            $stmtCategoria->execute([
                $categoriaId,
            ]);

            $categoriaActual = $stmtCategoria->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$categoriaActual) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría no fue encontrada.',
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
                $categoriaActual['cat_estado'] ?? '0'
            );

            $nuevoEstado = $estadoActual === '1'
                ? '0'
                : '1';

            /*
             * Actualizar solamente el estado.
             */
            $stmtCambiarEstado = $pdo->prepare(
                '
                    UPDATE CATEGORIA
                    SET cat_estado = ?
                    WHERE cat_id = ?
                '
            );

            $stmtCambiarEstado->execute([
                $nuevoEstado,
                $categoriaId,
            ]);

            $estaActiva = $nuevoEstado === '1';

            echo json_encode(
                [
                    'ok' => true,

                    'msg' => $estaActiva
                        ? 'Categoría activada correctamente.'
                        : 'Categoría desactivada correctamente.',

                    'data' => [
                        'id' => $categoriaId,

                        'nombre' => trim(
                            (string) (
                                $categoriaActual['cat_nombre']
                                ?? ''
                            )
                        ),

                        'abreviatura' => strtoupper(
                            trim(
                                (string) (
                                    $categoriaActual['cat_abreviatura'] ?? ''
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
        | POST: eliminar categoría sin relaciones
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

            $categoriaId = (int) (
                $input['cat_id'] ?? 0
            );

            /*
             * Validar identificador.
             */
            if ($categoriaId <= 0) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que la categoría exista.
             */
            $stmtCategoria = $pdo->prepare(
                '
                    SELECT
                        cat_id,
                        cat_nombre,
                        cat_abreviatura,
                        cat_estado
                    FROM CATEGORIA
                    WHERE cat_id = ?
                    LIMIT 1
                '
            );

            $stmtCategoria->execute([
                $categoriaId,
            ]);

            $categoriaEliminar = $stmtCategoria->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$categoriaEliminar) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La categoría no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar si la categoría está relacionada
             * con uno o más colegiados.
             */
            $stmtRelaciones = $pdo->prepare(
                '
                    SELECT COUNT(*)
                    FROM COLEGIADO
                    WHERE cat_id = ?
                '
            );

            $stmtRelaciones->execute([
                $categoriaId,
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
                        'No se puede eliminar la categoría porque está asignada a '
                            . $cantidadColegiados
                            . (
                                $cantidadColegiados === 1
                                ? ' colegiado.'
                                : ' colegiados.'
                            )
                            . ' Puedes editarla o desactivarla.',

                        'data' => [
                            'id' => $categoriaId,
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
                    DELETE FROM CATEGORIA
                    WHERE cat_id = ?
                '
            );

            $stmtEliminar->execute([
                $categoriaId,
            ]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación de la categoría.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Categoría eliminada correctamente.',
                    'data' => [
                        'id' => $categoriaId,

                        'nombre' => trim(
                            (string) (
                                $categoriaEliminar['cat_nombre']
                                ?? ''
                            )
                        ),

                        'abreviatura' => strtoupper(
                            trim(
                                (string) (
                                    $categoriaEliminar['cat_abreviatura'] ?? ''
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
        'Error de base de datos en Categorías: '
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
        'Error inesperado en Categorías: '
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
