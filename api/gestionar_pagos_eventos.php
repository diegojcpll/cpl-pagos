<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Gestionar pagos de eventos
|--------------------------------------------------------------------------
|
| Maestro/detalle (eventos -> sus inscripciones), mismo patrón que
| api/colegiado_pago.php. Ver
| App\Pagos\Services\GestionPagosEventosService.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../app/autoload.php';

use App\Pagos\Repositories\CatalogoRepository;
use App\Pagos\Repositories\DeudaRepository;
use App\Pagos\Repositories\EventoPagoRepository;
use App\Pagos\Repositories\PagoRepository;
use App\Pagos\Services\GestionPagosEventosService;
use App\Pagos\Services\RegistrarPagoService;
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
    'view' => ['listar_eventos', 'listar_por_evento', 'catalogos'],
    'create' => ['generar_deuda'],
    'register_payment' => ['registrar_pago'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('gestionar_pagos_eventos', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function requierePostPagosEventos(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** @return array<string,mixed> */
function leerInputPagosEventos(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

try {
    $pdo = DB::connect();
    $deudaRepo = new DeudaRepository($pdo);
    $pagoRepo = new PagoRepository($pdo);
    $servicio = new GestionPagosEventosService(
        new EventoPagoRepository($pdo),
        $deudaRepo,
        new CatalogoRepository($pdo),
        new RegistrarPagoService($deudaRepo, $pagoRepo)
    );

    switch ($action) {
        case 'listar_eventos':
            $data = $servicio->listarEventos();

            echo json_encode(
                ['ok' => true, 'msg' => 'Eventos listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'listar_por_evento':
            $ceId = (int) ($_REQUEST['ce_id'] ?? 0);

            if ($ceId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de evento no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $inscripciones = array_map(static fn ($dto) => $dto->toArray(), $servicio->listarInscripciones($ceId));
            $pagos = $servicio->listarPagos($ceId);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Inscripciones obtenidas.',
                    'data' => ['inscripciones' => $inscripciones, 'pagos' => $pagos],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'catalogos':
            echo json_encode(
                ['ok' => true, 'data' => $servicio->catalogosFormulario()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'generar_deuda':
            if (!requierePostPagosEventos()) {
                break;
            }

            $input = leerInputPagosEventos();
            $dto = $servicio->generarDeuda((int) ($input['ins_id'] ?? 0));

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Deuda generada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'registrar_pago':
            if (!requierePostPagosEventos()) {
                break;
            }

            $input = leerInputPagosEventos();
            $aplicacionesInput = is_array($input['aplicaciones'] ?? null) ? $input['aplicaciones'] : [];
            $aplicaciones = array_map(
                static fn ($a): array => [
                    'deu_id' => (int) ($a['deu_id'] ?? 0),
                    'monto' => (float) ($a['monto'] ?? 0),
                ],
                $aplicacionesInput
            );

            $dtos = $servicio->registrarPago(
                $aplicaciones,
                (string) ($input['fp_codigo'] ?? ''),
                (int) ($input['tra_id'] ?? 0)
            );

            http_response_code(201);
            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Pago registrado correctamente.',
                    'data' => array_map(static fn ($dto) => $dto->toArray(), $dtos),
                ],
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
    error_log('Error de base de datos en Gestionar pagos de eventos: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Gestionar pagos de eventos: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
