<?php

declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

header('Content-Type: application/json; charset=utf-8');

const JSON_OPTIONS = JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES;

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
        JSON_OPTIONS
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| Acción solicitada
|--------------------------------------------------------------------------
*/

$action = trim((string) ($_GET['action'] ?? ''));

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar información laboral
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    il.il_id,
                    il.col_id,
                    il.il_nombre_centro_laboral,
                    il.il_ruc,
                    il.il_fecha_inicio,
                    il.il_fecha_fin,
                    il.il_cargo,
                    il.ubigeo_id,
                    il.il_telefono,
                    il.il_correo_corporativo,
                    il.il_centro_laboral_actual,
                    p.per_nombres,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nro_dociden,
                    c.col_nro_registro_cpp,
                    u.ubigeo_dep,
                    u.ubigeo_prov,
                    u.ubigeo_dis
                FROM INFORMACION_LABORAL il
                LEFT JOIN COLEGIADO c
                    ON c.col_id = il.col_id
                LEFT JOIN PERSONA p
                    ON p.per_id = c.per_id
                LEFT JOIN UBIGEO u
                    ON u.ubigeo_id = il.ubigeo_id
                ORDER BY il.il_id DESC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $registros = [];

            foreach ($filas as $fila) {
                $nombreColegiado = trim(
                    implode(
                        ' ',
                        array_filter(
                            [
                                trim((string) (
                                    $fila['per_nombres'] ?? ''
                                )),
                                trim((string) (
                                    $fila['per_ape_paterno'] ?? ''
                                )),
                                trim((string) (
                                    $fila['per_ape_materno'] ?? ''
                                )),
                            ],
                            static fn(string $valor): bool =>
                            $valor !== ''
                        )
                    )
                );

                $departamento = trim((string) (
                    $fila['ubigeo_dep'] ?? ''
                ));

                $provincia = trim((string) (
                    $fila['ubigeo_prov'] ?? ''
                ));

                $distrito = trim((string) (
                    $fila['ubigeo_dis'] ?? ''
                ));

                $ubicacion = implode(
                    ', ',
                    array_filter(
                        [
                            $distrito,
                            $provincia,
                            $departamento,
                        ],
                        static fn(string $valor): bool =>
                        $valor !== ''
                    )
                );

                $esActual = (int) (
                    $fila['il_centro_laboral_actual'] ?? 0
                );

                $registros[] = [
                    'id' => (int) ($fila['il_id'] ?? 0),
                    'col_id' => (int) ($fila['col_id'] ?? 0),
                    'colegiado' => $nombreColegiado,
                    'numero_documento' => trim((string) (
                        $fila['per_nro_dociden'] ?? ''
                    )),
                    'numero_registro' => trim((string) (
                        $fila['col_nro_registro_cpp'] ?? ''
                    )),
                    'centro_laboral' => trim((string) (
                        $fila['il_nombre_centro_laboral'] ?? ''
                    )),
                    'ruc' => trim((string) (
                        $fila['il_ruc'] ?? ''
                    )),
                    'fecha_inicio' => normalizarFecha(
                        $fila['il_fecha_inicio'] ?? null
                    ),
                    'fecha_fin' => normalizarFecha(
                        $fila['il_fecha_fin'] ?? null
                    ),
                    'cargo' => trim((string) (
                        $fila['il_cargo'] ?? ''
                    )),
                    'ubigeo_id' => trim((string) (
                        $fila['ubigeo_id'] ?? ''
                    )),
                    'departamento' => $departamento,
                    'provincia' => $provincia,
                    'distrito' => $distrito,
                    'ubicacion' => $ubicacion,
                    'telefono' => trim((string) (
                        $fila['il_telefono'] ?? ''
                    )),
                    'correo' => trim((string) (
                        $fila['il_correo_corporativo'] ?? ''
                    )),
                    'es_actual' => $esActual,
                    'es_actual_texto' => $esActual === 1
                        ? 'Sí'
                        : 'No',
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Información laboral obtenida correctamente.',
                    'data' => $registros,
                    'total' => count($registros),
                ],
                JSON_OPTIONS
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: catálogos del formulario
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            $stmtColegiados = $pdo->prepare(
                '
                    SELECT
                        c.col_id,
                        c.col_nro_registro_cpp,
                        p.per_nombres,
                        p.per_ape_paterno,
                        p.per_ape_materno,
                        p.per_nro_dociden
                    FROM COLEGIADO c
                    INNER JOIN PERSONA p
                        ON p.per_id = c.per_id
                    ORDER BY
                        p.per_ape_paterno ASC,
                        p.per_ape_materno ASC,
                        p.per_nombres ASC
                '
            );

            $stmtColegiados->execute();

            $filasColegiados = $stmtColegiados->fetchAll(
                PDO::FETCH_ASSOC
            );

            $colegiados = [];

            foreach ($filasColegiados as $fila) {
                $nombre = trim(
                    implode(
                        ' ',
                        array_filter(
                            [
                                trim((string) (
                                    $fila['per_ape_paterno'] ?? ''
                                )),
                                trim((string) (
                                    $fila['per_ape_materno'] ?? ''
                                )),
                                trim((string) (
                                    $fila['per_nombres'] ?? ''
                                )),
                            ],
                            static fn(string $valor): bool =>
                            $valor !== ''
                        )
                    )
                );

                $colegiados[] = [
                    'id' => (int) ($fila['col_id'] ?? 0),
                    'nombre' => $nombre,
                    'numero_documento' => trim((string) (
                        $fila['per_nro_dociden'] ?? ''
                    )),
                    'numero_registro' => trim((string) (
                        $fila['col_nro_registro_cpp'] ?? ''
                    )),
                ];
            }

            $stmtUbigeos = $pdo->prepare(
                '
                    SELECT
                        ubigeo_id,
                        ubigeo_dep,
                        ubigeo_prov,
                        ubigeo_dis
                    FROM UBIGEO
                    ORDER BY
                        ubigeo_dep ASC,
                        ubigeo_prov ASC,
                        ubigeo_dis ASC
                '
            );

            $stmtUbigeos->execute();

            $filasUbigeos = $stmtUbigeos->fetchAll(
                PDO::FETCH_ASSOC
            );

            $ubigeos = [];

            foreach ($filasUbigeos as $fila) {
                $ubigeos[] = [
                    'id' => trim((string) (
                        $fila['ubigeo_id'] ?? ''
                    )),
                    'departamento' => trim((string) (
                        $fila['ubigeo_dep'] ?? ''
                    )),
                    'provincia' => trim((string) (
                        $fila['ubigeo_prov'] ?? ''
                    )),
                    'distrito' => trim((string) (
                        $fila['ubigeo_dis'] ?? ''
                    )),
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Catálogos obtenidos correctamente.',
                    'data' => [
                        'colegiados' => $colegiados,
                        'ubigeos' => $ubigeos,
                    ],
                ],
                JSON_OPTIONS
            );

            break;
        case 'crear':
            if (
                strtoupper((string) (
                    $_SERVER['REQUEST_METHOD'] ?? 'GET'
                )) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $input = obtenerEntradaJson();

            $validacion = validarDatosInformacionLaboral(
                $pdo,
                $input
            );

            if ($validacion['errores'] !== []) {
                responderValidacion($validacion['errores']);

                break;
            }

            $datos = $validacion['datos'];

            try {
                $pdo->beginTransaction();

                if ($datos['es_actual'] === 1) {
                    $stmtDesmarcar = $pdo->prepare(
                        '
                    UPDATE INFORMACION_LABORAL
                    SET il_centro_laboral_actual = 0
                    WHERE col_id = ?
                '
                    );

                    $stmtDesmarcar->execute([
                        $datos['col_id'],
                    ]);
                }

                $stmtCrear = $pdo->prepare(
                    '
                INSERT INTO INFORMACION_LABORAL (
                    col_id,
                    il_nombre_centro_laboral,
                    il_ruc,
                    il_fecha_inicio,
                    il_fecha_fin,
                    il_cargo,
                    ubigeo_id,
                    il_telefono,
                    il_correo_corporativo,
                    il_centro_laboral_actual
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            '
                );

                $stmtCrear->execute([
                    $datos['col_id'],
                    $datos['centro_laboral'],
                    $datos['ruc'],
                    $datos['fecha_inicio'],
                    $datos['fecha_fin'],
                    $datos['cargo'],
                    $datos['ubigeo_id'],
                    $datos['telefono'],
                    $datos['correo'],
                    $datos['es_actual'],
                ]);

                $idCreado = (int) $pdo->lastInsertId();

                $pdo->commit();

                http_response_code(201);

                echo json_encode(
                    [
                        'ok' => true,
                        'msg' => 'Información laboral registrada correctamente.',
                        'data' => [
                            'id' => $idCreado,
                        ],
                    ],
                    JSON_OPTIONS
                );
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $error;
            }

            break;
        case 'crear':
            if (
                strtoupper((string) (
                    $_SERVER['REQUEST_METHOD'] ?? 'GET'
                )) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $input = obtenerEntradaJson();

            $validacion = validarDatosInformacionLaboral(
                $pdo,
                $input
            );

            if ($validacion['errores'] !== []) {
                responderValidacion($validacion['errores']);

                break;
            }

            $datos = $validacion['datos'];

            try {
                $pdo->beginTransaction();

                if ($datos['es_actual'] === 1) {
                    $stmtDesmarcar = $pdo->prepare(
                        '
                    UPDATE INFORMACION_LABORAL
                    SET il_centro_laboral_actual = 0
                    WHERE col_id = ?
                '
                    );

                    $stmtDesmarcar->execute([
                        $datos['col_id'],
                    ]);
                }

                $stmtCrear = $pdo->prepare(
                    '
                INSERT INTO INFORMACION_LABORAL (
                    col_id,
                    il_nombre_centro_laboral,
                    il_ruc,
                    il_fecha_inicio,
                    il_fecha_fin,
                    il_cargo,
                    ubigeo_id,
                    il_telefono,
                    il_correo_corporativo,
                    il_centro_laboral_actual
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            '
                );

                $stmtCrear->execute([
                    $datos['col_id'],
                    $datos['centro_laboral'],
                    $datos['ruc'],
                    $datos['fecha_inicio'],
                    $datos['fecha_fin'],
                    $datos['cargo'],
                    $datos['ubigeo_id'],
                    $datos['telefono'],
                    $datos['correo'],
                    $datos['es_actual'],
                ]);

                $idCreado = (int) $pdo->lastInsertId();

                $pdo->commit();

                http_response_code(201);

                echo json_encode(
                    [
                        'ok' => true,
                        'msg' => 'Información laboral registrada correctamente.',
                        'data' => [
                            'id' => $idCreado,
                        ],
                    ],
                    JSON_OPTIONS
                );
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $error;
            }

            break;
        case 'actualizar':
            if (
                strtoupper((string) (
                    $_SERVER['REQUEST_METHOD'] ?? 'GET'
                )) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $input = obtenerEntradaJson();
            $ilId = (int) ($input['il_id'] ?? 0);

            if ($ilId <= 0) {
                responderValidacion([
                    'il_id' => 'No se recibió un registro válido.',
                ]);

                break;
            }

            $stmtExiste = $pdo->prepare(
                '
            SELECT il_id
            FROM INFORMACION_LABORAL
            WHERE il_id = ?
            LIMIT 1
        '
            );

            $stmtExiste->execute([$ilId]);

            if (!$stmtExiste->fetchColumn()) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'El registro laboral no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $validacion = validarDatosInformacionLaboral(
                $pdo,
                $input
            );

            if ($validacion['errores'] !== []) {
                responderValidacion($validacion['errores']);

                break;
            }

            $datos = $validacion['datos'];

            try {
                $pdo->beginTransaction();

                if ($datos['es_actual'] === 1) {
                    $stmtDesmarcar = $pdo->prepare(
                        '
                    UPDATE INFORMACION_LABORAL
                    SET il_centro_laboral_actual = 0
                    WHERE col_id = ?
                      AND il_id <> ?
                '
                    );

                    $stmtDesmarcar->execute([
                        $datos['col_id'],
                        $ilId,
                    ]);
                }

                $stmtActualizar = $pdo->prepare(
                    '
                UPDATE INFORMACION_LABORAL
                SET
                    col_id = ?,
                    il_nombre_centro_laboral = ?,
                    il_ruc = ?,
                    il_fecha_inicio = ?,
                    il_fecha_fin = ?,
                    il_cargo = ?,
                    ubigeo_id = ?,
                    il_telefono = ?,
                    il_correo_corporativo = ?,
                    il_centro_laboral_actual = ?
                WHERE il_id = ?
            '
                );

                $stmtActualizar->execute([
                    $datos['col_id'],
                    $datos['centro_laboral'],
                    $datos['ruc'],
                    $datos['fecha_inicio'],
                    $datos['fecha_fin'],
                    $datos['cargo'],
                    $datos['ubigeo_id'],
                    $datos['telefono'],
                    $datos['correo'],
                    $datos['es_actual'],
                    $ilId,
                ]);

                $pdo->commit();

                echo json_encode(
                    [
                        'ok' => true,
                        'msg' => 'Información laboral actualizada correctamente.',
                        'data' => [
                            'id' => $ilId,
                        ],
                    ],
                    JSON_OPTIONS
                );
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                throw $error;
            }

            break;
        case 'eliminar':
            if (
                strtoupper((string) (
                    $_SERVER['REQUEST_METHOD'] ?? 'GET'
                )) !== 'POST'
            ) {
                http_response_code(405);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Método no permitido.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $input = obtenerEntradaJson();
            $ilId = (int) ($input['il_id'] ?? 0);

            if ($ilId <= 0) {
                responderValidacion([
                    'il_id' => 'No se recibió un registro válido.',
                ]);

                break;
            }

            $stmtRegistro = $pdo->prepare(
                '
            SELECT
                il_id,
                il_nombre_centro_laboral
            FROM INFORMACION_LABORAL
            WHERE il_id = ?
            LIMIT 1
        '
            );

            $stmtRegistro->execute([$ilId]);

            $registro = $stmtRegistro->fetch(PDO::FETCH_ASSOC);

            if (!$registro) {
                http_response_code(404);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'El registro laboral no fue encontrado.',
                        'data' => [],
                    ],
                    JSON_OPTIONS
                );

                break;
            }

            $stmtEliminar = $pdo->prepare(
                '
            DELETE FROM INFORMACION_LABORAL
            WHERE il_id = ?
        '
            );

            $stmtEliminar->execute([$ilId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo confirmar la eliminación.'
                );
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Información laboral eliminada correctamente.',
                    'data' => [
                        'id' => $ilId,
                        'centro_laboral' => trim((string) (
                            $registro['il_nombre_centro_laboral'] ?? ''
                        )),
                    ],
                ],
                JSON_OPTIONS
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
                JSON_OPTIONS
            );

            break;
    }
} catch (PDOException $error) {
    error_log(
        'Error de base de datos en Información laboral: '
            . $error->getMessage()
    );

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,
            'msg' => 'No se pudo consultar la información laboral.',
            'data' => [],
        ],
        JSON_OPTIONS
    );
} catch (Throwable $error) {
    error_log(
        'Error inesperado en Información laboral: '
            . $error->getMessage()
    );

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,
            'msg' => 'Ocurrió un error inesperado.',
            'data' => [],
        ],
        JSON_OPTIONS
    );
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarFecha(mixed $fecha): string
{
    $valor = trim((string) $fecha);

    if ($valor === '') {
        return '';
    }

    return substr($valor, 0, 10);
}

