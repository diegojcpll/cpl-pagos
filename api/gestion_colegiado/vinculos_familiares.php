<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Tipo de vínculo familiar
|--------------------------------------------------------------------------
|
| Catálogo de solo lectura (el original solo implementaba 'listar'; no
| hay crear/actualizar/eliminar que gestionar desde el admin). Aun así
| se saca el SQL a una Repository, mismo criterio de capas que el resto.
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../app/autoload.php';

use App\Colegiado\Repositories\VinculoFamiliarRepository;
use App\Colegiado\Services\VinculoFamiliarService;

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

try {
    $servicio = new VinculoFamiliarService(new VinculoFamiliarRepository(DB::connect()));

    switch ($action) {
        case 'listar':
            $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

            echo json_encode(
                ['ok' => true, 'msg' => 'Registros obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
