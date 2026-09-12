<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| CONVOCATORIA es una tabla nueva (ver
| extra_sql/adicional13_asamblea_general.sql): no existía ninguna tabla
| de asamblea/convocatoria en el esquema. Basada en el Capítulo 2 "DE
| LAS ASAMBLEAS DEPARTAMENTALES" del ESTATUTO-2024 (Art. 56-58): la
| convocatoria debe indicar fecha, lugar, hora y agenda; se notifica
| con 8 días de anticipación (ordinaria) o 5 días (extraordinaria); si
| no hay quórum en la primera citación, hay una segunda citación.
|
| Mismo patrón que api/curso_evento.php (hermano real dentro del área
| 'eventos'): isLoggedIn() con 401 JSON, hasPermission() por acción con
| 403 JSON.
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
    'view' => ['listar', 'obtener'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('convocatoria_asamblea', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

const CONVOCATORIA_TIPOS = ['Ordinaria', 'Extraordinaria'];
const CONVOCATORIA_ESTADOS = ['Programada', 'Realizada', 'Cancelada'];

function formatearFecha(?string $fecha): string
{
    if (empty($fecha)) {
        return '';
    }

    $timestamp = strtotime($fecha);

    return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
}

function formatearHora(?string $hora): string
{
    if (empty($hora)) {
        return '';
    }

    $timestamp = strtotime($hora);

    return $timestamp !== false ? date('h:i A', $timestamp) : '';
}

function fechaSqlValida(string $fecha): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)) {
        return false;
    }

    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar convocatorias
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    c.conv_id, c.conv_tipo, c.conv_fecha, c.conv_hora, c.conv_lugar,
                    c.conv_estado,
                    (SELECT COUNT(*) FROM ASISTENCIA_ASAMBLEA a WHERE a.conv_id = c.conv_id AND a.asa_presente = 1) AS asistentes
                FROM CONVOCATORIA c
                ORDER BY c.conv_fecha DESC, c.conv_hora DESC
            ';

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $data[] = [
                    'conv_id' => (int) $f['conv_id'],
                    'conv_tipo' => (string) $f['conv_tipo'],
                    'conv_fecha' => formatearFecha($f['conv_fecha']),
                    'conv_hora' => formatearHora($f['conv_hora']),
                    'conv_lugar' => (string) $f['conv_lugar'],
                    'conv_estado' => (string) $f['conv_estado'],
                    'asistentes' => (int) $f['asistentes'],
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Convocatorias listadas.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener una convocatoria puntual (para editar)
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $convId = (int) ($_REQUEST['conv_id'] ?? 0);

            if ($convId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmt = $pdo->prepare('SELECT * FROM CONVOCATORIA WHERE conv_id = ? LIMIT 1');
            $stmt->execute([$convId]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'data' => [
                        'conv_id' => (int) $fila['conv_id'],
                        'conv_tipo' => (string) $fila['conv_tipo'],
                        'conv_fecha' => $fila['conv_fecha'],
                        'conv_hora' => substr((string) $fila['conv_hora'], 0, 5),
                        'conv_lugar' => (string) $fila['conv_lugar'],
                        'conv_agenda' => (string) $fila['conv_agenda'],
                        'conv_fecha_publicacion' => $fila['conv_fecha_publicacion'],
                        'conv_fecha_segunda_citacion' => $fila['conv_fecha_segunda_citacion'],
                        'conv_hora_segunda_citacion' => $fila['conv_hora_segunda_citacion'] !== null ? substr((string) $fila['conv_hora_segunda_citacion'], 0, 5) : null,
                        'conv_estado' => (string) $fila['conv_estado'],
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear/actualizar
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

            $convId = (int) ($input['conv_id'] ?? 0);
            $tipo = trim((string) ($input['conv_tipo'] ?? ''));
            $fecha = trim((string) ($input['conv_fecha'] ?? ''));
            $hora = trim((string) ($input['conv_hora'] ?? ''));
            $lugar = trim((string) ($input['conv_lugar'] ?? ''));
            $agenda = trim((string) ($input['conv_agenda'] ?? ''));
            $fechaPublicacion = trim((string) ($input['conv_fecha_publicacion'] ?? ''));
            $fechaSegunda = trim((string) ($input['conv_fecha_segunda_citacion'] ?? ''));
            $horaSegunda = trim((string) ($input['conv_hora_segunda_citacion'] ?? ''));
            $estado = trim((string) ($input['conv_estado'] ?? 'Programada'));

            if ($action === 'actualizar' && $convId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Registro no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $errores = [];

            if (!in_array($tipo, CONVOCATORIA_TIPOS, true)) {
                $errores['conv_tipo'] = 'Selecciona el tipo de asamblea.';
            }

            if ($fecha === '' || !fechaSqlValida($fecha)) {
                $errores['conv_fecha'] = 'Ingresa una fecha válida.';
            }

            if ($hora === '' || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
                $errores['conv_hora'] = 'Ingresa una hora válida.';
            }

            if ($lugar === '') {
                $errores['conv_lugar'] = 'Ingresa el lugar de la sesión.';
            } elseif (mb_strlen($lugar, 'UTF-8') > 255) {
                $errores['conv_lugar'] = 'El lugar admite como máximo 255 caracteres.';
            }

            if ($agenda === '') {
                $errores['conv_agenda'] = 'Ingresa la agenda (orden del día).';
            }

            if ($fechaPublicacion !== '' && !fechaSqlValida($fechaPublicacion)) {
                $errores['conv_fecha_publicacion'] = 'La fecha de publicación no es válida.';
            }

            // Art. 54 (aplicado por analogía a la Asamblea Departamental):
            // si no se reúne el quórum en la primera citación, hay una
            // segunda -- ambos campos (fecha y hora) son opcionales,
            // pero si se da uno se exige el otro.
            if (($fechaSegunda !== '') !== ($horaSegunda !== '')) {
                $errores['conv_fecha_segunda_citacion'] = 'Completa fecha y hora de la segunda citación, o deja ambas vacías.';
            } elseif ($fechaSegunda !== '' && !fechaSqlValida($fechaSegunda)) {
                $errores['conv_fecha_segunda_citacion'] = 'La fecha de la segunda citación no es válida.';
            } elseif ($horaSegunda !== '' && !preg_match('/^\d{2}:\d{2}$/', $horaSegunda)) {
                $errores['conv_hora_segunda_citacion'] = 'La hora de la segunda citación no es válida.';
            }

            if (!in_array($estado, CONVOCATORIA_ESTADOS, true)) {
                $errores['conv_estado'] = 'Estado no válido.';
            }

            if (!empty($errores)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $fechaPublicacionSql = $fechaPublicacion !== '' ? $fechaPublicacion : null;
            $fechaSegundaSql = $fechaSegunda !== '' ? $fechaSegunda : null;
            $horaSegundaSql = $horaSegunda !== '' ? $horaSegunda : null;

            if ($action === 'actualizar') {
                $stmtExiste = $pdo->prepare('SELECT conv_id FROM CONVOCATORIA WHERE conv_id = ? LIMIT 1');
                $stmtExiste->execute([$convId]);

                if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'msg' => 'La convocatoria no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $stmt = $pdo->prepare('
                    UPDATE CONVOCATORIA
                    SET conv_tipo = ?, conv_fecha = ?, conv_hora = ?, conv_lugar = ?, conv_agenda = ?,
                        conv_fecha_publicacion = ?, conv_fecha_segunda_citacion = ?, conv_hora_segunda_citacion = ?,
                        conv_estado = ?
                    WHERE conv_id = ?
                ');
                $stmt->execute([
                    $tipo, $fecha, $hora, $lugar, $agenda,
                    $fechaPublicacionSql, $fechaSegundaSql, $horaSegundaSql,
                    $estado, $convId,
                ]);

                $msg = 'Convocatoria actualizada correctamente.';
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO CONVOCATORIA (
                        conv_tipo, conv_fecha, conv_hora, conv_lugar, conv_agenda,
                        conv_fecha_publicacion, conv_fecha_segunda_citacion, conv_hora_segunda_citacion, conv_estado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $tipo, $fecha, $hora, $lugar, $agenda,
                    $fechaPublicacionSql, $fechaSegundaSql, $horaSegundaSql, $estado,
                ]);

                $msg = 'Convocatoria registrada correctamente.';
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar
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

            $convId = (int) ($input['conv_id'] ?? 0);

            $stmtExiste = $pdo->prepare('SELECT conv_id FROM CONVOCATORIA WHERE conv_id = ? LIMIT 1');
            $stmtExiste->execute([$convId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM ASISTENCIA_ASAMBLEA WHERE conv_id = ?');
            $stmtRelaciones->execute([$convId]);
            $cantidad = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidad > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => "No se puede eliminar: ya tiene {$cantidad} registro(s) de asistencia asociados.", 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmt = $pdo->prepare('DELETE FROM CONVOCATORIA WHERE conv_id = ?');
            $stmt->execute([$convId]);

            if ($stmt->rowCount() !== 1) {
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'La convocatoria ya no existe; puede que haya sido eliminada por otra persona.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            echo json_encode(['ok' => true, 'msg' => 'Convocatoria eliminada correctamente.', 'data' => ['conv_id' => $convId]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Convocatoria de asamblea: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Convocatoria de asamblea: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
