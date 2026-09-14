<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Tipos de comprobante de pago
|--------------------------------------------------------------------------
|
| Mismo patrón por capas que api/forma_pago.php (Controller -> Service ->
| Repository, con Validator y DTO aparte). Ver
| app/Pagos/Services/TipoComprobanteService.php.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../app/autoload.php';

use App\Pagos\Repositories\TipoComprobanteRepository;
use App\Pagos\Services\TipoComprobanteService;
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
    if (in_array($action, $acciones, true) && !hasPermission('tipo_comprobante_pago', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function requierePostTipoComprobante(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** @return array<string,mixed> */
function leerInputTipoComprobante(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

try {
    $servicio = new TipoComprobanteService(new TipoComprobanteRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipos de comprobante obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'crear':
            if (!requierePostTipoComprobante()) {
                break;
            }

            $input = leerInputTipoComprobante();
            $dto = $servicio->crear(
                (string) ($input['tcp_id'] ?? ''),
                (string) ($input['tcp_nombre'] ?? ''),
                (string) ($input['tcp_abreviatura'] ?? '')
            );

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de comprobante registrado correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'actualizar':
            if (!requierePostTipoComprobante()) {
                break;
            }

            $input = leerInputTipoComprobante();
            $dto = $servicio->actualizar(
                (string) ($input['tcp_id'] ?? ''),
                (string) ($input['tcp_nombre'] ?? ''),
                (string) ($input['tcp_abreviatura'] ?? '')
            );

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de comprobante actualizado correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'cambiar_estado':
            if (!requierePostTipoComprobante()) {
                break;
            }

            $input = leerInputTipoComprobante();
            $dto = $servicio->cambiarEstado((string) ($input['tcp_id'] ?? ''));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $dto->activo ? 'Tipo de comprobante activado correctamente.' : 'Tipo de comprobante desactivado correctamente.',
                    'data' => $dto->toArray(),
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'eliminar':
            if (!requierePostTipoComprobante()) {
                break;
            }

            $input = leerInputTipoComprobante();
            $servicio->eliminar((string) ($input['tcp_id'] ?? ''));

            echo json_encode(
                ['ok' => true, 'msg' => 'Tipo de comprobante eliminado correctamente.', 'data' => []],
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
    error_log('Error de base de datos en Tipo de comprobante: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Tipo de comprobante: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
