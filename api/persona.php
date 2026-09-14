<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Datos generales de personas
|--------------------------------------------------------------------------
|
| Mismo patrón por capas que api/forma_pago.php. PERSONA es una tabla
| maestra compartida con Colegiado y el resto de Pagos -- ver
| App\Pagos\Repositories\PersonaRepository::contarTodasLasRelaciones().
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../app/autoload.php';

use App\Pagos\Repositories\CatalogoRepository;
use App\Pagos\Repositories\PersonaRepository;
use App\Pagos\Services\PersonaService;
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
    'view' => ['listar', 'catalogos'],
    'create' => ['crear'],
    'edit' => ['actualizar'],
    'change_status' => ['cambiar_estado'],
    'delete' => ['eliminar'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('persona', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function requierePostPersona(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** @return array<string,mixed> */
function leerInputPersona(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

try {
    $pdo = DB::connect();
    $servicio = new PersonaService(new PersonaRepository($pdo), new CatalogoRepository($pdo));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Personas obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'catalogos':
            echo json_encode(
                ['ok' => true, 'data' => $servicio->catalogosFormulario()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'crear':
            if (!requierePostPersona()) {
                break;
            }

            $dto = $servicio->crear(leerInputPersona());

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Persona registrada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'actualizar':
            if (!requierePostPersona()) {
                break;
            }

            $input = leerInputPersona();
            $dto = $servicio->actualizar((int) ($input['per_id'] ?? 0), $input);

            echo json_encode(
                ['ok' => true, 'msg' => 'Persona actualizada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'cambiar_estado':
            if (!requierePostPersona()) {
                break;
            }

            $input = leerInputPersona();
            $dto = $servicio->cambiarEstado((int) ($input['per_id'] ?? 0));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $dto->activo ? 'Persona activada correctamente.' : 'Persona desactivada correctamente.',
                    'data' => $dto->toArray(),
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'eliminar':
            if (!requierePostPersona()) {
                break;
            }

            $input = leerInputPersona();
            $servicio->eliminar((int) ($input['per_id'] ?? 0));

            echo json_encode(
                ['ok' => true, 'msg' => 'Persona eliminada correctamente.', 'data' => []],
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
    error_log('Error de base de datos en Persona: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Persona: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
