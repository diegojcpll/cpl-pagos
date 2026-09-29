<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\FamiliarRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado\FamiliarService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class FamiliarController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('familiar', 'view');

        // 2. Permisos Granulares
        $canCreateFamiliar = hasPermission('familiar', 'create');
        $canEditFamiliar = hasPermission('familiar', 'edit');
        $canChangeEstadoFamiliar = hasPermission('familiar', 'change_status');
        $canDeleteFamiliar = hasPermission('familiar', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Familiares';
        $currentSection = 'colegiado';
        $currentSubsection = 'familiar';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/familiar.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/informacioncolegiado/familiares --
     * listar_colegiados/listar_por_colegiado/catalogos/obtener/crear/
     * actualizar/cambiar_estado/eliminar. Migrado desde
     * api/gestion_colegiado/familiares.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $accionesPorPermiso = [
            'view' => ['listar_colegiados', 'listar_por_colegiado', 'catalogos', 'obtener'],
            'create' => ['crear'],
            'edit' => ['actualizar'],
            'change_status' => ['cambiar_estado'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('familiar', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        $requierePost = static function (): bool {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
                return true;
            }

            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return false;
        };

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new FamiliarService(new FamiliarRepository());

            switch ($action) {
                case 'listar_colegiados':
                    $data = $servicio->listarColegiados();

                    echo json_encode(['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'listar_por_colegiado':
                    $data = $servicio->listarPorColegiado((int) ($_REQUEST['col_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Familiares obtenidos.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'obtener':
                    $data = $servicio->obtener((int) ($_REQUEST['fam_id'] ?? 0));

                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $mensaje = $servicio->guardar($action, $leerInput());

                    echo json_encode(['ok' => true, 'msg' => $mensaje], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $resultado = $servicio->cambiarEstado((int) ($input['fam_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => $resultado['mensaje'], 'data' => ['fam_id' => $resultado['fam_id'], 'fam_estado' => $resultado['fam_estado']]],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $famId = (int) ($input['fam_id'] ?? 0);
                    $servicio->eliminar($famId);

                    echo json_encode(['ok' => true, 'msg' => 'Familiar eliminado correctamente.', 'data' => ['fam_id' => $famId]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Familiares: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Familiares: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}