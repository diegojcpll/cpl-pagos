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

function formatearFecha(?string $fecha): string
{
    if (empty($fecha)) {
        return '';
    }

    $timestamp = strtotime($fecha);

    return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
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
        | GET: listar colegiados (con conteo de formaciones)
        |--------------------------------------------------------------------------
        */

        case 'listar_colegiados':
            $sql = '
                SELECT
                    c.col_id,
                    c.col_nro_registro_cpp,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nombres,
                    COUNT(fp.fp_id) AS total_formaciones
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN FORMACION_PROFESIONAL fp ON c.col_id = fp.col_id
                GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $stmt = $pdo->query($sql);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                if ($nombreCompleto === ',') {
                    $nombreCompleto = 'Colegiado #' . $f['col_id'];
                }

                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto,
                    'total_formaciones' => (int) $f['total_formaciones'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: formaciones de un colegiado
        |--------------------------------------------------------------------------
        */

        case 'listar_por_colegiado':
            $colId = (int) ($_REQUEST['col_id'] ?? 0);

            if ($colId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $sql = '
                SELECT
                    fp.fp_id,
                    fp.col_id,
                    fp.ceu_id,
                    fp.ga_id,
                    fp.fp_fecha_reg_titulo,
                    fp.fp_especialidad,
                    ceu.ceu_nombre,
                    ga.ga_nombre
                FROM FORMACION_PROFESIONAL fp
                LEFT JOIN CENTRO_EST_UNIV ceu ON fp.ceu_id = ceu.ceu_id
                LEFT JOIN GRADO_ACADEMICO ga ON fp.ga_id = ga.ga_id
                WHERE fp.col_id = ?
                ORDER BY fp.fp_id DESC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$colId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'fp_id' => (int) $f['fp_id'],
                    'col_id' => (int) $f['col_id'],
                    'ceu_nombre' => trim((string) ($f['ceu_nombre'] ?? '-')) ?: '-',
                    'fp_fecha_reg_titulo' => formatearFecha($f['fp_fecha_reg_titulo'] ?? null) ?: '-',
                    'ga_nombre' => trim((string) ($f['ga_nombre'] ?? '-')) ?: '-',
                    'fp_especialidad' => trim((string) ($f['fp_especialidad'] ?? '-')) ?: '-',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Formaciones obtenidas.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: combos para el formulario (centros de estudio y grados)
        |--------------------------------------------------------------------------
        */

        case 'obtener_combos':
            $centros = $pdo->query(
                'SELECT ceu_id, ceu_nombre FROM CENTRO_EST_UNIV WHERE ceu_estado = 1 ORDER BY ceu_nombre ASC'
            )->fetchAll(PDO::FETCH_ASSOC);

            $grados = $pdo->query(
                'SELECT ga_id, ga_nombre FROM GRADO_ACADEMICO WHERE ga_estado = 1 ORDER BY ga_id ASC'
            )->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(
                ['ok' => true, 'data' => ['centros' => $centros, 'grados' => $grados]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener una formación puntual (para editar)
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $fpId = (int) ($_REQUEST['fp_id'] ?? 0);

            if ($fpId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmt = $pdo->prepare(
                'SELECT
                    fp.fp_id, fp.col_id, fp.ceu_id, fp.ga_id,
                    fp.fp_especialidad, fp.fp_fecha_reg_titulo,
                    ceu.ceu_nombre, ga.ga_nombre
                 FROM FORMACION_PROFESIONAL fp
                 LEFT JOIN CENTRO_EST_UNIV ceu ON fp.ceu_id = ceu.ceu_id
                 LEFT JOIN GRADO_ACADEMICO ga ON fp.ga_id = ga.ga_id
                 WHERE fp.fp_id = ? LIMIT 1'
            );
            $stmt->execute([$fpId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $fechaIso = '';

            if (!empty($fila['fp_fecha_reg_titulo'])) {
                $t = strtotime((string) $fila['fp_fecha_reg_titulo']);
                $fechaIso = $t !== false ? date('Y-m-d', $t) : '';
            }

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'fp_id' => (int) $fila['fp_id'],
                        'col_id' => (int) $fila['col_id'],
                        'ceu_id' => (int) $fila['ceu_id'],
                        'ceu_nombre' => (string) ($fila['ceu_nombre'] ?? ''),
                        'ga_id' => (int) $fila['ga_id'],
                        'ga_nombre' => (string) ($fila['ga_nombre'] ?? ''),
                        'fp_especialidad' => (string) ($fila['fp_especialidad'] ?? ''),
                        'fecha_titulo' => $fechaIso,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: registrar o actualizar una formación
        |--------------------------------------------------------------------------
        */

        case 'guardar':
            if (!requerirMetodoPost()) {
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $fpId = (int) ($input['fp_id'] ?? 0);
            $colId = (int) ($input['col_id'] ?? 0);
            $ceuId = (int) ($input['ceu_id'] ?? 0);
            $gaId = (int) ($input['ga_id'] ?? 0);
            $especialidad = trim((string) ($input['fp_especialidad'] ?? ''));
            $especialidad = preg_replace('/\s+/u', ' ', $especialidad) ?? $especialidad;
            $fechaTituloRaw = trim((string) ($input['fp_fecha_reg_titulo'] ?? ''));

            $errores = [];

            if ($colId <= 0) {
                $errores['col_id'] = 'Colegiado no válido.';
            }

            if ($ceuId <= 0) {
                $errores['ceu_id'] = 'Selecciona la universidad/centro de estudios.';
            }

            if ($gaId <= 0) {
                $errores['ga_id'] = 'Selecciona el grado académico.';
            }

            if ($especialidad === '') {
                $errores['fp_especialidad'] = 'Ingresa la especialidad.';
            } elseif (mb_strlen($especialidad, 'UTF-8') > 255) {
                $errores['fp_especialidad'] = 'La especialidad admite como máximo 255 caracteres.';
            }

            $fechaTitulo = null;

            if ($fechaTituloRaw !== '') {
                /*
                 * strtotime() por sí solo no basta: normaliza fechas de
                 * calendario inválidas ("2023-02-30") en vez de
                 * rechazarlas, y ese valor terminaba guardándose crudo.
                 * checkdate() sí valida que el día exista para ese mes/año.
                 */
                $fechaValida = false;

                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fechaTituloRaw, $partesFecha)) {
                    $fechaValida = checkdate((int) $partesFecha[2], (int) $partesFecha[3], (int) $partesFecha[1]);
                }

                if (!$fechaValida) {
                    $errores['fp_fecha_reg_titulo'] = 'La fecha ingresada no es válida.';
                } else {
                    $fechaTitulo = $fechaTituloRaw . ' 00:00:00';
                }
            }

            if (!empty($errores)) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if ($fpId > 0) {
                $stmtExisteFormacion = $pdo->prepare('SELECT fp_id FROM FORMACION_PROFESIONAL WHERE fp_id = ? LIMIT 1');
                $stmtExisteFormacion->execute([$fpId]);

                if (!$stmtExisteFormacion->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(404);

                    echo json_encode(
                        ['ok' => false, 'msg' => 'La formación académica no fue encontrada.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    break;
                }

                $stmt = $pdo->prepare(
                    'UPDATE FORMACION_PROFESIONAL
                     SET ceu_id = ?, ga_id = ?, fp_especialidad = ?, fp_fecha_reg_titulo = ?
                     WHERE fp_id = ?'
                );
                $stmt->execute([$ceuId, $gaId, $especialidad, $fechaTitulo, $fpId]);

                $msg = 'Formación académica actualizada correctamente.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO FORMACION_PROFESIONAL (col_id, ceu_id, ga_id, fp_especialidad, fp_fecha_reg_titulo)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$colId, $ceuId, $gaId, $especialidad, $fechaTitulo]);

                $msg = 'Formación académica registrada correctamente.';
            }

            echo json_encode(
                ['ok' => true, 'msg' => $msg],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar una formación
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (!requerirMetodoPost()) {
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $fpId = (int) ($input['fp_id'] ?? 0);

            if ($fpId <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Registro no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtExiste = $pdo->prepare('SELECT fp_id FROM FORMACION_PROFESIONAL WHERE fp_id = ? LIMIT 1');
            $stmtExiste->execute([$fpId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * fp_id no es referenciado por ninguna otra tabla (verificado
             * contra information_schema) — puede eliminarse directamente.
             */
            $stmt = $pdo->prepare('DELETE FROM FORMACION_PROFESIONAL WHERE fp_id = ?');
            $stmt->execute([$fpId]);

            if ($stmt->rowCount() !== 1) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'La formación ya no existe; puede que haya sido eliminada por otra persona.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Formación eliminada correctamente.', 'data' => ['fp_id' => $fpId]],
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
    error_log('Error de base de datos en Formaciones profesionales: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $error) {
    error_log('Error inesperado en Formaciones profesionales: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
