<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Controller: Gestionar pagos del colegiado
|--------------------------------------------------------------------------
|
| Maestro/detalle (colegiados -> sus deudas y pagos), mismo patrón que
| api/gestion_colegiado/sanciones.php. La lógica de negocio (crear
| deuda, registrar pago con su transacción) vive en
| App\Pagos\Services\GestionPagosColegiadoService -- este Controller
| solo hace auth/permisos y traduce a JSON.
*/

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../app/autoload.php';

use App\Pagos\Repositories\CatalogoRepository;
use App\Pagos\Repositories\ColegiadoPagoRepository;
use App\Pagos\Repositories\DeudaRepository;
use App\Pagos\Repositories\PagoRepository;
use App\Pagos\Services\GestionPagosColegiadoService;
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
    'view' => ['listar_colegiados', 'listar_por_colegiado', 'catalogos'],
    'create' => ['crear_deuda'],
    'delete' => ['eliminar_deuda'],
    'register_payment' => ['registrar_pago'],
];

foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('colegiado_pago', $permiso)) {
        http_response_code(403);
        echo json_encode(
            ['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

function requierePostColegiadoPago(): bool
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        return true;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return false;
}

/** @return array<string,mixed> */
function leerInputColegiadoPago(): array
{
    $inputJson = json_decode(file_get_contents('php://input'), true);

    return is_array($inputJson) ? $inputJson : $_POST;
}

try {
    $pdo = DB::connect();
    $deudaRepo = new DeudaRepository($pdo);
    $pagoRepo = new PagoRepository($pdo);
    $servicio = new GestionPagosColegiadoService(
        new ColegiadoPagoRepository($pdo),
        $deudaRepo,
        $pagoRepo,
        new CatalogoRepository($pdo),
        new RegistrarPagoService($deudaRepo, $pagoRepo)
    );

    switch ($action) {
        case 'listar_colegiados':
            $data = $servicio->listarColegiados();

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'listar_por_colegiado':
            $perId = (int) ($_REQUEST['per_id'] ?? 0);

            if ($perId <= 0) {
                http_response_code(422);
                echo json_encode(
                    ['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                break;
            }

            $resultado = $servicio->listarDeudasYPagos($perId);

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => 'Deudas y pagos obtenidos.',
                    'data' => [
                        'deudas' => array_map(static fn ($dto) => $dto->toArray(), $resultado['deudas']),
                        'pagos' => array_map(static fn ($dto) => $dto->toArray(), $resultado['pagos']),
                    ],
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

        case 'crear_deuda':
            if (!requierePostColegiadoPago()) {
                break;
            }

            $input = leerInputColegiadoPago();
            $dto = $servicio->crearDeuda(
                (int) ($input['per_id'] ?? 0),
                (int) ($input['conc_id'] ?? 0),
                (string) ($input['deu_descripcion'] ?? ''),
                (float) ($input['deu_monto_original'] ?? 0),
                (string) ($input['deu_fecha_vencimiento'] ?? '')
            );

            http_response_code(201);
            echo json_encode(
                ['ok' => true, 'msg' => 'Deuda registrada correctamente.', 'data' => $dto->toArray()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'eliminar_deuda':
            if (!requierePostColegiadoPago()) {
                break;
            }

            $input = leerInputColegiadoPago();
            $servicio->eliminarDeuda((int) ($input['deu_id'] ?? 0));

            echo json_encode(
                ['ok' => true, 'msg' => 'Deuda eliminada correctamente.', 'data' => []],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            break;

        case 'registrar_pago':
            if (!requierePostColegiadoPago()) {
                break;
            }

            $input = leerInputColegiadoPago();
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
    error_log('Error de base de datos en Gestionar pagos del colegiado: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    error_log('Error inesperado en Gestionar pagos del colegiado: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