function obtenerEntradaJson(): array
{
    $contenido = file_get_contents('php://input');
    $entrada = json_decode($contenido ?: '', true);

    return is_array($entrada)
        ? $entrada
        : $_POST;
}

function normalizarTextoNullable(mixed $valor): ?string
{
    $texto = trim((string) $valor);

    return $texto === ''
        ? null
        : $texto;
}

function validarFechaNullable(
    mixed $valor,
    string $campo,
    array &$errores
): ?string {
    $fecha = trim((string) $valor);

    if ($fecha === '') {
        return null;
    }

    $objetoFecha = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $fecha
    );

    $erroresFecha = DateTimeImmutable::getLastErrors();

    $esValida = $objetoFecha !== false
        && (
            $erroresFecha === false
            || (
                $erroresFecha['warning_count'] === 0
                && $erroresFecha['error_count'] === 0
            )
        )
        && $objetoFecha->format('Y-m-d') === $fecha;

    if (!$esValida) {
        $errores[$campo] = 'La fecha ingresada no es válida.';

        return null;
    }

    return $fecha;
}

function validarDatosInformacionLaboral(
    PDO $pdo,
    array $input
): array {
    $errores = [];

    $colId = (int) ($input['col_id'] ?? 0);

    $centroLaboral = preg_replace(
        '/\s+/u',
        ' ',
        trim((string) (
            $input['il_nombre_centro_laboral'] ?? ''
        ))
    ) ?? '';

    $ruc = normalizarTextoNullable(
        $input['il_ruc'] ?? null
    );

    $cargo = normalizarTextoNullable(
        $input['il_cargo'] ?? null
    );

    $ubigeoId = normalizarTextoNullable(
        $input['ubigeo_id'] ?? null
    );

    $telefono = normalizarTextoNullable(
        $input['il_telefono'] ?? null
    );

    $correo = normalizarTextoNullable(
        $input['il_correo_corporativo'] ?? null
    );

    $esActual = filter_var(
        $input['il_centro_laboral_actual'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    ) ? 1 : 0;

    if ($colId <= 0) {
        $errores['col_id'] =
            'Selecciona un colegiado válido.';
    } else {
        $stmtColegiado = $pdo->prepare(
            '
                SELECT col_id
                FROM COLEGIADO
                WHERE col_id = ?
                LIMIT 1
            '
        );

        $stmtColegiado->execute([$colId]);

        if (!$stmtColegiado->fetchColumn()) {
            $errores['col_id'] =
                'El colegiado seleccionado no existe.';
        }
    }

    if ($centroLaboral === '') {
        $errores['il_nombre_centro_laboral'] =
            'Ingresa el nombre del centro laboral.';
    } elseif (mb_strlen($centroLaboral, 'UTF-8') > 255) {
        $errores['il_nombre_centro_laboral'] =
            'El centro laboral admite como máximo 255 caracteres.';
    }

    if (
        $ruc !== null
        && !preg_match('/^\d{11}$/', $ruc)
    ) {
        $errores['il_ruc'] =
            'El RUC debe contener exactamente 11 dígitos.';
    }

    if (
        $cargo !== null
        && mb_strlen($cargo, 'UTF-8') > 255
    ) {
        $errores['il_cargo'] =
            'El cargo admite como máximo 255 caracteres.';
    }

    if (
        $telefono !== null
        && mb_strlen($telefono, 'UTF-8') > 255
    ) {
        $errores['il_telefono'] =
            'El teléfono admite como máximo 255 caracteres.';
    }

    if ($correo !== null) {
        if (
            mb_strlen($correo, 'UTF-8') > 255
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
        ) {
            $errores['il_correo_corporativo'] =
                'Ingresa un correo corporativo válido.';
        }
    }

    $fechaInicio = validarFechaNullable(
        $input['il_fecha_inicio'] ?? null,
        'il_fecha_inicio',
        $errores
    );

    $fechaFin = validarFechaNullable(
        $input['il_fecha_fin'] ?? null,
        'il_fecha_fin',
        $errores
    );

    if (
        $fechaInicio !== null
        && $fechaFin !== null
        && $fechaFin < $fechaInicio
    ) {
        $errores['il_fecha_fin'] =
            'La fecha de fin no puede ser anterior a la fecha de inicio.';
    }

    if ($ubigeoId !== null) {
        if (!preg_match('/^\d{6}$/', $ubigeoId)) {
            $errores['ubigeo_id'] =
                'El ubigeo seleccionado no es válido.';
        } else {
            $stmtUbigeo = $pdo->prepare(
                '
                    SELECT ubigeo_id
                    FROM UBIGEO
                    WHERE ubigeo_id = ?
                    LIMIT 1
                '
            );

            $stmtUbigeo->execute([$ubigeoId]);

            if (!$stmtUbigeo->fetchColumn()) {
                $errores['ubigeo_id'] =
                    'El ubigeo seleccionado no existe.';
            }
        }
    }

    return [
        'errores' => $errores,
        'datos' => [
            'col_id' => $colId,
            'centro_laboral' => $centroLaboral,
            'ruc' => $ruc,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'cargo' => $cargo,
            'ubigeo_id' => $ubigeoId,
            'telefono' => $telefono,
            'correo' => $correo,
            'es_actual' => $esActual,
        ],
    ];
}

function responderValidacion(array $errores): void
{
    http_response_code(422);

    echo json_encode(
        [
            'ok' => false,
            'msg' => 'Revisa los campos señalados.',
            'errors' => $errores,
            'data' => [],
        ],
        JSON_OPTIONS
    );
}
