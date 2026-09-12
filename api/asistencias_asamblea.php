<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| ASISTENCIA_ASAMBLEA es una tabla nueva, hermana de CONVOCATORIA (ver
| extra_sql/adicional13_asamblea_general.sql). El padrón de la asamblea
| se calcula sobre los colegiados con esthab = "Habilitado" (Art. 56.a
| del Estatuto: "los miembros ordinarios hábiles a la fecha de la
| convocatoria"; Art. 12: la habilitación no distingue por categoría).
| El quórum (Art. 54, aplicado por analogía a la Asamblea
| Departamental) es la mitad más uno de los miembros acreditados.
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
    'view' => ['listar_convocatorias', 'listar_asistencia'],
    'edit' => ['marcar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('asistencias_asamblea', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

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

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar convocatorias (para elegir de cuál ver asistencia)
        |--------------------------------------------------------------------------
        */

        case 'listar_convocatorias':
            $sql = '
                SELECT
                    c.conv_id, c.conv_tipo, c.conv_fecha, c.conv_hora, c.conv_lugar, c.conv_estado,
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
        | GET: checklist de asistencia de una convocatoria
        |--------------------------------------------------------------------------
        */

        case 'listar_asistencia':
            $convId = (int) ($_REQUEST['conv_id'] ?? 0);

            if ($convId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Identificador de convocatoria no válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtConv = $pdo->prepare('SELECT conv_id, conv_tipo, conv_fecha, conv_hora, conv_lugar, conv_estado FROM CONVOCATORIA WHERE conv_id = ? LIMIT 1');
            $stmtConv->execute([$convId]);
            $convocatoria = $stmtConv->fetch(PDO::FETCH_ASSOC);

            if (!$convocatoria) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La convocatoria no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Padrón: colegiados Habilitados a la fecha de consulta (Art.
            // 56.a). LEFT JOIN a ASISTENCIA_ASAMBLEA -- sin fila todavía
            // = ausente, no hace falta pre-sembrar un registro por cada
            // colegiado (mismo criterio ya usado en Establecer
            // requisitos).
            $sql = '
                SELECT
                    col.col_id, col.col_nro_registro_cpp,
                    p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                    COALESCE(a.asa_presente, 0) AS presente
                FROM COLEGIADO col
                INNER JOIN PERSONA p ON p.per_id = col.per_id
                INNER JOIN ESTADO_HABILITACION eh ON eh.esthab_id = col.esthab_id
                LEFT JOIN ASISTENCIA_ASAMBLEA a ON a.conv_id = ? AND a.col_id = col.col_id
                WHERE eh.esthab_abreviatura = \'HAB\'
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$convId]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $colegiados = [];
            $presentes = 0;

            foreach ($filas as $f) {
                $nombreCompleto = trim(
                    ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
                );

                $presente = (int) $f['presente'] === 1;

                if ($presente) {
                    $presentes++;
                }

                $colegiados[] = [
                    'col_id' => (int) $f['col_id'],
                    'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                    'nombre_colegiado' => $nombreCompleto !== ',' ? $nombreCompleto : ('Colegiado #' . $f['col_id']),
                    'presente' => $presente,
                ];
            }

            $totalHabiles = count($colegiados);
            $quorumNecesario = intdiv($totalHabiles, 2) + 1;

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Asistencia obtenida.',
                    'data' => [
                        'convocatoria' => [
                            'conv_id' => (int) $convocatoria['conv_id'],
                            'conv_tipo' => (string) $convocatoria['conv_tipo'],
                            'conv_fecha' => formatearFecha($convocatoria['conv_fecha']),
                            'conv_hora' => formatearHora($convocatoria['conv_hora']),
                            'conv_lugar' => (string) $convocatoria['conv_lugar'],
                            'conv_estado' => (string) $convocatoria['conv_estado'],
                        ],
                        'colegiados' => $colegiados,
                        'total_habiles' => $totalHabiles,
                        'presentes' => $presentes,
                        'quorum_necesario' => $quorumNecesario,
                        'hay_quorum' => $presentes >= $quorumNecesario,
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: marcar presente/ausente
        |--------------------------------------------------------------------------
        */

        case 'marcar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $convId = (int) ($input['conv_id'] ?? 0);
            $colId = (int) ($input['col_id'] ?? 0);
            $presenteRaw = $input['presente'] ?? null;

            $stmtConv = $pdo->prepare('SELECT conv_id FROM CONVOCATORIA WHERE conv_id = ? LIMIT 1');
            $stmtConv->execute([$convId]);

            if ($convId <= 0 || !$stmtConv->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La convocatoria no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtCol = $pdo->prepare('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1');
            $stmtCol->execute([$colId]);

            if ($colId <= 0 || !$stmtCol->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $presente = ((bool) $presenteRaw) ? 1 : 0;

            $stmtExiste = $pdo->prepare('SELECT asa_id FROM ASISTENCIA_ASAMBLEA WHERE conv_id = ? AND col_id = ? LIMIT 1');
            $stmtExiste->execute([$convId, $colId]);
            $existente = $stmtExiste->fetch(PDO::FETCH_ASSOC);

            if ($existente) {
                $pdo->prepare('UPDATE ASISTENCIA_ASAMBLEA SET asa_presente = ?, asa_hora_registro = ? WHERE asa_id = ?')
                    ->execute([$presente, $presente ? date('Y-m-d H:i:s') : null, (int) $existente['asa_id']]);
            } else {
                $pdo->prepare('INSERT INTO ASISTENCIA_ASAMBLEA (conv_id, col_id, asa_presente, asa_hora_registro) VALUES (?, ?, ?, ?)')
                    ->execute([$convId, $colId, $presente, $presente ? date('Y-m-d H:i:s') : null]);
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $presente ? 'Asistencia registrada.' : 'Asistencia marcada como ausente.',
                    'data' => ['col_id' => $colId, 'presente' => (bool) $presente],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Asistencias de asamblea: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Asistencias de asamblea: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
