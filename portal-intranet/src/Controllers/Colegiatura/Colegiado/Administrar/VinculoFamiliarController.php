<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\VinculoFamiliarRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Administrar\VinculoFamiliarService;
use PortalIntranet\Support\View;

class VinculoFamiliarController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('vinculo_familiar', 'view');

        // 2. Permisos Granulares
        $canCreateRegistro = hasPermission('vinculo_familiar', 'create');
        $canEditRegistro = hasPermission('vinculo_familiar', 'edit');
        $canChangeEstadoRegistro = hasPermission('vinculo_familiar', 'change_status');
        $canDeleteRegistro = hasPermission('vinculo_familiar', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Tipo de vínculo familiar';
        $currentSection = 'colegiado';
        $currentSubsection = 'vinculo_familiar';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/vinculo_familiar.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET /api/colegiatura/colegiado/Administrar/vinculo_familiar --
     * listar. Migrado desde api/gestion_colegiado/vinculos_familiares.php
     * (catálogo de solo lectura, sin crear/actualizar/eliminar).
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('vinculo_familiar');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        try {
            $servicio = new VinculoFamiliarService(new VinculoFamiliarRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Registros obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no válida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
            }
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => $e->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}