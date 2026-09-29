<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Services\Pagos\Colegiado\GestionPagosColegiadoService;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Maestro/detalle: colegiados -> sus deudas y pagos. Migrado desde
 * portal-intranet/pagos/colegiados.php + api/colegiado_pago.php. La
 * lógica de negocio (crear deuda, registrar pago con su transacción)
 * vive en PortalIntranet\Services\Pagos\Colegiado\GestionPagosColegiadoService.
 */
class ColegiadoPagoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $canCrearDeuda = hasPermission('colegiado_pago', 'create');
        $canEliminarDeuda = hasPermission('colegiado_pago', 'delete');
        $canRegistrarPago = hasPermission('colegiado_pago', 'register_payment');

        $pageTitle = 'Gestionar Pagos del colegiado';
        $currentSection = 'Pagos';
        $currentSubsection = 'colegiado_pago';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/colegiados.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/colegiado/colegiados --
     * listar_colegiados/listar_por_colegiado/catalogos/crear_deuda/
     * eliminar_deuda/registrar_pago. Migrado desde api/colegiado_pago.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar_colegiados' => 'view',
            'listar_por_colegiado' => 'view',
            'catalogos' => 'view',
            'crear_deuda' => 'create',
            'eliminar_deuda' => 'delete',
            'registrar_pago' => 'register_payment',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'colegiado_pago', 'perm' => $permisosPorAccion[$action]]] : [],
            in_array($action, ['crear_deuda', 'eliminar_deuda', 'registrar_pago'], true)
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $pdo = \DB::connect();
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
                    echo json_encode(['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_por_colegiado':
                    $perId = (int) ($_REQUEST['per_id'] ?? 0);
                    if ($perId <= 0) {
                        http_response_code(422);
                        echo json_encode(['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $resultado = $servicio->listarDeudasYPagos($perId);
                    echo json_encode([
                        'ok' => true,
                        'msg' => 'Deudas y Pagos obtenidos.',
                        'data' => [
                            'deudas' => array_map(static fn ($dto) => $dto->toArray(), $resultado['deudas']),
                            'Pagos' => array_map(static fn ($dto) => $dto->toArray(), $resultado['Pagos']),
                        ],
                    ], JSON_UNESCAPED_UNICODE);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogosFormulario()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear_deuda':
                    $input = $leerInput();
                    $dto = $servicio->crearDeuda(
                        (int) ($input['per_id'] ?? 0),
                        (int) ($input['conc_id'] ?? 0),
                        (string) ($input['deu_descripcion'] ?? ''),
                        (float) ($input['deu_monto_original'] ?? 0),
                        (string) ($input['deu_fecha_vencimiento'] ?? '')
                    );
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Deuda registrada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_deuda':
                    $input = $leerInput();
                    $servicio->eliminarDeuda((int) ($input['deu_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Deuda eliminada correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                case 'registrar_pago':
                    $input = $leerInput();
                    $aplicacionesInput = is_array($input['aplicaciones'] ?? null) ? $input['aplicaciones'] : [];
                    $aplicaciones = array_map(
                        static fn ($a): array => ['deu_id' => (int) ($a['deu_id'] ?? 0), 'monto' => (float) ($a['monto'] ?? 0)],
                        $aplicacionesInput
                    );
                    $dtos = $servicio->registrarPago($aplicaciones, (string) ($input['fp_codigo'] ?? ''), (int) ($input['tra_id'] ?? 0));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Pago registrado correctamente.', 'data' => array_map(static fn ($dto) => $dto->toArray(), $dtos)], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Gestionar Pagos del colegiado: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Gestionar Pagos del colegiado: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
