<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\CargoRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\CargoService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Cargos (roles institucionales) y asignación de cargos al personal.
 * Migrado desde portal-intranet/Sistema_Seguridad/Roles.php + api/cargos.php.
 *
 * Contrato JSON (campos success/message/data, en vez de ok/msg) y el
 * esquema de permisos por acción (varios con OR, "alcanza con uno" --
 * mismo criterio que requireApiPermission()) conservados 1:1.
 *
 * 'asignar_usuarios' se mantiene aunque no tiene ningún consumidor real
 * (confirmado por grep) -- ya estaba así en api/cargos.php, no es parte
 * de esta migración decidir si se elimina.
 */
class CargoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');

        // Permitimos ver si tiene permiso específico de cargos O el
        // general de usuarios -- igual que el original.
        if (!hasPermission('gestion_cargos', 'view') && !hasPermission('gestion_usuarios', 'view')) {
            header('Location: ' . INTRANET_BASE . '/dashboard');
            exit;
        }

        $pageTitle = 'Cargos';
        $currentSection = 'sistema';
        $currentSubsection = 'gestion_cargos';

        $canCreate = hasPermission('gestion_cargos', 'create');
        $canEdit = hasPermission('gestion_cargos', 'edit');
        $canDelete = hasPermission('gestion_cargos', 'delete');

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/cargos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/cargos --
     * listar/crear/editar/eliminar/asignar_usuarios/sincronizar_roles_usuario.
     * Migrado desde api/cargos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => [
                ['mod' => 'gestion_cargos', 'perm' => 'view'],
                ['mod' => 'gestion_usuarios', 'perm' => 'view'],
                ['mod' => 'gestion_usuarios', 'perm' => 'create'],
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
            ],
            'crear' => [['mod' => 'gestion_cargos', 'perm' => 'create']],
            'editar' => [['mod' => 'gestion_cargos', 'perm' => 'edit']],
            'eliminar' => [['mod' => 'gestion_cargos', 'perm' => 'delete']],
            'asignar_usuarios' => [
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
                ['mod' => 'gestion_cargos', 'perm' => 'edit'],
            ],
            'sincronizar_roles_usuario' => [
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
                ['mod' => 'gestion_cargos', 'perm' => 'edit'],
            ],
        ];

        requireApiPermission($permisosPorAccion[$action] ?? []);

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new CargoService(new CargoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    echo json_encode(['success' => true, 'data' => $servicio->listar()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $id = $servicio->crear(
                        (string) ($input['nombre'] ?? ''),
                        $input['abreviatura'] ?? null,
                        (int) ($input['estado'] ?? 1)
                    );
                    echo json_encode(['success' => true, 'message' => 'Cargo creado correctamente', 'id' => $id], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar':
                    $input = $leerInput();
                    $servicio->actualizar(
                        (int) ($input['id'] ?? 0),
                        (string) ($input['nombre'] ?? ''),
                        $input['abreviatura'] ?? null,
                        (int) ($input['estado'] ?? 1)
                    );
                    echo json_encode(['success' => true, 'message' => 'Cargo actualizado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['id'] ?? 0));
                    echo json_encode(['success' => true, 'message' => 'Cargo eliminado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'asignar_usuarios':
                    $input = $leerInput();
                    $servicio->asignarUsuarios((int) ($input['cargo_id'] ?? 0), (array) ($input['usuarios'] ?? []));
                    echo json_encode(['success' => true, 'message' => 'Asignación completada'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'sincronizar_roles_usuario':
                    $input = $leerInput();
                    $usuId = (int) ($input['usu_id'] ?? 0);
                    $servicio->sincronizarRolesUsuario($usuId, (array) ($input['cargos'] ?? []));

                    // Si el usuario editado es el mismo de la sesión
                    // actual, refresca sus permisos en vivo de inmediato
                    // -- mismo criterio que api/cargos.php.
                    if (!empty($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] === $usuId) {
                        refreshUserRolesAndPermissions();
                    }

                    echo json_encode(['success' => true, 'message' => 'Cargos actualizados correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Cargos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo consultar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Cargos: ' . $error->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
}
