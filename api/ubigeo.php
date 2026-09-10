<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
|
| Mismo patrón que api/aseguradora.php / api/gestion_colegiado/categorias.php.
| A diferencia de esas dos, aquí la clave primaria (ubigeo_id, el código
| de 6 dígitos) la escribe el usuario -- no es autoincremental -- así que
| "crear" valida duplicado por código exacto y "actualizar" nunca lo
| modifica (llega como identificador, no como dato editable).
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
    'view' => ['listar', 'regiones'],
    'create' => ['crear'],
    'edit' => ['actualizar', 'asignar_region'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('ubigeo', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function formatearUbigeo(array $fila): array
{
    return [
        'id' => (string) ($fila['ubigeo_id'] ?? ''),
        'departamento' => trim((string) ($fila['ubigeo_dep'] ?? '')),
        'provincia' => trim((string) ($fila['ubigeo_prov'] ?? '')),
        'distrito' => trim((string) ($fila['ubigeo_dis'] ?? '')),
        'capital' => trim((string) ($fila['ubigeo_nomcapitallegal'] ?? '')),
        'region_id' => $fila['regnat_id'] !== null ? (int) $fila['regnat_id'] : null,
        'region_nombre' => trim((string) ($fila['regnat_nombre'] ?? '')),
    ];
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | GET: listar ubigeos
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $sql = '
                SELECT u.ubigeo_id, u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis,
                       u.ubigeo_nomcapitallegal, u.regnat_id, r.regnat_nombre
                FROM UBIGEO u
                LEFT JOIN REGION_NATURAL r ON r.regnat_id = u.regnat_id
                ORDER BY u.ubigeo_dep ASC, u.ubigeo_prov ASC, u.ubigeo_dis ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute();

            $ubigeos = array_map('formatearUbigeo', $stmt->fetchAll(PDO::FETCH_ASSOC));

            echo json_encode(
                ['ok' => true, 'msg' => 'Ubigeos obtenidos correctamente.', 'data' => $ubigeos, 'total' => count($ubigeos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | GET: regiones naturales (filtro y formulario)
        |--------------------------------------------------------------------------
        */

        case 'regiones':
            $filas = $pdo->query('SELECT regnat_id, regnat_nombre FROM REGION_NATURAL ORDER BY regnat_nombre ASC')->fetchAll(PDO::FETCH_ASSOC);

            $regiones = array_map(static fn(array $r): array => [
                'id' => (int) $r['regnat_id'],
                'nombre' => trim((string) ($r['regnat_nombre'] ?? '')),
            ], $filas);

            echo json_encode(['ok' => true, 'msg' => 'Regiones obtenidas correctamente.', 'data' => $regiones], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear ubigeo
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

            $codigo = trim((string) ($input['ubigeo_id'] ?? ''));
            $departamento = strtoupper(trim((string) ($input['ubigeo_dep'] ?? '')));
            $provincia = strtoupper(trim((string) ($input['ubigeo_prov'] ?? '')));
            $distrito = strtoupper(trim((string) ($input['ubigeo_dis'] ?? '')));
            $capital = strtoupper(trim((string) ($input['ubigeo_nomcapitallegal'] ?? '')));
            $regionId = !empty($input['regnat_id']) ? (int) $input['regnat_id'] : null;

            $errors = [];

            if (!preg_match('/^\d{6}$/', $codigo)) {
                $errors['ubigeo_id'] = 'El código debe tener exactamente 6 dígitos.';
            }

            if ($departamento === '') {
                $errors['ubigeo_dep'] = 'Ingresa el departamento.';
            }

            if ($provincia === '') {
                $errors['ubigeo_prov'] = 'Ingresa la provincia.';
            }

            if ($distrito === '') {
                $errors['ubigeo_dis'] = 'Ingresa el distrito.';
            }

            if ($errors === [] && preg_match('/^\d{6}$/', $codigo)) {
                $stmtDuplicado = $pdo->prepare('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
                $stmtDuplicado->execute([$codigo]);

                if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                    $errors['ubigeo_id'] = 'Ya existe un registro con este código.';
                }
            }

            if ($errors !== []) {
                http_response_code($errors === ['ubigeo_id' => 'Ya existe un registro con este código.'] ? 409 : 422);
                echo json_encode(['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtCrear = $pdo->prepare('
                INSERT INTO UBIGEO (ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis, ubigeo_nomcapitallegal, regnat_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmtCrear->execute([$codigo, $departamento, $provincia, $distrito, $capital, $regionId]);

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Registro de ubigeo creado correctamente.', 'data' => [
                    'id' => $codigo, 'departamento' => $departamento, 'provincia' => $provincia, 'distrito' => $distrito,
                    'capital' => $capital, 'region_id' => $regionId,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: actualizar ubigeo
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

            $codigo = trim((string) ($input['ubigeo_id'] ?? ''));
            $departamento = strtoupper(trim((string) ($input['ubigeo_dep'] ?? '')));
            $provincia = strtoupper(trim((string) ($input['ubigeo_prov'] ?? '')));
            $distrito = strtoupper(trim((string) ($input['ubigeo_dis'] ?? '')));
            $capital = strtoupper(trim((string) ($input['ubigeo_nomcapitallegal'] ?? '')));
            $regionId = !empty($input['regnat_id']) ? (int) $input['regnat_id'] : null;

            if ($codigo === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El registro seleccionado no es válido.', 'errors' => ['ubigeo_id' => 'No se recibió un código válido.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
            $stmtExiste->execute([$codigo]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El registro no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $errors = [];

            if ($departamento === '') {
                $errors['ubigeo_dep'] = 'Ingresa el departamento.';
            }

            if ($provincia === '') {
                $errors['ubigeo_prov'] = 'Ingresa la provincia.';
            }

            if ($distrito === '') {
                $errors['ubigeo_dis'] = 'Ingresa el distrito.';
            }

            if ($errors !== []) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errors], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtActualizar = $pdo->prepare('
                UPDATE UBIGEO
                SET ubigeo_dep = ?, ubigeo_prov = ?, ubigeo_dis = ?, ubigeo_nomcapitallegal = ?, regnat_id = ?
                WHERE ubigeo_id = ?
            ');
            $stmtActualizar->execute([$departamento, $provincia, $distrito, $capital, $regionId, $codigo]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Registro de ubigeo actualizado correctamente.', 'data' => [
                    'id' => $codigo, 'departamento' => $departamento, 'provincia' => $provincia, 'distrito' => $distrito,
                    'capital' => $capital, 'region_id' => $regionId,
                ]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: asignar región natural (una fila)
        |--------------------------------------------------------------------------
        */

        case 'asignar_region':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $codigo = trim((string) ($input['ubigeo_id'] ?? ''));
            $regionId = array_key_exists('regnat_id', $input) && $input['regnat_id'] !== '' && $input['regnat_id'] !== null
                ? (int) $input['regnat_id']
                : null;

            if ($codigo === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El registro seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
            $stmtExiste->execute([$codigo]);
            $actual = $stmtExiste->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El registro no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtAsignar = $pdo->prepare('UPDATE UBIGEO SET regnat_id = ? WHERE ubigeo_id = ?');
            $stmtAsignar->execute([$regionId, $codigo]);

            echo json_encode(
                ['ok' => true, 'msg' => 'Región natural asignada correctamente.', 'data' => ['id' => $codigo, 'region_id' => $regionId]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar ubigeo sin relaciones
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

            $codigo = trim((string) ($input['ubigeo_id'] ?? ''));

            if ($codigo === '') {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El registro seleccionado no es válido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $stmtUbigeo = $pdo->prepare('SELECT ubigeo_id, ubigeo_dep, ubigeo_dis FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1');
            $stmtUbigeo->execute([$codigo]);
            $ubigeoEliminar = $stmtUbigeo->fetch(PDO::FETCH_ASSOC);

            if (!$ubigeoEliminar) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El registro no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Bloquear la eliminación si PERSONA, FAMILIAR o
            // INFORMACION_LABORAL usan este ubigeo (fk_persona_ubigeo_id,
            // fk_familiar_ubigeo_id, fk_informacion_laboral_ubigeo_id) --
            // mismo criterio que categorias.php/aseguradora.php: no
            // eliminar en cascada, sugerir editar o dejarlo tal cual.
            $stmtRelaciones = $pdo->prepare('
                SELECT
                    (SELECT COUNT(*) FROM PERSONA WHERE ubigeo_id = ?)
                    + (SELECT COUNT(*) FROM FAMILIAR WHERE ubigeo_id = ?)
                    + (SELECT COUNT(*) FROM INFORMACION_LABORAL WHERE ubigeo_id = ?)
                    AS total
            ');
            $stmtRelaciones->execute([$codigo, $codigo, $codigo]);
            $cantidadRelaciones = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidadRelaciones > 0) {
                http_response_code(409);
                echo json_encode(
                    ['ok' => false, 'msg' => 'No se puede eliminar el registro porque está en uso en '
                        . $cantidadRelaciones . ($cantidadRelaciones === 1 ? ' registro relacionado.' : ' registros relacionados.'),
                        'data' => ['id' => $codigo, 'relaciones' => $cantidadRelaciones, 'puede_eliminar' => false]],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM UBIGEO WHERE ubigeo_id = ?');
            $stmtEliminar->execute([$codigo]);

            if ($stmtEliminar->rowCount() !== 1) {
                throw new RuntimeException('No se pudo confirmar la eliminación del registro.');
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Registro de ubigeo eliminado correctamente.', 'data' => [
                    'id' => $codigo,
                    'nombre' => trim((string) ($ubigeoEliminar['ubigeo_dep'] ?? '')) . ' - ' . trim((string) ($ubigeoEliminar['ubigeo_dis'] ?? '')),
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
    error_log('Error de base de datos en Ubigeo: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Ubigeo: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
