<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Familiares -- maestro/detalle (colegiado -> sus familiares)
|--------------------------------------------------------------------------
|
| FAMILIAR ya existía en el esquema con col_id, pero esta API nunca lo
| usaba: "listar" traía TODOS los familiares de TODOS los colegiados
| mezclados, sin poder crear/editar/eliminar nada (solo esa acción
| existía). Se reescribe completa siguiendo el mismo patrón que
| api/gestion_colegiado/sanciones.php -- PDO vía core/db.php,
| isLoggedIn() con 401 JSON, hasPermission() por acción (mapa
| $accionesPorPermiso) con 403 JSON, y las 2 vistas (listar_colegiados /
| listar_por_colegiado) que ya usan formaciones_profesionales.php y
| sanciones.php.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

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
    'view' => ['listar_colegiados', 'listar_por_colegiado', 'catalogos', 'obtener'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('familiar', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Devuelve el id del vínculo/tipo de documento si existe y está activo,
| o null. Se usa para validar lo que llega del formulario.
|--------------------------------------------------------------------------
*/

function vinculoFamiliarValido(PDO $pdo, int $vfId): bool
{
    $stmt = $pdo->prepare('SELECT vf_id FROM VINCULO_FAMILIAR WHERE vf_id = ? AND vf_estado = 1 LIMIT 1');
    $stmt->execute([$vfId]);

    return (bool) $stmt->fetchColumn();
}

function tipoDocumentoValido(PDO $pdo, string $tipoDocidenId): bool
{
    $stmt = $pdo->prepare('SELECT tipo_dociden_id FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_id = ? AND tipo_dociden_estado = 1 LIMIT 1');
    $stmt->execute([$tipoDocidenId]);

    return (bool) $stmt->fetchColumn();
}

function ubigeoValido(PDO $pdo, string $ubigeoId): bool
{
    $stmt = $pdo->prepare('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
    $stmt->execute([$ubigeoId]);

    return (bool) $stmt->fetchColumn();
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar colegiados (con conteo de familiares)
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
                    COUNT(f.fam_id) AS total_familiares
                FROM COLEGIADO c
                INNER JOIN PERSONA p ON c.per_id = p.per_id
                LEFT JOIN FAMILIAR f ON c.col_id = f.col_id
                GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
                ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                if ($nombreCompleto === ',') {
                    $nombreCompleto = 'colegiado #' . $f['col_id'];
                }

                $data[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto,
                    'total_familiares' => (int) $f['total_familiares'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: familiares de un colegiado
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

            $stmt = $pdo->prepare('
                SELECT
                    f.fam_id, f.col_id, f.fam_apenom, f.tipo_dociden_id, f.fam_nro_dociden,
                    f.vf_id, f.fam_telefono, f.fam_celular, f.ubigeo_id, f.fam_email, f.fam_estado,
                    vf.vf_nombre,
                    td.tipo_dociden_abreviatura,
                    u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
                FROM FAMILIAR f
                LEFT JOIN VINCULO_FAMILIAR vf ON vf.vf_id = f.vf_id
                LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = f.tipo_dociden_id
                LEFT JOIN UBIGEO u ON u.ubigeo_id = f.ubigeo_id
                WHERE f.col_id = ?
                ORDER BY f.fam_id DESC
            ');
            $stmt->execute([$colId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $documento = '';

                if (!empty($f['fam_nro_dociden'])) {
                    $abreviatura = trim((string) ($f['tipo_dociden_abreviatura'] ?? ''));
                    $documento = ($abreviatura !== '' ? $abreviatura . ' ' : '') . trim((string) $f['fam_nro_dociden']);
                }

                $ubigeoTexto = implode(', ', array_filter([
                    trim((string) ($f['ubigeo_dep'] ?? '')),
                    trim((string) ($f['ubigeo_prov'] ?? '')),
                    trim((string) ($f['ubigeo_dis'] ?? '')),
                ], static fn (string $valor): bool => $valor !== ''));

                $data[] = [
                    'fam_id' => (int) $f['fam_id'],
                    'col_id' => (int) $f['col_id'],
                    'fam_apenom' => (string) $f['fam_apenom'],
                    'tipo_dociden_id' => trim((string) ($f['tipo_dociden_id'] ?? '')),
                    'fam_nro_dociden' => trim((string) ($f['fam_nro_dociden'] ?? '')),
                    'documento_texto' => $documento !== '' ? $documento : '-',
                    'vf_id' => (int) $f['vf_id'],
                    'vf_nombre' => trim((string) ($f['vf_nombre'] ?? '-')),
                    'fam_telefono' => trim((string) ($f['fam_telefono'] ?? '')),
                    'fam_celular' => trim((string) ($f['fam_celular'] ?? '')),
                    'ubigeo_id' => trim((string) ($f['ubigeo_id'] ?? '')),
                    'ubigeo_texto' => $ubigeoTexto,
                    'fam_email' => trim((string) ($f['fam_email'] ?? '')),
                    'fam_estado' => (int) $f['fam_estado'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Familiares obtenidos.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: catálogos para el formulario (vínculos, tipos de documento, ubigeos)
        |--------------------------------------------------------------------------
        */

        case 'catalogos':
            $vinculos = $pdo->query('
                SELECT vf_id, vf_nombre FROM VINCULO_FAMILIAR WHERE vf_estado = 1 ORDER BY vf_nombre ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            $tiposDocumento = $pdo->query('
                SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura
                FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1 ORDER BY tipo_dociden_nombre ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            $filasUbigeo = $pdo->query('
                SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis
                FROM UBIGEO
                ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            // Igual forma que api/gestion_colegiado/informaciones_laborales.php
            // (action=catalogos): departamento/provincia/distrito por
            // separado, para el combo en cascada del formulario (antes un
            // solo <select> con las 3 concatenadas, sin forma de filtrar).
            $ubigeos = array_map(static function (array $fila): array {
                return [
                    'id' => trim((string) ($fila['ubigeo_id'] ?? '')),
                    'departamento' => trim((string) ($fila['ubigeo_dep'] ?? '')),
                    'provincia' => trim((string) ($fila['ubigeo_prov'] ?? '')),
                    'distrito' => trim((string) ($fila['ubigeo_dis'] ?? '')),
                ];
            }, $filasUbigeo);

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'vinculos' => $vinculos,
                        'tipos_documento' => $tiposDocumento,
                        'ubigeos' => $ubigeos,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener un familiar puntual (para editar)
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $famId = (int) ($_REQUEST['fam_id'] ?? 0);

            if ($famId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmt = $pdo->prepare('
                SELECT fam_id, col_id, fam_apenom, tipo_dociden_id, fam_nro_dociden,
                       vf_id, fam_telefono, fam_celular, ubigeo_id, fam_email, fam_estado
                FROM FAMILIAR WHERE fam_id = ? LIMIT 1
            ');
            $stmt->execute([$famId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'fam_id' => (int) $fila['fam_id'],
                        'col_id' => (int) $fila['col_id'],
                        'fam_apenom' => (string) $fila['fam_apenom'],
                        'tipo_dociden_id' => trim((string) ($fila['tipo_dociden_id'] ?? '')),
                        'fam_nro_dociden' => trim((string) ($fila['fam_nro_dociden'] ?? '')),
                        'vf_id' => (int) $fila['vf_id'],
                        'fam_telefono' => trim((string) ($fila['fam_telefono'] ?? '')),
                        'fam_celular' => trim((string) ($fila['fam_celular'] ?? '')),
                        'ubigeo_id' => trim((string) ($fila['ubigeo_id'] ?? '')),
                        'fam_email' => trim((string) ($fila['fam_email'] ?? '')),
                        'fam_estado' => (int) $fila['fam_estado'],
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: registrar/actualizar un familiar
        |--------------------------------------------------------------------------
        */

        case 'crear':
        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $famId = (int) ($input['fam_id'] ?? 0);
            $colId = (int) ($input['col_id'] ?? 0);
            $apenom = trim((string) ($input['fam_apenom'] ?? ''));
            $apenom = preg_replace('/\s+/u', ' ', $apenom) ?? $apenom;
            $vfId = (int) ($input['vf_id'] ?? 0);
            $tipoDociden = trim((string) ($input['tipo_dociden_id'] ?? ''));
            $nroDociden = trim((string) ($input['fam_nro_dociden'] ?? ''));
            $telefono = trim((string) ($input['fam_telefono'] ?? ''));
            $celular = trim((string) ($input['fam_celular'] ?? ''));
            $ubigeoId = trim((string) ($input['ubigeo_id'] ?? ''));
            $email = trim((string) ($input['fam_email'] ?? ''));

            if ($action === 'actualizar' && $famId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Registro no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $errores = [];

            $stmtColegiado = $pdo->prepare('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1');
            $stmtColegiado->execute([$colId]);

            if ($colId <= 0 || !$stmtColegiado->fetch(PDO::FETCH_ASSOC)) {
                $errores['col_id'] = 'El colegiado seleccionado no es válido.';
            }

            if ($apenom === '') {
                $errores['fam_apenom'] = 'Ingresa el nombre completo del familiar.';
            } elseif (mb_strlen($apenom, 'UTF-8') > 255) {
                $errores['fam_apenom'] = 'El nombre admite como máximo 255 caracteres.';
            }

            if ($vfId <= 0 || !vinculoFamiliarValido($pdo, $vfId)) {
                $errores['vf_id'] = 'Selecciona un vínculo familiar válido.';
            }

            // Documento: se piden en pareja -- si se ingresa uno, el otro
            // también es obligatorio; si no se ingresa ninguno, es opcional.
            if ($tipoDociden !== '' && $nroDociden === '') {
                $errores['fam_nro_dociden'] = 'Ingresa el número de documento.';
            } elseif ($nroDociden !== '' && $tipoDociden === '') {
                $errores['tipo_dociden_id'] = 'Selecciona el tipo de documento.';
            } elseif ($tipoDociden !== '' && !tipoDocumentoValido($pdo, $tipoDociden)) {
                $errores['tipo_dociden_id'] = 'Selecciona un tipo de documento válido.';
            } elseif ($nroDociden !== '' && mb_strlen($nroDociden, 'UTF-8') > 20) {
                $errores['fam_nro_dociden'] = 'El número de documento admite como máximo 20 caracteres.';
            }

            if ($telefono !== '' && mb_strlen($telefono, 'UTF-8') > 20) {
                $errores['fam_telefono'] = 'El teléfono admite como máximo 20 caracteres.';
            }

            if ($celular !== '' && mb_strlen($celular, 'UTF-8') > 20) {
                $errores['fam_celular'] = 'El celular admite como máximo 20 caracteres.';
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errores['fam_email'] = 'Ingresa un correo electrónico válido.';
            }

            if ($ubigeoId !== '' && !ubigeoValido($pdo, $ubigeoId)) {
                $errores['ubigeo_id'] = 'Selecciona una ubicación válida.';
            }

            if (!empty($errores)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $tipoDocidenSql = $tipoDociden !== '' ? $tipoDociden : null;
            $nroDocidenSql = $nroDociden !== '' ? $nroDociden : null;
            $telefonoSql = $telefono !== '' ? $telefono : null;
            $celularSql = $celular !== '' ? $celular : null;
            $ubigeoSql = $ubigeoId !== '' ? $ubigeoId : null;
            $emailSql = $email !== '' ? $email : null;

            if ($action === 'actualizar') {
                $stmtExiste = $pdo->prepare('SELECT fam_id FROM FAMILIAR WHERE fam_id = ? LIMIT 1');
                $stmtExiste->execute([$famId]);

                if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'msg' => 'El familiar no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $stmt = $pdo->prepare('
                    UPDATE FAMILIAR
                    SET col_id = ?, fam_apenom = ?, tipo_dociden_id = ?, fam_nro_dociden = ?,
                        vf_id = ?, fam_telefono = ?, fam_celular = ?, ubigeo_id = ?, fam_email = ?
                    WHERE fam_id = ?
                ');
                $stmt->execute([$colId, $apenom, $tipoDocidenSql, $nroDocidenSql, $vfId, $telefonoSql, $celularSql, $ubigeoSql, $emailSql, $famId]);

                $msg = 'Familiar actualizado correctamente.';
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO FAMILIAR (col_id, fam_apenom, tipo_dociden_id, fam_nro_dociden, vf_id, fam_telefono, fam_celular, ubigeo_id, fam_email, fam_estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ');
                $stmt->execute([$colId, $apenom, $tipoDocidenSql, $nroDocidenSql, $vfId, $telefonoSql, $celularSql, $ubigeoSql, $emailSql]);

                $msg = 'Familiar registrado correctamente.';
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activo <-> inactivo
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

            $famId = (int) ($input['fam_id'] ?? 0);

            $stmt = $pdo->prepare('SELECT fam_id, fam_estado FROM FAMILIAR WHERE fam_id = ? LIMIT 1');
            $stmt->execute([$famId]);
            $registro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$registro) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El familiar no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = ((int) $registro['fam_estado'] === 1) ? 0 : 1;

            $pdo->prepare('UPDATE FAMILIAR SET fam_estado = ? WHERE fam_id = ?')->execute([$nuevoEstado, $famId]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $nuevoEstado === 1 ? 'Familiar marcado como activo.' : 'Familiar marcado como inactivo.',
                    'data' => ['fam_id' => $famId, 'fam_estado' => $nuevoEstado],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar un familiar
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

            $famId = (int) ($input['fam_id'] ?? 0);

            $stmt = $pdo->prepare('SELECT fam_id FROM FAMILIAR WHERE fam_id = ? LIMIT 1');
            $stmt->execute([$famId]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // fam_id no es referenciado por ninguna otra tabla del esquema
            // -- puede eliminarse directamente, igual que en sanciones.php.
            $pdo->prepare('DELETE FROM FAMILIAR WHERE fam_id = ?')->execute([$famId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Familiar eliminado correctamente.', 'data' => ['fam_id' => $famId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Familiares: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Familiares: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
