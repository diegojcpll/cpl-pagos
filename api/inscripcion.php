<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/curso_evento.php -- PDO vía core/db.php,
| isLoggedIn() con 401 JSON (es un endpoint AJAX, no redirect),
| hasPermission() por acción con 403 JSON.
|
| Nota importante sobre ins_estado: a diferencia de TODOS los demás
| campos "estado" del sistema (que son booleanos '1'/'0'), los 2
| registros reales de INSCRIPCION tienen ins_estado = 'I' -- un código
| categórico (VARCHAR(1), probablemente "Inscrito"), no un interruptor
| activo/inactivo. El formulario original trataba este campo como
| booleano (`$estado !== '1' && $estado !== '0' ? '1' : $estado`), lo
| que habría sobrescrito 'I' con '1' en cuanto alguien editara un
| registro real desde ese formulario. Aquí se preserva el valor tal cual
| viene (recortado a 1 carácter, en mayúscula) y NO hay acción
| cambiar_estado -- no hay evidencia de que sea un simple booleano.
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
    'view' => ['listar', 'personas', 'cursos'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('inscripcion', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar inscripciones
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    ins.ins_id, ins.per_id, ins.ce_id, ins.ins_costo, ins.ins_fecha, ins.ins_estado,
                    p.per_nombres, p.per_ape_paterno, p.per_ape_materno,
                    COALESCE(ce.ce_nombre, \'\') AS ce_nombre
                FROM INSCRIPCION ins
                LEFT JOIN PERSONA p ON p.per_id = ins.per_id
                LEFT JOIN CURSO_EVENTO ce ON ce.ce_id = ins.ce_id
                ORDER BY ins.ins_id DESC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $inscripciones = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $apellidos = trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? ''));
                $nombrePersona = trim($apellidos !== '' ? $apellidos . ', ' . ($fila['per_nombres'] ?? '') : (string) ($fila['per_nombres'] ?? ''));

                $inscripciones[] = [
                    'id' => (int) $fila['ins_id'],
                    'perId' => $fila['per_id'] !== null ? (int) $fila['per_id'] : null,
                    'perNombre' => $nombrePersona,
                    'ceId' => $fila['ce_id'] !== null ? (int) $fila['ce_id'] : null,
                    'ceNombre' => trim((string) ($fila['ce_nombre'] ?? '')),
                    'costo' => $fila['ins_costo'] !== null ? (float) $fila['ins_costo'] : null,
                    'fecha' => $fila['ins_fecha'],
                    'estado' => trim((string) ($fila['ins_estado'] ?? '')),
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Inscripciones obtenidas correctamente.', 'data' => $inscripciones, 'total' => count($inscripciones)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: personas disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'personas':
            $filas = $pdo->query('
                SELECT per_id, per_nombres, per_ape_paterno, per_ape_materno
                FROM PERSONA
                ORDER BY per_ape_paterno ASC, per_ape_materno ASC, per_nombres ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            $personas = array_map(static function (array $fila): array {
                $apellidos = trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? ''));
                $nombre = trim($apellidos !== '' ? $apellidos . ', ' . ($fila['per_nombres'] ?? '') : (string) ($fila['per_nombres'] ?? ''));

                return ['id' => (int) $fila['per_id'], 'nombre' => $nombre];
            }, $filas);

            echo json_encode(['ok' => true, 'msg' => 'Personas obtenidas correctamente.', 'data' => $personas], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: cursos/eventos disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'cursos':
            $filas = $pdo->query('SELECT ce_id, ce_nombre FROM CURSO_EVENTO ORDER BY ce_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            $cursos = array_map(static fn (array $fila): array => [
                'id' => (int) $fila['ce_id'],
                'nombre' => trim((string) ($fila['ce_nombre'] ?? '')),
            ], $filas);

            echo json_encode(['ok' => true, 'msg' => 'Cursos y eventos obtenidos correctamente.', 'data' => $cursos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear inscripción
        |--------------------------------------------------------------------------
        */

        case 'crear':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $perId = (int) ($input['per_id'] ?? 0);
            $ceId = (int) ($input['ce_id'] ?? 0);
            $costo = ($input['ins_costo'] ?? '') !== '' ? max(0.0, (float) $input['ins_costo']) : 0.0;
            $fecha = trim((string) ($input['ins_fecha'] ?? ''));
            $fecha = $fecha !== '' ? str_replace('T', ' ', $fecha) : date('Y-m-d H:i:s');
            $estado = strtoupper(trim((string) ($input['ins_estado'] ?? 'I')));
            $estado = $estado !== '' ? mb_substr($estado, 0, 1) : 'I';

            if ($perId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona una persona.', 'errors' => ['per_id' => 'Selecciona una persona.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ceId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona un curso o evento.', 'errors' => ['ce_id' => 'Selecciona un curso o evento.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO INSCRIPCION (per_id, ce_id, ins_costo, ins_fecha, ins_estado) VALUES (?, ?, ?, ?, ?)');
            $stmtCrear->execute([$perId, $ceId, $costo, $fecha, $estado]);

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Inscripción registrada correctamente.', 'data' => ['id' => (int) $pdo->lastInsertId()]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar inscripción
        |--------------------------------------------------------------------------
        */

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $inscripcionId = (int) ($input['ins_id'] ?? 0);
            $perId = (int) ($input['per_id'] ?? 0);
            $ceId = (int) ($input['ce_id'] ?? 0);
            $costo = ($input['ins_costo'] ?? '') !== '' ? max(0.0, (float) $input['ins_costo']) : 0.0;
            $fecha = trim((string) ($input['ins_fecha'] ?? ''));
            $fecha = $fecha !== '' ? str_replace('T', ' ', $fecha) : date('Y-m-d H:i:s');
            $estado = strtoupper(trim((string) ($input['ins_estado'] ?? 'I')));
            $estado = $estado !== '' ? mb_substr($estado, 0, 1) : 'I';

            if ($inscripcionId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La inscripción seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ins_id FROM INSCRIPCION WHERE ins_id = ? LIMIT 1');
            $stmtExiste->execute([$inscripcionId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La inscripción no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($perId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona una persona.', 'errors' => ['per_id' => 'Selecciona una persona.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ceId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Selecciona un curso o evento.', 'errors' => ['ce_id' => 'Selecciona un curso o evento.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE INSCRIPCION SET per_id = ?, ce_id = ?, ins_costo = ?, ins_fecha = ?, ins_estado = ? WHERE ins_id = ?');
            $stmtActualizar->execute([$perId, $ceId, $costo, $fecha, $estado, $inscripcionId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Inscripción actualizada correctamente.', 'data' => ['id' => $inscripcionId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar inscripción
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

            $inscripcionId = (int) ($input['ins_id'] ?? 0);

            if ($inscripcionId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La inscripción seleccionada no es válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtInscripcion = $pdo->prepare('SELECT ins_id FROM INSCRIPCION WHERE ins_id = ? LIMIT 1');
            $stmtInscripcion->execute([$inscripcionId]);

            if (!$stmtInscripcion->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La inscripción no fue encontrada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Nadie referencia ins_id como FK -- no hace falta bloquear
            // por relaciones (a diferencia de curso_evento, donde
            // INSCRIPCION sí es la tabla que bloquea).
            $stmtEliminar = $pdo->prepare('DELETE FROM INSCRIPCION WHERE ins_id = ?');
            $stmtEliminar->execute([$inscripcionId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación de la inscripción.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Inscripción eliminada correctamente.', 'data' => ['id' => $inscripcionId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Inscripción: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Inscripción: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
