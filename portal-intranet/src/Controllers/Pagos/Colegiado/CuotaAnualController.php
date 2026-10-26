<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;
use PortalIntranet\Services\Pagos\CuotaAnualService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Generación de cuotas por año. Migrado desde
 * api/cuotas_anio.php + portal-admin/pagos/cuotas_anio.php. Generar cuotas
 * es registrar deudas, por eso usa los mismos permisos que "Registrar
 * deuda" (colegiado_pago: ver / crear). La lógica vive en CuotaAnualService.
 */
class CuotaAnualController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $pageTitle = 'Generación de cuotas';
        $currentSection = 'Pagos';
        $currentSubsection = 'cuotas_anio';

        $canGenerar = hasPermission('colegiado_pago', 'create');

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/cuotas_anio.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/colegiado/cuotas_anio -- resumen/detalle/guardar/generar_faltantes.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = ['resumen' => 'view', 'detalle' => 'view', 'guardar' => 'create', 'generar_faltantes' => 'create'];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'colegiado_pago', 'perm' => $permisosPorAccion[$action]]] : [],
            in_array($action, ['guardar', 'generar_faltantes'], true)
        );

        try {
            $pdo = \DB::connect();
            $servicio = new CuotaAnualService(new CuotaAnualRepository($pdo), new BitacoraRepository($pdo));

            switch ($action) {
                case 'resumen':
                    echo json_encode(['ok' => true, 'data' => $servicio->resumen((int) ($_GET['anio'] ?? date('Y')))], JSON_UNESCAPED_UNICODE);
                    break;

                case 'detalle':
                    echo json_encode(['ok' => true, 'data' => $servicio->detalle((string) ($_GET['periodo'] ?? ''))], JSON_UNESCAPED_UNICODE);
                    break;

                case 'guardar':
                    $input = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($input) ? $input : $_POST;
                    $resultado = $servicio->guardar(
                        (int) ($input['anio'] ?? 0),
                        (float) ($input['monto'] ?? 0),
                        is_array($input['generar'] ?? null) ? $input['generar'] : [],
                        is_array($input['eliminar'] ?? null) ? $input['eliminar'] : [],
                        isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null
                    );
                    echo json_encode(['ok' => true, 'msg' => 'Cambios guardados.', 'data' => $resultado], JSON_UNESCAPED_UNICODE);
                    break;

                case 'generar_faltantes':
                    $input = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($input) ? $input : $_POST;
                    $monto = isset($input['monto']) && $input['monto'] !== '' ? (float) $input['monto'] : null;
                    $resultado = $servicio->generarDesde(
                        isset($input['desde']) ? (string) $input['desde'] : null,
                        $monto,
                        isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null
                    );
                    echo json_encode(['ok' => true, 'msg' => 'Cuotas generadas.', 'data' => $resultado], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            $errores = $error->errores;
            http_response_code(422);
            echo json_encode(
                ['ok' => false, 'msg' => (count($errores) === 1 ? (string) reset($errores) : $error->getMessage()), 'errors' => $errores],
                JSON_UNESCAPED_UNICODE
            );
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Generación de cuotas: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo completar la operación en la base de datos.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Generación de cuotas: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
