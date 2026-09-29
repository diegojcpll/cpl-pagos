<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\DocumentoInstitucionalRepository;
use PortalIntranet\Services\PortalWeb\Contenido\DocumentoInstitucionalService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class DocumentoInstitucionalController
{
    public function index()
    {
        // 1. Cargar dependencias core
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        // 2. Seguridad estricta
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('documentos', 'view');

        // 3. Resolución de permisos granulares
        $canViewDocumento = true; // Implícito si pasa requirePermission
        $canCreateDocumento = hasPermission('documentos', 'create');
        $canEditDocumento = hasPermission('documentos', 'edit');
        $canDeleteDocumento = hasPermission('documentos', 'delete');
        $canDownloadDocumento = hasPermission('documentos', 'download');

        // 4. Configuración de vista
        $pageTitle = 'Documentos institucionales';
        $currentSection = 'contenido';
        $currentSubsection = 'documentos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizar
        $vista = VIEWS_PATH . '/portalWeb/contenido/documentos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/contenido/documentos --
     * listar/obtener/crear/editar/cambiar_estado/descarga/eliminar.
     * Migrado desde api/documentos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        // Este endpoint no tenía absolutamente ninguna verificación de
        // sesión ni de permisos -- cualquiera que conociera la URL, con
        // o sin sesión, podía crear/editar/eliminar documentos y subir
        // archivos PDF directamente por fetch().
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
            $action === 'descarga' => 'download',
            $action === 'eliminar' => 'delete',
            default => null,
        };

        if ($permisoRequerido !== null && !hasPermission('documentos', $permisoRequerido)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'No tienes permiso para realizar esta acción.']);
            return;
        }

        if (!is_dir(DOCS_UPLOAD_DIR)) {
            mkdir(DOCS_UPLOAD_DIR, 0755, true);
        }

        $leerInput = static function (): array {
            $input = json_decode(file_get_contents('php://input'), true);

            return is_array($input) ? $input : $_POST;
        };

        try {
            $servicio = new DocumentoInstitucionalService(new DocumentoInstitucionalRepository(\DB::connect()), DOCS_UPLOAD_DIR, DOCS_UPLOAD_URL);

            switch ($action) {
                case 'listar':
                    $resultado = $servicio->listar([
                        'categoria' => $_GET['categoria'] ?? '',
                        'estado' => $_GET['estado'] ?? '',
                        'q' => $_GET['q'] ?? '',
                        'orden' => $_GET['orden'] ?? 'nombre-asc',
                    ], (int) ($_GET['page'] ?? 1), 50);

                    echo json_encode(['ok' => true, 'data' => $resultado['data'], 'pagination' => $resultado['pagination']]);
                    break;

                case 'obtener':
                    $id = (int) ($_GET['id'] ?? 0);
                    $documento = $id > 0 ? $servicio->obtener($id) : null;

                    echo json_encode($documento === null
                        ? ['ok' => false, 'msg' => 'No encontrado']
                        : ['ok' => true, 'data' => $documento]);
                    break;

                case 'crear':
                    if (!isset($_FILES['pdf'])) {
                        echo json_encode(['ok' => false, 'msg' => 'Debe adjuntar un archivo PDF']);
                        break;
                    }

                    $id = $servicio->crear($_POST, $_FILES['pdf']);
                    echo json_encode(['ok' => true, 'id' => $id, 'msg' => 'Documento creado correctamente']);
                    break;

                case 'editar':
                    $servicio->actualizar($leerInput());
                    echo json_encode(['ok' => true, 'msg' => 'Documento actualizado']);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $nuevoEstado = $servicio->cambiarEstado((int) ($input['di_id'] ?? 0));
                    echo json_encode(['ok' => true, 'estado' => $nuevoEstado]);
                    break;

                case 'descarga':
                    $input = $leerInput();
                    $servicio->registrarDescarga((int) ($input['di_id'] ?? 0));
                    echo json_encode(['ok' => true]);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['di_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Documento eliminado']);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida: ' . htmlspecialchars($action)]);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Documentos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar el documento. Intenta nuevamente.']);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Documentos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado. Intenta nuevamente.']);
        }
    }
}