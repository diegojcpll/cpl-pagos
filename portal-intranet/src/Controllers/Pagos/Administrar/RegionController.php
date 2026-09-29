<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\RegionRepository;
use PortalIntranet\Services\Pagos\Administrar\RegionService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Catálogo de regiones naturales. Migrado desde
 * portal-intranet/pagos/regiones.php + api/regiones.php. REGION_NATURAL
 * no tiene columna de estado (solo id/nombre/abreviatura) -- no hay
 * acción cambiar_estado.
 */
class RegionController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('regiones', 'view');

        $canCreateRegion = hasPermission('regiones', 'create');
        $canEditRegion = hasPermission('regiones', 'edit');
        $canDeleteRegion = hasPermission('regiones', 'delete');

        $pageTitle = 'Regiones';
        $currentSection = 'Pagos';
        $currentSubsection = 'regiones';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/regiones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/administrar/regiones --
     * listar/crear/actualizar/eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'crear' => 'create',
            'actualizar' => 'edit',
            'eliminar' => 'delete',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'regiones', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new RegionService(new RegionRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Regiones naturales obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $datos = $servicio->crear((string) ($input['regnat_nombre'] ?? ''), (string) ($input['regnat_abreviatura'] ?? ''));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Región natural registrada correctamente.', 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $datos = $servicio->actualizar((int) ($input['regnat_id'] ?? 0), (string) ($input['regnat_nombre'] ?? ''), (string) ($input['regnat_abreviatura'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Región natural actualizada correctamente.', 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $datos = $servicio->eliminar((int) ($input['regnat_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Región natural eliminada correctamente.', 'data' => $datos + ['puede_eliminar' => true]], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones, 'puede_eliminar' => false]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Regiones naturales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Regiones naturales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
