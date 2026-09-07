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
        | GET: listar nacionalidades
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    nac_id,
                    nac_abrev_3_dig,
                    nac_abrev_2_dig,
                    nac_nombre,
                    nac_estado
                FROM NACIONALIDAD
                ORDER BY nac_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            $nacionalidades = [];

            foreach ($filas as $fila) {
                $estado = (string) (
                    $fila['nac_estado'] ?? '0'
                );

                $nacionalidades[] = [
                    /*
                     * nac_nombre es la clave primaria real de la tabla
                     * (no nac_id), así que es lo que identifica al
                     * registro en el frontend y en el resto de acciones.
                     */
                    'nombre' => trim(
                        (string) (
                            $fila['nac_nombre'] ?? ''
                        )
                    ),

                    'codigo' => trim(
                        (string) (
                            $fila['nac_id'] ?? ''
                        )
                    ),

                    'abrev_3' => strtoupper(
                        trim(
                            (string) (
                                $fila['nac_abrev_3_dig'] ?? ''
                            )
                        )
                    ),

                    'abrev_2' => strtoupper(
                        trim(
                            (string) (
                                $fila['nac_abrev_2_dig'] ?? ''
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
                    'msg' => 'Nacionalidades obtenidas correctamente.',
                    'data' => $nacionalidades,
                    'total' => count($nacionalidades),
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear nacionalidad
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

            [$nombre, $codigo, $abrev3, $abrev2, $errores] =
                normalizarEntradaNacionalidad($input);

            if (!empty($errores)) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Revisa los campos señalados.',
                        'errors' => $errores,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar duplicados. nac_nombre es la clave primaria,
             * pero nac_id no tiene restricción de unicidad a nivel de
             * base de datos, así que se valida aquí para no terminar
             * con dos países compartiendo el mismo código ISO.
             */
            $errores = buscarDuplicadosNacionalidad(
                $pdo,
                $nombre,
                $codigo,
                null
            );

            if (!empty($errores)) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad ya está registrada.',
                        'errors' => $errores,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $sqlCrear = '
                INSERT INTO NACIONALIDAD (
                    nac_id,
                    nac_abrev_3_dig,
                    nac_abrev_2_dig,
                    nac_nombre,
                    nac_estado
                )
                VALUES (?, ?, ?, ?, 1)
            ';

            $stmtCrear = $pdo->prepare($sqlCrear);

            $stmtCrear->execute([
                $codigo,
                $abrev3,
                $abrev2,
                $nombre,
            ]);

            http_response_code(201);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Nacionalidad registrada correctamente.',
                    'data' => [
                        'nombre' => $nombre,
                        'codigo' => $codigo,
                        'abrev_3' => $abrev3,
                        'abrev_2' => $abrev2,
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
        | POST: actualizar nacionalidad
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

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $nombreOriginal = trim(
                (string) ($input['nac_nombre_original'] ?? '')
            );

            if ($nombreOriginal === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar que la nacionalidad exista.
             */
            $stmtExiste = $pdo->prepare(
                '
                    SELECT nac_nombre, nac_estado
                    FROM NACIONALIDAD
                    WHERE nac_nombre = ?
                    LIMIT 1
                '
            );

            $stmtExiste->execute([$nombreOriginal]);

            $nacionalidadExistente = $stmtExiste->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$nacionalidadExistente) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            [$nombre, $codigo, $abrev3, $abrev2, $errores] =
                normalizarEntradaNacionalidad($input);

            if (!empty($errores)) {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Revisa los campos señalados.',
                        'errors' => $errores,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Buscar duplicados, excluyendo la nacionalidad que
             * actualmente se está editando.
             */
            $errores = buscarDuplicadosNacionalidad(
                $pdo,
                $nombre,
                $codigo,
                $nombreOriginal
            );

            if (!empty($errores)) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Los datos ingresados ya pertenecen a otra nacionalidad.',
                        'errors' => $errores,
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * nac_nombre es la clave primaria y también una clave
             * foránea usada por PERSONA y TRAMITE_COLEGIATURA. Al
             * renombrarla, el motor propaga el cambio automáticamente
             * porque las llaves foráneas no tienen ON UPDATE RESTRICT.
             */
            $stmtActualizar = $pdo->prepare(
                '
                    UPDATE NACIONALIDAD
                    SET
                        nac_id = ?,
                        nac_abrev_3_dig = ?,
                        nac_abrev_2_dig = ?,
                        nac_nombre = ?
                    WHERE nac_nombre = ?
                '
            );

            $stmtActualizar->execute([
                $codigo,
                $abrev3,
                $abrev2,
                $nombre,
                $nombreOriginal,
            ]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Nacionalidad actualizada correctamente.',
                    'data' => [
                        'nombre' => $nombre,
                        'codigo' => $codigo,
                        'abrev_3' => $abrev3,
                        'abrev_2' => $abrev2,
                        'estado' => (string) (
                            $nacionalidadExistente['nac_estado'] ?? '0'
                        ),
                        'estado_texto' => (string) (
                            $nacionalidadExistente['nac_estado'] ?? '0'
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
        | POST: activar o desactivar nacionalidad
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

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $nombre = trim(
                (string) ($input['nac_nombre'] ?? '')
            );

            if ($nombre === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtNacionalidad = $pdo->prepare(
                '
                    SELECT
                        nac_id,
                        nac_abrev_3_dig,
                        nac_abrev_2_dig,
                        nac_nombre,
                        nac_estado
                    FROM NACIONALIDAD
                    WHERE nac_nombre = ?
                    LIMIT 1
                '
            );

            $stmtNacionalidad->execute([$nombre]);

            $nacionalidadActual = $stmtNacionalidad->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$nacionalidadActual) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Alternar el estado en el servidor (nunca confiar en el
             * "nuevo estado" que pudiera mandar el cliente).
             */
            $estadoActual = (string) (
                $nacionalidadActual['nac_estado'] ?? '0'
            );

            $nuevoEstado = $estadoActual === '1' ? '0' : '1';

            $stmtCambiarEstado = $pdo->prepare(
                '
                    UPDATE NACIONALIDAD
                    SET nac_estado = ?
                    WHERE nac_nombre = ?
                '
            );

            $stmtCambiarEstado->execute([
                $nuevoEstado,
                $nombre,
            ]);

            $estaActiva = $nuevoEstado === '1';

            echo json_encode(
                [
                    'ok' => true,

                    'msg' => $estaActiva
                        ? 'Nacionalidad activada correctamente.'
                        : 'Nacionalidad desactivada correctamente.',

                    'data' => [
                        'nombre' => $nombre,

                        'codigo' => trim(
                            (string) (
                                $nacionalidadActual['nac_id'] ?? ''
                            )
                        ),

                        'abrev_3' => strtoupper(
                            trim(
                                (string) (
                                    $nacionalidadActual['nac_abrev_3_dig'] ?? ''
                                )
                            )
                        ),

                        'abrev_2' => strtoupper(
                            trim(
                                (string) (
                                    $nacionalidadActual['nac_abrev_2_dig'] ?? ''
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
        | POST: eliminar nacionalidad sin relaciones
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

            $inputJson = json_decode(
                file_get_contents('php://input'),
                true
            );

            $input = is_array($inputJson)
                ? $inputJson
                : $_POST;

            $nombre = trim(
                (string) ($input['nac_nombre'] ?? '')
            );

            if ($nombre === '') {
                http_response_code(422);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad seleccionada no es válida.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtNacionalidad = $pdo->prepare(
                '
                    SELECT nac_nombre
                    FROM NACIONALIDAD
                    WHERE nac_nombre = ?
                    LIMIT 1
                '
            );

            $stmtNacionalidad->execute([$nombre]);

            $nacionalidadEliminar = $stmtNacionalidad->fetch(
                PDO::FETCH_ASSOC
            );

            if (!$nacionalidadEliminar) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La nacionalidad no fue encontrada.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * Comprobar si la nacionalidad está en uso por personas
             * o por trámites de colegiatura antes de eliminar.
             */
            $stmtPersonas = $pdo->prepare(
                '
                    SELECT COUNT(*)
                    FROM PERSONA
                    WHERE nac_nombre = ?
                '
            );

            $stmtPersonas->execute([$nombre]);

            $cantidadPersonas = (int) (
                $stmtPersonas->fetchColumn() ?: 0
            );

            $stmtTramites = $pdo->prepare(
                '
                    SELECT COUNT(*)
                    FROM TRAMITE_COLEGIATURA
                    WHERE nac_nombre = ?
                '
            );

            $stmtTramites->execute([$nombre]);

            $cantidadTramites = (int) (
                $stmtTramites->fetchColumn() ?: 0
            );

            $cantidadRelaciones = $cantidadPersonas + $cantidadTramites;

            if ($cantidadRelaciones > 0) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,

                        'msg' =>
                        'No se puede eliminar la nacionalidad porque está en uso por '
                            . $cantidadPersonas
                            . (
                                $cantidadPersonas === 1
                                ? ' persona y '
                                : ' personas y '
                            )
                            . $cantidadTramites
                            . (
                                $cantidadTramites === 1
                                ? ' trámite.'
                                : ' trámites.'
                            )
                            . ' Puedes editarla o desactivarla.',

                        'data' => [
                            'nombre' => $nombre,
                            'relaciones' => $cantidadRelaciones,
                            'puede_eliminar' => false,
                        ],
                    ],
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtEliminar = $pdo->prepare(
                '
                    DELETE FROM NACIONALIDAD
                    WHERE nac_nombre = ?
                '
            );

            $stmtEliminar->execute([$nombre]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación de la nacionalidad.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Nacionalidad eliminada correctamente.',
                    'data' => [
                        'nombre' => $nombre,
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
        'Error de base de datos en Nacionalidades: '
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
        'Error inesperado en Nacionalidades: '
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

/*
|--------------------------------------------------------------------------
| Normalizar y validar los datos recibidos del formulario
|--------------------------------------------------------------------------
|
| Devuelve [nombre, codigo, abrev3, abrev2, errores]. $errores queda
| vacío cuando la entrada es válida.
*/

function normalizarEntradaNacionalidad(array $input): array
{
    $nombre = trim((string) ($input['nac_nombre'] ?? ''));
    $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;

    $codigo = strtoupper(trim((string) ($input['nac_id'] ?? '')));
    $abrev3 = strtoupper(trim((string) ($input['nac_abrev_3_dig'] ?? '')));
    $abrev2 = strtoupper(trim((string) ($input['nac_abrev_2_dig'] ?? '')));

    $errores = [];

    if ($nombre === '') {
        $errores['nac_nombre'] = 'Ingresa el nombre de la nacionalidad.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
        $errores['nac_nombre'] = 'El nombre admite como máximo 255 caracteres.';
    }

    if ($codigo === '') {
        $errores['nac_id'] = 'Ingresa el código de la nacionalidad.';
    } elseif (!preg_match('/^\d{1,3}$/', $codigo)) {
        $errores['nac_id'] = 'El código admite como máximo tres dígitos numéricos.';
    } else {
        // Normalizar a 3 dígitos con ceros a la izquierda (ej. "4" -> "004").
        $codigo = str_pad($codigo, 3, '0', STR_PAD_LEFT);
    }

    if ($abrev3 !== '' && !preg_match('/^[A-Z]{3}$/', $abrev3)) {
        $errores['nac_abrev_3_dig'] = 'La abreviatura de 3 dígitos debe contener exactamente tres letras.';
    }

    if ($abrev2 !== '' && !preg_match('/^[A-Z]{2}$/', $abrev2)) {
        $errores['nac_abrev_2_dig'] = 'La abreviatura de 2 dígitos debe contener exactamente dos letras.';
    }

    return [$nombre, $codigo, $abrev3, $abrev2, $errores];
}

/*
|--------------------------------------------------------------------------
| Buscar nombre o código duplicados
|--------------------------------------------------------------------------
|
| $excluirNombre se usa al editar, para no chocar contra el propio
| registro que se está actualizando.
*/

function buscarDuplicadosNacionalidad(
    PDO $pdo,
    string $nombre,
    string $codigo,
    ?string $excluirNombre
): array {
    // Se revisan nombre y código con dos consultas independientes: si
    // coinciden con filas distintas, un único LIMIT 1 combinado con OR
    // solo detectaba la primera fila que encontrara y podía dejar pasar
    // el otro duplicado.
    $errores = [];

    $sqlNombre = '
        SELECT nac_id
        FROM NACIONALIDAD
        WHERE LOWER(TRIM(nac_nombre)) = LOWER(?)
    ';
    $parametrosNombre = [$nombre];

    if ($excluirNombre !== null) {
        $sqlNombre .= ' AND nac_nombre <> ?';
        $parametrosNombre[] = $excluirNombre;
    }

    $sqlNombre .= ' LIMIT 1';

    $stmtNombre = $pdo->prepare($sqlNombre);
    $stmtNombre->execute($parametrosNombre);

    if ($stmtNombre->fetch(PDO::FETCH_ASSOC)) {
        $errores['nac_nombre'] = $excluirNombre === null
            ? 'Ya existe una nacionalidad con este nombre.'
            : 'Ya existe otra nacionalidad con este nombre.';
    }

    $sqlCodigo = '
        SELECT nac_id
        FROM NACIONALIDAD
        WHERE nac_id = ?
    ';
    $parametrosCodigo = [$codigo];

    if ($excluirNombre !== null) {
        $sqlCodigo .= ' AND nac_nombre <> ?';
        $parametrosCodigo[] = $excluirNombre;
    }

    $sqlCodigo .= ' LIMIT 1';

    $stmtCodigo = $pdo->prepare($sqlCodigo);
    $stmtCodigo->execute($parametrosCodigo);

    if ($stmtCodigo->fetch(PDO::FETCH_ASSOC)) {
        $errores['nac_id'] = $excluirNombre === null
            ? 'Ya existe una nacionalidad con este código.'
            : 'Ya existe otra nacionalidad con este código.';
    }

    return $errores;
}
