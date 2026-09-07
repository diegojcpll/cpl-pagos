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

function requerirMetodoPost(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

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

    return false;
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
        | GET: listar centros de estudio
        |--------------------------------------------------------------------------
        */

        case 'listar':
            $stmt = $pdo->query(
                '
                    SELECT
                        ceu_id,
                        ceu_tipo,
                        ceu_nombre,
                        ceu_dep_prov,
                        ceu_tipo_gestion,
                        ceu_estado
                    FROM CENTRO_EST_UNIV
                    ORDER BY ceu_nombre ASC
                '
            );

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $data = [];

            foreach ($filas as $f) {
                $estado = (string) ($f['ceu_estado'] ?? '0');

                $data[] = [
                    'ceu_id' => (int) ($f['ceu_id'] ?? 0),
                    'ceu_tipo' => (string) ($f['ceu_tipo'] ?? 'Universidad'),
                    'ceu_nombre' => trim((string) ($f['ceu_nombre'] ?? '')),
                    'ceu_dep_prov' => trim((string) ($f['ceu_dep_prov'] ?? '')),
                    'ceu_tipo_gestion' => (string) ($f['ceu_tipo_gestion'] ?? 'Pública'),
                    'ceu_estado' => $estado,
                    'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
                ];
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Centros de estudio obtenidos correctamente.',
                    'data' => $data,
                    'total' => count($data),
                ],
                JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | GET: obtener un centro de estudio puntual
        |--------------------------------------------------------------------------
        */

        case 'obtener':
            $id = (int) ($_REQUEST['ceu_id'] ?? 0);

            if ($id <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmt = $pdo->prepare(
                '
                    SELECT
                        ceu_id,
                        ceu_tipo,
                        ceu_nombre,
                        ceu_dep_prov,
                        ceu_tipo_gestion,
                        ceu_estado
                    FROM CENTRO_EST_UNIV
                    WHERE ceu_id = ?
                    LIMIT 1
                '
            );

            $stmt->execute([$id]);

            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Centro de estudio no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            echo json_encode(
                ['ok' => true, 'data' => $fila],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: crear o actualizar un centro de estudio
        |--------------------------------------------------------------------------
        */

        case 'crear':
        case 'actualizar':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $input = is_array($input) ? $input : $_POST;

            $id = (int) ($input['ceu_id'] ?? 0);
            $tipo = trim((string) ($input['ceu_tipo'] ?? 'Universidad'));
            $nombre = trim((string) ($input['ceu_nombre'] ?? ''));
            $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;
            $depProv = trim((string) ($input['ceu_dep_prov'] ?? ''));
            $gestion = trim((string) ($input['ceu_tipo_gestion'] ?? 'Pública'));

            $tiposValidos = ['Universidad', 'Escuela de Posgrado', 'Instituto'];
            $gestionesValidas = ['Pública', 'Privada'];

            $errores = [];

            if ($nombre === '') {
                $errores['ceu_nombre'] = 'Ingresa el nombre de la institución.';
            } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
                $errores['ceu_nombre'] = 'El nombre admite como máximo 255 caracteres.';
            }

            if ($depProv === '') {
                $errores['ceu_dep_prov'] = 'Ingresa el departamento/provincia.';
            }

            if (!in_array($tipo, $tiposValidos, true)) {
                $errores['ceu_tipo'] = 'Selecciona un tipo de centro válido.';
            }

            if (!in_array($gestion, $gestionesValidas, true)) {
                $errores['ceu_tipo_gestion'] = 'Selecciona un tipo de gestión válido.';
            }

            if (!empty($errores)) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Revisa los campos señalados.', 'errors' => $errores],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * En actualizaciones, se valida el id y se confirma que el
             * registro exista ANTES de la búsqueda de duplicados: antes,
             * un id inválido con un nombre coincidente devolvía "ya
             * existe" en vez del "registro no válido/no encontrado" real.
             */
            if ($action === 'actualizar') {
                if ($id <= 0) {
                    http_response_code(422);

                    echo json_encode(
                        ['ok' => false, 'msg' => 'Centro de estudio no válido.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    break;
                }

                $stmtExisteCentro = $pdo->prepare('SELECT ceu_id FROM CENTRO_EST_UNIV WHERE ceu_id = ? LIMIT 1');
                $stmtExisteCentro->execute([$id]);

                if (!$stmtExisteCentro->fetch(PDO::FETCH_ASSOC)) {
                    http_response_code(404);

                    echo json_encode(
                        ['ok' => false, 'msg' => 'Centro de estudio no encontrado.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    break;
                }
            }

            /*
             * Evita duplicados obvios: mismo nombre en el mismo
             * departamento/provincia (dos sedes con el mismo nombre
             * en ciudades distintas sí son registros legítimos).
             */
            $sqlDuplicado = '
                SELECT ceu_id
                FROM CENTRO_EST_UNIV
                WHERE LOWER(TRIM(ceu_nombre)) = LOWER(?)
                  AND LOWER(TRIM(ceu_dep_prov)) = LOWER(?)
            ';
            $parametrosDuplicado = [$nombre, $depProv];

            if ($action === 'actualizar') {
                $sqlDuplicado .= ' AND ceu_id <> ?';
                $parametrosDuplicado[] = $id;
            }

            $stmtDuplicado = $pdo->prepare($sqlDuplicado);
            $stmtDuplicado->execute($parametrosDuplicado);

            if ($stmtDuplicado->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'Ya existe un centro de estudio con ese nombre en esa ubicación.',
                        'errors' => ['ceu_nombre' => 'Ya existe un registro igual.'],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            if ($action === 'actualizar') {
                $stmt = $pdo->prepare(
                    'UPDATE CENTRO_EST_UNIV
                     SET ceu_tipo = ?, ceu_nombre = ?, ceu_dep_prov = ?, ceu_tipo_gestion = ?
                     WHERE ceu_id = ?'
                );

                $stmt->execute([$tipo, $nombre, $depProv, $gestion, $id]);

                $msg = 'Centro de estudio actualizado correctamente.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO CENTRO_EST_UNIV (ceu_tipo, ceu_nombre, ceu_dep_prov, ceu_tipo_gestion, ceu_estado)
                     VALUES (?, ?, ?, ?, 1)'
                );

                $stmt->execute([$tipo, $nombre, $depProv, $gestion]);

                $msg = 'Centro de estudio registrado correctamente.';
            }

            echo json_encode(
                ['ok' => true, 'msg' => $msg],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: activar o desactivar un centro de estudio
        |--------------------------------------------------------------------------
        */

        case 'cambiar_estado':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $input = is_array($input) ? $input : $_POST;

            $id = (int) ($input['ceu_id'] ?? 0);

            if ($id <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Centro de estudio no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtActual = $pdo->prepare('SELECT ceu_estado FROM CENTRO_EST_UNIV WHERE ceu_id = ? LIMIT 1');
            $stmtActual->execute([$id]);
            $actual = $stmtActual->fetch(PDO::FETCH_ASSOC);

            if (!$actual) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Centro de estudio no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * El nuevo estado siempre se calcula en el servidor a
             * partir del valor actual — nunca se confía en un
             * "nuevo estado" que mande el cliente.
             */
            $nuevoEstado = ((string) ($actual['ceu_estado'] ?? '0')) === '1' ? 0 : 1;

            $stmtUpdate = $pdo->prepare('UPDATE CENTRO_EST_UNIV SET ceu_estado = ? WHERE ceu_id = ?');
            $stmtUpdate->execute([$nuevoEstado, $id]);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $nuevoEstado === 1 ? 'Centro de estudio activado.' : 'Centro de estudio desactivado.',
                    'data' => ['ceu_id' => $id, 'ceu_estado' => (string) $nuevoEstado],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |--------------------------------------------------------------------------
        | POST: eliminar un centro de estudio sin relaciones
        |--------------------------------------------------------------------------
        */

        case 'eliminar':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = json_decode(file_get_contents('php://input'), true);
            $input = is_array($input) ? $input : $_POST;

            $id = (int) ($input['ceu_id'] ?? 0);

            if ($id <= 0) {
                http_response_code(422);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Centro de estudio no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtExiste = $pdo->prepare('SELECT ceu_id FROM CENTRO_EST_UNIV WHERE ceu_id = ? LIMIT 1');
            $stmtExiste->execute([$id]);

            if (!$stmtExiste->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);

                echo json_encode(
                    ['ok' => false, 'msg' => 'Centro de estudio no encontrado.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            /*
             * FORMACION_PROFESIONAL.ceu_id referencia esta tabla —
             * bloquear el borrado si hay formaciones académicas
             * registradas contra este centro de estudio.
             */
            $stmtRelaciones = $pdo->prepare('SELECT COUNT(*) FROM FORMACION_PROFESIONAL WHERE ceu_id = ?');
            $stmtRelaciones->execute([$id]);
            $cantidad = (int) ($stmtRelaciones->fetchColumn() ?: 0);

            if ($cantidad > 0) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'No se puede eliminar el centro de estudio porque está en uso por '
                            . $cantidad . ($cantidad === 1 ? ' formación académica.' : ' formaciones académicas.')
                            . ' Puedes editarlo o desactivarlo.',
                        'data' => ['ceu_id' => $id, 'relaciones' => $cantidad, 'puede_eliminar' => false],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            $stmtEliminar = $pdo->prepare('DELETE FROM CENTRO_EST_UNIV WHERE ceu_id = ?');
            $stmtEliminar->execute([$id]);

            if ($stmtEliminar->rowCount() !== 1) {
                http_response_code(409);

                echo json_encode(
                    [
                        'ok' => false,
                        'msg' => 'El centro de estudio ya no existe; puede que haya sido eliminado por otra persona.',
                        'data' => [],
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                break;
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Centro de estudio eliminado correctamente.', 'data' => ['ceu_id' => $id]],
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
    error_log('Error de base de datos en Centros de estudio: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (Throwable $error) {
    error_log('Error inesperado en Centros de estudio: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(
        ['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
}
