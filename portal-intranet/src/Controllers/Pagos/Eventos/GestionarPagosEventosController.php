<?php

namespace PortalIntranet\Controllers\Pagos\Eventos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\Eventos\EventoPagoRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Services\Pagos\Eventos\GestionPagosEventosService;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Maestro/detalle: eventos -> sus inscripciones y pagos. Migrado desde
 * portal-intranet/pagos/gestionar_pagos_eventos.php +
 * api/gestionar_pagos_eventos.php. El costo de una inscripción se
 * activa como una fila de DEUDA contra el concepto fijo
 * 'ING-CUR-EVEN' (ver GestionPagosEventosService), compartiendo
 * RegistrarPagoService con Colegiado.
 */
class GestionarPagosEventosController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('gestionar_pagos_eventos', 'view');

        $canGenerarDeuda = hasPermission('gestionar_pagos_eventos', 'create');
        $canRegistrarPago = hasPermission('gestionar_pagos_eventos', 'register_payment');

        $pageTitle = 'Gestionar pagos de eventos';
        $currentSection = 'Pagos';
        $currentSubsection = 'gestionar_pagos_eventos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/eventos/gestionar_pagos_eventos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/eventos/gestionar_pagos_eventos --
     * listar_eventos/listar_por_evento/catalogos/generar_deuda/registrar_pago.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar_eventos' => 'view',
            'listar_por_evento' => 'view',
            'catalogos' => 'view',
            'generar_deuda' => 'create',
            'registrar_pago' => 'register_payment',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'gestionar_pagos_eventos', 'perm' => $permisosPorAccion[$action]]] : [],
            in_array($action, ['generar_deuda', 'registrar_pago'], true)
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $pdo = \DB::connect();
            $deudaRepo = new DeudaRepository($pdo);
            $pagoRepo = new PagoRepository($pdo);
            $bitacora = new BitacoraRepository($pdo);
            $usuId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            $servicio = new GestionPagosEventosService(
                new EventoPagoRepository($pdo),
                $deudaRepo,
                new CatalogoRepository($pdo),
                new RegistrarPagoService($deudaRepo, $pagoRepo)
            );

            switch ($action) {
                case 'listar_eventos':
                    $data = $servicio->listarEventos();
                    echo json_encode(['ok' => true, 'msg' => 'eventos listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_por_evento':
                    $ceId = (int) ($_REQUEST['ce_id'] ?? 0);
                    if ($ceId <= 0) {
                        http_response_code(422);
                        echo json_encode(['ok' => false, 'msg' => 'Identificador de evento no válido.', 'data' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $inscripciones = array_map(static fn ($dto) => $dto->toArray(), $servicio->listarInscripciones($ceId));
                    $pagos = $servicio->listarPagos($ceId);
                    echo json_encode(['ok' => true, 'msg' => 'Inscripciones obtenidas.', 'data' => ['inscripciones' => $inscripciones, 'pagos' => $pagos]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogosFormulario()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'generar_deuda':
                    $input = $leerInput();
                    $dto = $servicio->generarDeuda((int) ($input['ins_id'] ?? 0));
                    $bitacora->registrar($usuId, 'gestionar_pagos_eventos', 'generar_deuda', 'Inscripcion #' . (int) ($input['ins_id'] ?? 0));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Deuda generada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'registrar_pago':
                    $input = $leerInput();
                    $aplicacionesInput = is_array($input['aplicaciones'] ?? null) ? $input['aplicaciones'] : [];
                    $aplicaciones = array_map(
                        static fn ($a): array => ['deu_id' => (int) ($a['deu_id'] ?? 0), 'monto' => (float) ($a['monto'] ?? 0)],
                        $aplicacionesInput
                    );
                    $dtos = $servicio->registrarPago($aplicaciones, (string) ($input['fp_codigo'] ?? ''), (int) ($input['tra_id'] ?? 0));
                    $bitacora->registrar($usuId, 'gestionar_pagos_eventos', 'registrar_pago', count($dtos) . ' deuda(s) cubiertas, total S/ ' . number_format($dtos !== [] ? $dtos[0]->montoTotalPago : 0, 2));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Pago registrado correctamente.', 'data' => array_map(static fn ($dto) => $dto->toArray(), $dtos)], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => (count($error->errores) === 1 ? (string) array_values($error->errores)[0] : $error->getMessage()), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Gestionar pagos de eventos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Gestionar pagos de eventos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
