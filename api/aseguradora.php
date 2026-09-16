<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Aseguradora
|--------------------------------------------------------------------------
|
| Arquitectura por capas (Controller -> Service -> Repository, con
| Validator y DTO aparte), mismo patrón que api/gestion_colegiado/
| categorias.php. Este archivo solo hace 3 cosas: sesión/permisos, leer
| el request, y traducir lo que devuelve AseguradoraService a JSON. Ver
| app/Colegiado/Services/AseguradoraService.php.
|
| El contrato JSON (campos, mensajes) se conservó igual al de la versión
| anterior para no afectar a assets/js/aseguradora.js.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../app/autoload.php';

use App\Colegiado\Repositories\AseguradoraRepository;
use App\Colegiado\Services\AseguradoraService;
use App\Shared\RegistroEnUsoException;
use App\Shared\RegistroNoEncontradoException;
use App\Shared\ValidationException;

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
    'view' => ['listar'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('aseguradora', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function requierePost(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** @return array<string,mixed> */
function leerInput(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

try {
    $servicio = new AseguradoraService(new AseguradoraRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradoras obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'crear':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->crear(
                (string) ($input['aseg_nombre'] ?? ''),
                (string) ($input['aseg_abreviatura'] ?? ''),
                !empty($input['aseg_estado'])
            );

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora registrada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'actualizar':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->actualizar(
                (int) ($input['aseg_id'] ?? 0),
                (string) ($input['aseg_nombre'] ?? ''),
                (string) ($input['aseg_abreviatura'] ?? ''),
                !empty($input['aseg_estado'])
            );

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora actualizada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'cambiar_estado':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->cambiarEstado((int) ($input['aseg_id'] ?? 0));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $dto->activo ? 'Aseguradora activada correctamente.' : 'Aseguradora desactivada correctamente.',
                    'data' => $dto->toArray(),
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'eliminar':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $servicio->eliminar((int) ($input['aseg_id'] ?? 0));

            echo json_encode(
                ['ok' => true, 'msg' => 'Aseguradora eliminada correctamente.', 'data' => []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (ValidationException $error) {
    http_response_code(422);
    echo json_encode(
        ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (RegistroNoEncontradoException $error) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (RegistroEnUsoException $error) {
    http_response_code(409);
    echo json_encode(
        ['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (PDOException $error) {
    error_log('Error de base de datos en Aseguradora: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Aseguradora: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
