<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php -- PDO vía core/db.php,
| isLoggedIn() con 401 JSON (es un endpoint AJAX, no redirect),
| hasPermission() por acción con 403 JSON.
|
| Nota de alcance: la tabla en vivo tiene dos columnas que no vienen en
| los 3 archivos originales ni en el esquema de referencia
| (extra_sql/mysql_schema.sql) -- "ambiente_id" y "ce_conc_id" (este
| último sin FK declarada, solo un índice). Se dejan fuera de este
| endpoint por completo, igual que se hizo con rs_icono_ruta en
| redes_sociales.php.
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
    'view' => ['listar', 'tipos'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('curso_evento', $permiso)) {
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
| Normaliza un valor numérico opcional (decimal >= 0) recibido del form
|--------------------------------------------------------------------------
*/
function normalizarDecimalOpcional(mixed $valor): ?float
{
    if ($valor === null || $valor === '') {
        return null;
    }

    return max(0.0, (float) $valor);
}

function normalizarEnteroOpcional(mixed $valor): ?int
{
    if ($valor === null || $valor === '') {
        return null;
    }

    return max(0, (int) $valor);
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar cursos/eventos
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    ce.ce_id, ce.tce_id, ce.ce_nombre, ce.ce_descripcion,
                    ce.ce_fecha_inicio, ce.ce_fecha_fin,
                    ce.ce_costo_colegiado, ce.ce_costo_externo,
                    ce.ce_horas, ce.ce_creditos, ce.ce_estado,
                    COALESCE(tce.tce_nombre, \'\') AS tce_nombre
                FROM CURSO_EVENTO ce
                LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
                ORDER BY ce.ce_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $cursos = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['ce_estado'] ?? '0');

                $cursos[] = [
                    'id' => (int) $fila['ce_id'],
                    'tceId' => $fila['tce_id'] !== null ? (int) $fila['tce_id'] : null,
                    'tceNombre' => trim((string) ($fila['tce_nombre'] ?? '')),
                    'nombre' => trim((string) ($fila['ce_nombre'] ?? '')),
                    'descripcion' => trim((string) ($fila['ce_descripcion'] ?? '')),
                    'fechaInicio' => $fila['ce_fecha_inicio'],
                    'fechaFin' => $fila['ce_fecha_fin'],
                    'costoColegiado' => $fila['ce_costo_colegiado'] !== null ? (float) $fila['ce_costo_colegiado'] : null,
                    'costoExterno' => $fila['ce_costo_externo'] !== null ? (float) $fila['ce_costo_externo'] : null,
                    'horas' => $fila['ce_horas'] !== null ? (int) $fila['ce_horas'] : null,
                    'creditos' => $fila['ce_creditos'] !== null ? (int) $fila['ce_creditos'] : null,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Cursos y eventos obtenidos correctamente.', 'data' => $cursos, 'total' => count($cursos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: tipos de curso/evento disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'tipos':
            $filas = $pdo->query('SELECT tce_id, tce_nombre FROM TIPO_CURSO_EVENTO ORDER BY tce_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            $tipos = array_map(static fn (array $fila): array => [
                'id' => (int) $fila['tce_id'],
                'nombre' => trim((string) ($fila['tce_nombre'] ?? '')),
            ], $filas);

            echo json_encode(['ok' => true, 'msg' => 'Tipos obtenidos correctamente.', 'data' => $tipos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear curso/evento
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['ce_nombre'] ?? ''))) ?? '';
            $tceId = !empty($input['tce_id']) ? (int) $input['tce_id'] : null;
            $descripcion = trim((string) ($input['ce_descripcion'] ?? ''));
            $fechaInicio = !empty($input['ce_fecha_inicio']) ? (string) $input['ce_fecha_inicio'] : null;
            $fechaFin = !empty($input['ce_fecha_fin']) ? (string) $input['ce_fecha_fin'] : null;
            $costoColegiado = normalizarDecimalOpcional($input['ce_costo_colegiado'] ?? null);
            $costoExterno = normalizarDecimalOpcional($input['ce_costo_externo'] ?? null);
            $horas = normalizarEnteroOpcional($input['ce_horas'] ?? null);
            $creditos = normalizarEnteroOpcional($input['ce_creditos'] ?? null);
            $estado = !empty($input['ce_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del curso o evento es obligatorio.', 'errors' => ['ce_nombre' => 'Ingresa el nombre del curso o evento.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 150) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['ce_nombre' => 'El nombre admite como máximo 150 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($descripcion, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La descripción ingresada es demasiado larga.', 'errors' => ['ce_descripcion' => 'La descripción admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            // Validación agregada -- el formulario original no la tenía:
            // evita registrar una fecha de fin anterior a la de inicio.
            if ($fechaInicio !== null && $fechaFin !== null && strtotime($fechaFin) < strtotime($fechaInicio)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La fecha de fin no puede ser anterior a la fecha de inicio.', 'errors' => ['ce_fecha_fin' => 'Debe ser igual o posterior a la fecha de inicio.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('
                INSERT INTO CURSO_EVENTO
                    (tce_id, ce_nombre, ce_descripcion, ce_fecha_inicio, ce_fecha_fin,
                     ce_costo_colegiado, ce_costo_externo, ce_horas, ce_creditos, ce_estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmtCrear->execute([$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado]);

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Curso o evento registrado correctamente.', 'data' => ['id' => (int) $pdo->lastInsertId()]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar curso/evento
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

            $cursoId = (int) ($input['ce_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['ce_nombre'] ?? ''))) ?? '';
            $tceId = !empty($input['tce_id']) ? (int) $input['tce_id'] : null;
            $descripcion = trim((string) ($input['ce_descripcion'] ?? ''));
            $fechaInicio = !empty($input['ce_fecha_inicio']) ? (string) $input['ce_fecha_inicio'] : null;
            $fechaFin = !empty($input['ce_fecha_fin']) ? (string) $input['ce_fecha_fin'] : null;
            $costoColegiado = normalizarDecimalOpcional($input['ce_costo_colegiado'] ?? null);
            $costoExterno = normalizarDecimalOpcional($input['ce_costo_externo'] ?? null);
            $horas = normalizarEnteroOpcional($input['ce_horas'] ?? null);
            $creditos = normalizarEnteroOpcional($input['ce_creditos'] ?? null);
            $estado = !empty($input['ce_estado']) ? '1' : '0';

            if ($cursoId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ce_id FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1');
            $stmtExiste->execute([$cursoId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del curso o evento es obligatorio.', 'errors' => ['ce_nombre' => 'Ingresa el nombre del curso o evento.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 150) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['ce_nombre' => 'El nombre admite como máximo 150 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($descripcion, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La descripción ingresada es demasiado larga.', 'errors' => ['ce_descripcion' => 'La descripción admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($fechaInicio !== null && $fechaFin !== null && strtotime($fechaFin) < strtotime($fechaInicio)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'La fecha de fin no puede ser anterior a la fecha de inicio.', 'errors' => ['ce_fecha_fin' => 'Debe ser igual o posterior a la fecha de inicio.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('
                UPDATE CURSO_EVENTO SET
                    tce_id = ?, ce_nombre = ?, ce_descripcion = ?,
                    ce_fecha_inicio = ?, ce_fecha_fin = ?,
                    ce_costo_colegiado = ?, ce_costo_externo = ?,
                    ce_horas = ?, ce_creditos = ?, ce_estado = ?
                WHERE ce_id = ?
            ');
            $stmtActualizar->execute([$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado, $cursoId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Curso o evento actualizado correctamente.', 'data' => ['id' => $cursoId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar curso/evento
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

            $cursoId = (int) ($input['ce_id'] ?? 0);

            if ($cursoId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT ce_id, ce_estado FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1');
            $stmtActual->execute([$cursoId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['ce_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE CURSO_EVENTO SET ce_estado = ? WHERE ce_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $cursoId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Curso o evento activado correctamente.' : 'Curso o evento desactivado correctamente.', 'data' => [
                    'id' => $cursoId,
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar curso/evento sin inscripciones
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

            $cursoId = (int) ($input['ce_id'] ?? 0);

            if ($cursoId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtCurso = $pdo->prepare('SELECT ce_id, ce_nombre FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1');
            $stmtCurso->execute([$cursoId]);
            $cursoEliminar = $stmtCurso->fetch(PDO::FETCH_ASSOC);

            if (!$cursoEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El curso o evento no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay colegiados inscritos
            // (fk_inscripcion_ce_id) -- no aplica lo mismo a
            // CURSO_EVENTO_ARCHIVO, que sí tiene ON DELETE CASCADE en el
            // esquema (los archivos adjuntos se eliminan junto al curso,
            // comportamiento ya definido por el equipo).
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM INSCRIPCION WHERE ce_id = ?');
            $stmtRelaciones->execute([$cursoId]);
            $cantidadInscripciones = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadInscripciones > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar el curso o evento porque tiene '
                        . $cantidadInscripciones . ($cantidadInscripciones === 1 ? ' inscripción registrada.' : ' inscripciones registradas.')
                        . ' Puedes editarlo o desactivarlo.', 'data' => ['id' => $cursoId, 'relaciones' => $cantidadInscripciones, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM CURSO_EVENTO WHERE ce_id = ?');
            $stmtEliminar->execute([$cursoId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del curso o evento.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Curso o evento eliminado correctamente.', 'data' => [
                    'id' => $cursoId,
                    'nombre' => trim((string) ($cursoEliminar['ce_nombre'] ?? '')),
                    'puede_eliminar' => true,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Curso/Evento: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Curso/Evento: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
