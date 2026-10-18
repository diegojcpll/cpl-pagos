<?php
namespace PortalIntranet\Controllers\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TramiteRepository;
use PortalIntranet\Services\PortalWeb\GestionOperativa\TramiteService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class TramiteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tramites', 'view');

        // 2. Permisos Granulares (Flujo de aprobación)
        $canReviewTramites = hasPermission('tramites', 'review');
        $canApproveTramites = hasPermission('tramites', 'approve');
        $canRejectTramites = hasPermission('tramites', 'reject');
        $canObserveTramites = hasPermission('tramites', 'observe');
        $canDeleteTramites = hasPermission('tramites', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Trámites';
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'tramites';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tramites.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/gestionoperativa/tramites --
     * listar/detalle/gestionar(en_revision,aceptar,rechazar,observar)/eliminar.
     * Migrado desde api/tramites.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
            return;
        }

        $action = $_REQUEST['action'] ?? '';

        $accionesPorPermiso = [
            'view' => ['listar', 'detalle'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('tramites', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                return;
            }
        }

        try {
            $servicio = new TramiteService(new TramiteRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $resultado = $servicio->listar();
                    echo json_encode(['ok' => true, 'data' => $resultado['data'], 'stats' => $resultado['stats']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'detalle':
                    $data = $servicio->detalle((int) ($_GET['id'] ?? 0));
                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'gestionar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $traId = (int) ($input['tra_id'] ?? 0);
                    $comentario = trim((string) ($input['comentario'] ?? ''));
                    $nuevoEstado = $servicio->gestionar($traId, (string) ($input['accion'] ?? ''), $comentario);

                    // Se responde YA y el aviso por correo al solicitante se envía después, en segundo plano.
                    $notificador = new \PortalIntranet\Services\Correo\NotificadorEstadoService();
                    $aviso = $notificador->prepararTramite($traId, $nuevoEstado, $comentario);
                    \PortalIntranet\Support\RespuestaTemprana::json(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Trámite actualizado correctamente.']);
                    $notificador->enviar($aviso);
                    return;

                case 'eliminar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $servicio->eliminar((int) ($input['tra_id'] ?? 0), PROJECT_ROOT);

                    echo json_encode(['ok' => true, 'msg' => 'Trámite eliminado correctamente.']);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (\Throwable $error) {
            http_response_code(500);
            error_log('api/tramites: ' . $error->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
        }
    }
}