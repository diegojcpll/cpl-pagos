<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Requisitos
|--------------------------------------------------------------------------
|
| Arquitectura por capas (Controller -> Service -> Repository, con
| Validator y DTO aparte), mismo patrón que api/gestion_colegiado/
| categorias.php. Este archivo solo hace 3 cosas: sesión, leer el
| request, y traducir lo que devuelve RequisitoService a JSON. Ver
| app/Colegiado/Services/RequisitoService.php.
|
| El contrato JSON (campos, mensajes, y qué acciones sí/no devuelven
| "data") se conservó igual al de la versión anterior para no afectar a
| assets/js/gestion_colegiado/requisitos.js.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../app/autoload.php';

use App\Colegiatura\Repositories\RequisitoRepository;
use App\Colegiatura\Services\RequisitoService;
use App\Shared\RegistroEnUsoException;
use App\Shared\RegistroNoEncontradoException;
use App\Shared\ValidationException;

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

function requerirMetodoPost(): bool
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
    $servicio = new RequisitoService(new RequisitoRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Requisitos obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'obtener':
            $dto = $servicio->obtener((int) ($_REQUEST['req_id'] ?? 0));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Requisito obtenido.',
                    'data' => [
                        'id' => $dto->id,
                        'nombre_web' => $dto->nombreWeb,
                        'nombre_app' => $dto->nombreApp,
                        'abreviatura' => $dto->abreviatura,
                        'estado' => $dto->activo ? '1' : '0',
                    ],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'crear':
        case 'actualizar':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = leerInput();
            $nombreWeb = (string) ($input['req_nombre_web'] ?? '');
            $nombreApp = (string) ($input['req_nombre_app'] ?? '');
            $abreviatura = (string) ($input['req_abreviatura'] ?? '');

            if ($action === 'actualizar') {
                $servicio->actualizar((int) ($input['req_id'] ?? 0), $nombreWeb, $nombreApp, $abreviatura);
                $msg = 'Requisito actualizado correctamente.';
            } else {
                $servicio->crear($nombreWeb, $nombreApp, $abreviatura);
                $msg = 'Requisito registrado correctamente.';
            }

            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;

        case 'cambiar_estado':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->cambiarEstado((int) ($input['req_id'] ?? 0));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $dto->activo ? 'Requisito activado.' : 'Requisito desactivado.',
                    'data' => ['id' => $dto->id, 'estado' => $dto->activo ? '1' : '0'],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'eliminar':
            if (!requerirMetodoPost()) {
                break;
            }

            $input = leerInput();
            $reqId = (int) ($input['req_id'] ?? 0);
            $servicio->eliminar($reqId);

            echo json_encode(
                ['ok' => true, 'msg' => 'Requisito eliminado correctamente.', 'data' => ['id' => $reqId]],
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
        $error->errores === []
            ? ['ok' => false, 'msg' => $error->getMessage(), 'data' => []]
            : ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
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
    error_log('Error de base de datos en Requisitos: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Requisitos: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
