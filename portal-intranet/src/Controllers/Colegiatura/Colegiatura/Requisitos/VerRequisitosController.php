<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos\VerRequisitosRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Requisitos\VerRequisitosService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class VerRequisitosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('ver_requisitos', 'view');

        // 2. Variables de Vista
        $pageTitle = 'Ver requisitos';
        $currentSection = 'colegiatura';
        $currentSubsection = 'ver_requisitos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 3. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/requisitos/ver_requisitos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET /api/colegiatura/colegiatura/requisitos/ver_requisitos --
     * listar_colegiados/obtener_detalle (solo lectura, sin acciones de
     * escritura -- ver_requisitos.php nunca las tuvo).
     * Migrado desde api/gestion_colegiado/ver_requisitos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('ver_requisitos');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        try {
            $servicio = new VerRequisitosService(new VerRequisitosRepository());

            switch ($action) {
                case 'listar_colegiados':
                    $resultado = $servicio->listarColegiados();

                    echo json_encode([
                        'ok' => true,
                        'msg' => 'Colegiados listados.',
                        'data' => $resultado['data'],
                        'total' => $resultado['total'],
                        'total_requisitos_activos' => $resultado['total_requisitos_activos'],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'obtener_detalle':
                    $data = $servicio->obtenerDetalle((int) ($_REQUEST['col_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Checklist obtenido.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Ver requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Ver requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}