<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Categorías de colegiado
|--------------------------------------------------------------------------
|
| Piloto de la arquitectura por capas (Controller -> Service ->
| Repository, con Validator y DTO aparte) aplicado a Colegiado, usando el
| mismo patrón ya probado en Pagos (ver api/forma_pago.php). Este archivo
| solo hace 3 cosas: sesión, leer el request, y traducir lo que devuelve
| CategoriaService a JSON -- nada de SQL ni de reglas de validación aquí.
| Ver app/Colegiado/Services/CategoriaService.php.
|
| El contrato JSON (campos, mensajes, códigos de estado) se conservó
| igual al de la versión anterior de este archivo para no afectar a
| assets/js/gestion_colegiado/categorias.js.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../app/autoload.php';

use App\Colegiatura\Repositories\CategoriaRepository;
use App\Colegiatura\Services\CategoriaService;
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
    $servicio = new CategoriaService(new CategoriaRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Categorías obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'crear':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->crear(
                (string) ($input['cat_nombre'] ?? ''),
                (string) ($input['cat_abreviatura'] ?? '')
            );

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Categoría registrada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'actualizar':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->actualizar(
                (int) ($input['cat_id'] ?? 0),
                (string) ($input['cat_nombre'] ?? ''),
                (string) ($input['cat_abreviatura'] ?? '')
            );

            echo json_encode(
                ['ok' => true, 'msg' => 'Categoría actualizada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'cambiar_estado':
            if (!requierePost()) {
                break;
            }

            $input = leerInput();
            $dto = $servicio->cambiarEstado((int) ($input['cat_id'] ?? 0));

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $dto->activo ? 'Categoría activada correctamente.' : 'Categoría desactivada correctamente.',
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
            $servicio->eliminar((int) ($input['cat_id'] ?? 0));

            echo json_encode(
                ['ok' => true, 'msg' => 'Categoría eliminada correctamente.', 'data' => []],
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
    error_log('Error de base de datos en Categorías: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Categorías: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
