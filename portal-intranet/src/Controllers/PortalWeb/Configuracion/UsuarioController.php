<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\UsuarioRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\UsuarioService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Usuarios del sistema (cuenta de acceso + datos de PERSONA + roles).
 * Migrado desde portal-intranet/Sistema_Seguridad/Usuarios.php +
 * api/usuarios.php.
 *
 * Contrato JSON (campos success/message/data) y las 3 guardas
 * anti-auto-modificación (no puedes eliminarte, suspenderte ni
 * deshabilitarte a ti mismo) conservados 1:1.
 */
class UsuarioController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('gestion_usuarios', 'view');

        $canCreateUser = hasPermission('gestion_usuarios', 'create');
        $canEditUser = hasPermission('gestion_usuarios', 'edit');
        $canExportUser = hasPermission('gestion_usuarios', 'export');
        $canDisableUser = hasPermission('gestion_usuarios', 'disable');
        $canSuspendUser = hasPermission('gestion_usuarios', 'suspend');
        $canDeleteUser = hasPermission('gestion_usuarios', 'delete');
        $hasUserActions = $canEditUser || $canDisableUser || $canSuspendUser || $canDeleteUser;

        $pageTitle = 'Usuarios';
        $currentSection = 'configuracion';
        $currentSubsection = 'gestion_usuarios';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/usuarios.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/usuarios --
     * listar/obtener/crear/editar/suspender/cambiar_estado/eliminar/
     * opciones/provincias/distritos/exportar (CSV, no JSON). Migrado
     * desde api/usuarios.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        // 'exportar' es una descarga de archivo (navegación directa,
        // no fetch), así que usa el guardián de página (redirect), no
        // el de JSON -- mismo criterio que ya tenía api/usuarios.php.
        if ($action === 'exportar') {
            requireLogin('/login_admin.php');
            requirePermission('gestion_usuarios', 'export');
            $this->exportarCsv();

            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        $permisosPorAccion = [
            'listar' => [['mod' => 'gestion_usuarios', 'perm' => 'view']],
            'obtener' => [['mod' => 'gestion_usuarios', 'perm' => 'view']],
            'crear' => [['mod' => 'gestion_usuarios', 'perm' => 'create']],
            'editar' => [['mod' => 'gestion_usuarios', 'perm' => 'edit']],
            'suspender' => [['mod' => 'gestion_usuarios', 'perm' => 'suspend']],
            'cambiar_estado' => [['mod' => 'gestion_usuarios', 'perm' => 'disable']],
            'eliminar' => [['mod' => 'gestion_usuarios', 'perm' => 'delete']],
            'opciones' => [
                ['mod' => 'gestion_usuarios', 'perm' => 'view'],
                ['mod' => 'gestion_usuarios', 'perm' => 'create'],
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
            ],
            'provincias' => [
                ['mod' => 'gestion_usuarios', 'perm' => 'view'],
                ['mod' => 'gestion_usuarios', 'perm' => 'create'],
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
            ],
            'distritos' => [
                ['mod' => 'gestion_usuarios', 'perm' => 'view'],
                ['mod' => 'gestion_usuarios', 'perm' => 'create'],
                ['mod' => 'gestion_usuarios', 'perm' => 'edit'],
            ],
        ];

        requireApiPermission($permisosPorAccion[$action] ?? []);

        $sesionUsuId = (int) ($_SESSION['user']['id'] ?? 0);

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new UsuarioService(new UsuarioRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = $servicio->listar([
                        'estado' => (string) ($_GET['estado'] ?? ''),
                        'q' => (string) ($_GET['q'] ?? ''),
                        'rol' => (string) ($_GET['rol'] ?? ''),
                    ]);
                    echo json_encode(['success' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'obtener':
                    $usuario = $servicio->obtener((int) ($_GET['id'] ?? 0));
                    echo json_encode(['success' => true, 'data' => $usuario], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $usuId = $servicio->crear($leerInput());
                    echo json_encode(['success' => true, 'message' => 'Usuario creado correctamente', 'id' => $usuId], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar':
                    $servicio->actualizar($leerInput());
                    echo json_encode(['success' => true, 'message' => 'Datos actualizados correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'suspender':
                    $input = $leerInput();
                    $resultado = $servicio->suspender(
                        (int) ($input['id'] ?? 0),
                        (string) ($input['tipo'] ?? ''),
                        (string) ($input['valor'] ?? ''),
                        $sesionUsuId
                    );
                    echo json_encode(
                        ['success' => true, 'message' => 'Usuario suspendido exitosamente', 'fecha_fin' => $resultado['fecha_fin']],
                        JSON_UNESCAPED_UNICODE
                    );
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();

                    if (!isset($input['id']) || !isset($input['estado'])) {
                        throw new ValidationException([], 'ID y estado requeridos');
                    }

                    $servicio->cambiarEstado((int) $input['id'], (int) $input['estado'], $sesionUsuId);
                    echo json_encode(['success' => true, 'message' => 'Estado actualizado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['id'] ?? 0), $sesionUsuId);
                    echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'opciones':
                    echo json_encode(['success' => true, ...$servicio->opciones()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'provincias':
                    $datos = $servicio->provincias((string) ($_GET['dep'] ?? ''));
                    echo json_encode(['success' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'distritos':
                    $datos = $servicio->distritos((string) ($_GET['dep'] ?? ''), (string) ($_GET['prov'] ?? ''));
                    echo json_encode(['success' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Usuarios: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo consultar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Usuarios: ' . $error->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    private function exportarCsv(): void
    {
        try {
            $servicio = new UsuarioService(new UsuarioRepository(\DB::connect()));
            $usuarios = $servicio->exportarFilas([
                'estado' => (string) ($_GET['estado'] ?? ''),
                'q' => (string) ($_GET['q'] ?? ''),
                'rol' => (string) ($_GET['rol'] ?? ''),
            ]);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=lista_usuarios_' . date('dmY') . '.csv');

            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['DNI/DOC', 'Nombres', 'Apellido Paterno', 'Apellido Materno', 'Email', 'Celular', 'Dirección', 'Usuario', 'Roles']);

            foreach ($usuarios as $fila) {
                fputcsv($output, $fila);
            }

            fclose($output);
        } catch (\Throwable $error) {
            error_log('Error al exportar usuarios: ' . $error->getMessage());
            http_response_code(500);
            echo 'No se pudo generar el archivo.';
        }
    }
}
