<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\ComisionRepository;
use PortalIntranet\Services\PortalWeb\Contenido\ComisionService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class ComisionController
{
    public function index()
    {
        // 1. Cargar dependencias de seguridad y UI legacy
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';

        // 2. Blindaje de ruta
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('comisiones', 'view');

        // 3. Resolución de permisos granulares
        $canViewComision = true; // Si pasó el requirePermission de arriba, es true
        $canCreateComision = hasPermission('comisiones', 'create');
        $canEditComision = hasPermission('comisiones', 'edit');
        $canDeleteComision = hasPermission('comisiones', 'delete');

        // 4. Variables de presentación
        $pageTitle = 'Comisiones';
        $currentSection = 'contenido';
        $currentSubsection = 'comisiones';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizar la Vista
        $vista = VIEWS_PATH . '/portalWeb/contenido/comisiones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/contenido/comisiones --
     * listar/obtener/crear/editar/cambiar_estado/eliminar.
     * Migrado desde api/comisiones.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        // Este endpoint no tenía absolutamente ninguna verificación de
        // sesión ni de permisos -- cualquiera que conociera la URL podía
        // crear, editar, cambiar el estado o eliminar comisiones
        // directamente por fetch(), sin pasar por la página ni tener
        // sesión. El guard de la página (requirePermission('comisiones',
        // 'view')) solo protegía la carga del HTML, no este endpoint AJAX.
        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
            return;
        }

        $action = $_REQUEST['action'] ?? '';

        $permisoRequerido = match (true) {
            in_array($action, ['listar', 'obtener'], true) => 'view',
            $action === 'crear' => 'create',
            in_array($action, ['editar', 'cambiar_estado'], true) => 'edit',
            $action === 'eliminar' => 'delete',
            default => null,
        };

        if ($permisoRequerido !== null && !hasPermission('comisiones', $permisoRequerido)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para realizar esta acción.']);
            return;
        }

        $leerInput = static function (): array {
            $input = json_decode(file_get_contents('php://input'), true);

            return is_array($input) && $input !== [] ? $input : $_POST;
        };

        $archivoIcono = !empty($_FILES['com_icono_file']['tmp_name'])
            ? ['tmp_name' => $_FILES['com_icono_file']['tmp_name'], 'name' => $_FILES['com_icono_file']['name']]
            : null;

        try {
            $servicio = new ComisionService(new ComisionRepository(\DB::connect()), COM_UPLOAD_DIR, COM_UPLOAD_URL);

            switch ($action) {
                case 'listar':
                    echo json_encode(['ok' => true, 'data' => $servicio->listar()]);
                    break;

                case 'obtener':
                    $id = (int) ($_GET['id'] ?? 0);
                    $comision = $id > 0 ? $servicio->obtener($id) : null;

                    echo json_encode($comision === null
                        ? ['ok' => false, 'msg' => 'No encontrada']
                        : ['ok' => true, 'data' => $comision]);
                    break;

                case 'crear':
                    $id = $servicio->crear($leerInput(), $archivoIcono);
                    echo json_encode(['ok' => true, 'id' => $id, 'msg' => 'Comisión creada correctamente']);
                    break;

                case 'editar':
                    $servicio->actualizar($leerInput(), $archivoIcono);
                    echo json_encode(['ok' => true, 'msg' => 'Comisión actualizada correctamente']);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $activo = $servicio->cambiarEstado((int) ($input['com_id'] ?? 0));
                    echo json_encode(['ok' => true, 'activo' => (int) $activo]);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['com_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Comisión eliminada']);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Comisiones: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la comisión. Intenta nuevamente.']);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Comisiones: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la comisión. Intenta nuevamente.']);
        }
    }
}