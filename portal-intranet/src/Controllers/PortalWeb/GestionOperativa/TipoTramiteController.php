<?php
namespace PortalIntranet\Controllers\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TipoTramiteRepository;
use PortalIntranet\Services\PortalWeb\GestionOperativa\TipoTramiteService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class TipoTramiteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_tramites', 'view');

        // 2. Permisos Granulares
        $canCreateTipoTramite = hasPermission('tipo_tramites', 'create');
        $canEditTipoTramite = hasPermission('tipo_tramites', 'edit');
        $canDisableTipoTramite = hasPermission('tipo_tramites', 'disable');
        $canDeleteTipoTramite = hasPermission('tipo_tramites', 'delete');

        // 3. Contexto de Vista
        $pageTitle = 'Tipo de trámites';
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'tipo_tramites';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tipo_tramites.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/gestionoperativa/tipo_tramites --
     * listar/crear/actualizar/cambiar_estado/eliminar.
     * Migrado desde api/tipo_tramites.php.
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
            'create' => ['crear'],
            'edit' => ['actualizar'],
            'disable' => ['cambiar_estado'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('tipo_tramites', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                return;
            }
        }

        $requierePost = static function (): bool {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
                return true;
            }

            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);

            return false;
        };

        $leerInput = static function (): array {
            $input = json_decode(file_get_contents('php://input'), true);

            return is_array($input) ? $input : $_POST;
        };

        try {
            $servicio = new TipoTramiteService(new TipoTramiteRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Tipos de trámite obtenidos correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->crear((string) ($input['tit_grupo'] ?? ''), (string) ($input['tit_nombre'] ?? ''), (float) ($input['tit_monto'] ?? 0));

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite registrado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->actualizar(
                        (int) ($input['tit_id'] ?? 0),
                        (string) ($input['tit_grupo'] ?? ''),
                        (string) ($input['tit_nombre'] ?? ''),
                        (float) ($input['tit_monto'] ?? 0)
                    );

                    echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite actualizado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->cambiarEstado((int) ($input['tit_id'] ?? 0));

                    echo json_encode([
                        'ok' => true,
                        'msg' => $data['estado'] === '1' ? 'Tipo de trámite activado correctamente.' : 'Tipo de trámite desactivado correctamente.',
                        'data' => $data,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->eliminar((int) ($input['tit_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Tipo de trámite eliminado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Tipo de trámites: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.']);
        }
    }
}