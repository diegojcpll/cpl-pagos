<?php
namespace PortalIntranet\Controllers\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\MesaPartesRepository;
use PortalIntranet\Services\PortalWeb\GestionOperativa\MesaPartesService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class MesaPartesController
{
    public function index()
    {
        // 1. Dependencias Core
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        // 2. Seguridad General
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('mesa_partes', 'view');

        // 3. Permisos de Operación (Flujo de estado)
        $canAcceptMesaPartes = hasPermission('mesa_partes', 'accept');
        $canObserveMesaPartes = hasPermission('mesa_partes', 'observe');
        $canRejectMesaPartes = hasPermission('mesa_partes', 'reject');
        $canDeriveMesaPartes = hasPermission('mesa_partes', 'derive');
        $canDeleteMesaPartes = hasPermission('mesa_partes', 'delete');

        // 4. Variables de Vista
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'mesa_partes';
        $pageTitle = 'Mesa de partes';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/mesa_partes.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/gestionoperativa/mesa_partes --
     * listar/gestionar(aceptar,observar,rechazar,derivar)/eliminar.
     * Migrado desde api/mesa_partes.php.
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
            'view' => ['listar'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('mesa_partes', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                return;
            }
        }

        try {
            $servicio = new MesaPartesService(new MesaPartesRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    // Los PDF viven en portal-public/mesa_partes_pdf/ de la raíz del dominio
                    // principal, no en el subdominio del intranet: la base es MAIN_SITE_URL.
                    $resultado = $servicio->listar(MAIN_SITE_URL);
                    echo json_encode(['ok' => true, 'data' => $resultado['data'], 'stats' => $resultado['stats']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'gestionar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $nuevoEstado = $servicio->gestionar(
                        (int) ($input['mesa_parte_id'] ?? 0),
                        (string) ($input['accion'] ?? ''),
                        trim((string) ($input['observacion'] ?? '')),
                        trim((string) ($input['area_destino'] ?? ''))
                    );
                    echo json_encode(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Solicitud actualizada correctamente.']);
                    break;

                case 'eliminar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $id = (int) ($input['mesa_parte_id'] ?? 0);

                    if (!$id) {
                        echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
                        break;
                    }

                    $servicio->eliminar($id, PROJECT_ROOT);
                    echo json_encode(['ok' => true, 'msg' => 'Solicitud eliminada correctamente.']);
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
            // Clase, archivo y línea: sin eso el error_log del servidor no dice qué falló.
            error_log('api/mesa_partes [' . get_class($error) . ' en ' . basename($error->getFile()) . ':' . $error->getLine() . ']: ' . $error->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
        }
    }
}