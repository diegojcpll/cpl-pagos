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
| CENTRO_LABORAL es un catálogo nuevo (ver extra_sql/
| adicional10_centro_laboral.sql): antes, INFORMACION_LABORAL guardaba
| el nombre del empleador como texto libre
| (il_nombre_centro_laboral) -- igual que FORMACION_PROFESIONAL ya
| normaliza su "centro de estudios" contra CENTRO_EST_UNIV, este
| catálogo normaliza los centros laborales. Los 20 registros reales de
| INFORMACION_LABORAL ya fueron migrados a las 11 filas de este
| catálogo (uno por nombre distinto).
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
    'view' => ['listar', 'ubigeos'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('centro_laboral', $permiso)) {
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
        | GET: listar centros laborales
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT
                    cl.cl_id, cl.cl_nombre, cl.cl_ruc, cl.ubigeo_id, cl.cl_estado,
                    u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
                FROM CENTRO_LABORAL cl
                LEFT JOIN UBIGEO u ON u.ubigeo_id = cl.ubigeo_id
                ORDER BY cl.cl_nombre ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $centros = [];

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $estado = (string) ($fila['cl_estado'] ?? '0');

                $ubicacion = implode(', ', array_filter([
                    trim((string) ($fila['ubigeo_dis'] ?? '')),
                    trim((string) ($fila['ubigeo_prov'] ?? '')),
                    trim((string) ($fila['ubigeo_dep'] ?? '')),
                ], static fn (string $valor): bool => $valor !== ''));

                $centros[] = [
                    'id' => (int) $fila['cl_id'],
                    'nombre' => trim((string) ($fila['cl_nombre'] ?? '')),
                    'ruc' => trim((string) ($fila['cl_ruc'] ?? '')),
                    'ubigeoId' => trim((string) ($fila['ubigeo_id'] ?? '')),
                    'ubicacion' => $ubicacion,
                    'estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Centros laborales obtenidos correctamente.', 'data' => $centros, 'total' => count($centros)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: ubigeos disponibles (para el <select> del formulario)
        |--------------------------------------------------------------------------
        */

        case 'ubigeos':
            $filas = $pdo->query('
                SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis
                FROM UBIGEO
                ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC
            ')->fetchAll(PDO::FETCH_ASSOC);

            $ubigeos = array_map(static function (array $fila): array {
                $etiqueta = implode(', ', array_filter([
                    trim((string) ($fila['ubigeo_dis'] ?? '')),
                    trim((string) ($fila['ubigeo_prov'] ?? '')),
                    trim((string) ($fila['ubigeo_dep'] ?? '')),
                ], static fn (string $valor): bool => $valor !== ''));

                return ['id' => trim((string) ($fila['ubigeo_id'] ?? '')), 'nombre' => $etiqueta];
            }, $filas);

            echo json_encode(['ok' => true, 'msg' => 'Ubigeos obtenidos correctamente.', 'data' => $ubigeos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear centro laboral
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

            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['cl_nombre'] ?? ''))) ?? '';
            $ruc = trim((string) ($input['cl_ruc'] ?? ''));
            $ubigeoId = trim((string) ($input['ubigeo_id'] ?? ''));
            $estado = !empty($input['cl_estado']) ? '1' : '0';

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del centro laboral es obligatorio.', 'errors' => ['cl_nombre' => 'Ingresa el nombre del centro laboral.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['cl_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ruc !== '' && !preg_match('/^\d{11}$/', $ruc)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El RUC debe tener 11 dígitos numéricos.', 'errors' => ['cl_ruc' => 'Ingresa un RUC válido de 11 dígitos.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ubigeoId !== '') {
                $stmtUbigeo = $pdo->prepare('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
                $stmtUbigeo->execute([$ubigeoId]);

                if (!$stmtUbigeo->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(422);
                    echo json_encode(
                        ['ok' => false, 'msg' => 'El ubigeo seleccionado no existe.', 'errors' => ['ubigeo_id' => 'Selecciona un ubigeo válido.']],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;
                }
            }

            $stmtDuplicado = $pdo->prepare('SELECT cl_id FROM CENTRO_LABORAL WHERE LOWER(TRIM(cl_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe un centro laboral con este nombre.', 'errors' => ['cl_nombre' => 'Ya existe un centro laboral con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtCrear = $pdo->prepare('INSERT INTO CENTRO_LABORAL (cl_nombre, cl_ruc, ubigeo_id, cl_estado) VALUES (?, ?, ?, ?)');
            $stmtCrear->execute([$nombre, $ruc !== '' ? $ruc : null, $ubigeoId !== '' ? $ubigeoId : null, $estado]);

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Centro laboral registrado correctamente.', 'data' => ['id' => (int) $pdo->lastInsertId()]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar centro laboral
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

            $centroId = (int) ($input['cl_id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($input['cl_nombre'] ?? ''))) ?? '';
            $ruc = trim((string) ($input['cl_ruc'] ?? ''));
            $ubigeoId = trim((string) ($input['ubigeo_id'] ?? ''));
            $estado = !empty($input['cl_estado']) ? '1' : '0';

            if ($centroId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT cl_id FROM CENTRO_LABORAL WHERE cl_id = ? LIMIT 1');
            $stmtExiste->execute([$centroId]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($nombre === '') {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre del centro laboral es obligatorio.', 'errors' => ['cl_nombre' => 'Ingresa el nombre del centro laboral.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if (mb_strlen($nombre, 'UTF-8') > 255) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El nombre ingresado es demasiado largo.', 'errors' => ['cl_nombre' => 'El nombre admite como máximo 255 caracteres.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ruc !== '' && !preg_match('/^\d{11}$/', $ruc)) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'El RUC debe tener 11 dígitos numéricos.', 'errors' => ['cl_ruc' => 'Ingresa un RUC válido de 11 dígitos.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            if ($ubigeoId !== '') {
                $stmtUbigeo = $pdo->prepare('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
                $stmtUbigeo->execute([$ubigeoId]);

                if (!$stmtUbigeo->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(422);
                    echo json_encode(
                        ['ok' => false, 'msg' => 'El ubigeo seleccionado no existe.', 'errors' => ['ubigeo_id' => 'Selecciona un ubigeo válido.']],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;
                }
            }

            $stmtDuplicado = $pdo->prepare('SELECT cl_id FROM CENTRO_LABORAL WHERE cl_id <> ? AND LOWER(TRIM(cl_nombre)) = LOWER(?) LIMIT 1');
            $stmtDuplicado->execute([$centroId, $nombre]);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Ya existe otro centro laboral con este nombre.', 'errors' => ['cl_nombre' => 'Ya existe otro centro laboral con este nombre.']],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtActualizar = $pdo->prepare('UPDATE CENTRO_LABORAL SET cl_nombre = ?, cl_ruc = ?, ubigeo_id = ?, cl_estado = ? WHERE cl_id = ?');
            $stmtActualizar->execute([$nombre, $ruc !== '' ? $ruc : null, $ubigeoId !== '' ? $ubigeoId : null, $estado, $centroId]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Centro laboral actualizado correctamente.', 'data' => ['id' => $centroId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar centro laboral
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

            $centroId = (int) ($input['cl_id'] ?? 0);

            if ($centroId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActual = $pdo->prepare('SELECT cl_id, cl_estado FROM CENTRO_LABORAL WHERE cl_id = ? LIMIT 1');
            $stmtActual->execute([$centroId]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $nuevoEstado = (string) ($actual['cl_estado'] ?? '0') === '1' ? '0' : '1';

            $stmtCambiar = $pdo->prepare('UPDATE CENTRO_LABORAL SET cl_estado = ? WHERE cl_id = ?');
            $stmtCambiar->execute([$nuevoEstado, $centroId]);

            $estaActivo = $nuevoEstado === '1';

            echo json_encode(
                ['ok' => true, 'msg' => $estaActivo ? 'Centro laboral activado correctamente.' : 'Centro laboral desactivado correctamente.', 'data' => [
                    'id' => $centroId,
                    'estado' => $nuevoEstado,
                    'estado_texto' => $estaActivo ? 'Activo' : 'Inactivo',
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar centro laboral sin relaciones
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

            $centroId = (int) ($input['cl_id'] ?? 0);

            if ($centroId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtCentro = $pdo->prepare('SELECT cl_id, cl_nombre FROM CENTRO_LABORAL WHERE cl_id = ? LIMIT 1');
            $stmtCentro->execute([$centroId]);
            $centroEliminar = $stmtCentro->fetch(PDO::FETCH_ASSOC);

            if (!$centroEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El centro laboral no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si hay información laboral
            // registrada contra este centro (fk_informacion_laboral_cl_id)
            // -- mismo criterio que centros_estudio.php con
            // FORMACION_PROFESIONAL.
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM INFORMACION_LABORAL WHERE cl_id = ?');
            $stmtRelaciones->execute([$centroId]);
            $cantidad = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidad > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar el centro laboral porque está en uso por '
                        . $cantidad . ($cantidad === 1 ? ' registro de información laboral.' : ' registros de información laboral.')
                        . ' Puedes editarlo o desactivarlo.', 'data' => ['id' => $centroId, 'relaciones' => $cantidad, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM CENTRO_LABORAL WHERE cl_id = ?');
            $stmtEliminar->execute([$centroId]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del centro laboral.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Centro laboral eliminado correctamente.', 'data' => [
                    'id' => $centroId,
                    'nombre' => trim((string) ($centroEliminar['cl_nombre'] ?? '')),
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
    error_log('Error de base de datos en Centro Laboral: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Centro Laboral: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
