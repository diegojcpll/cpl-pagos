<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\IdentidadVisualRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\IdentidadVisualService;
use PortalIntranet\Support\View;

/**
 * Identidad visual del portal: logos, simbología, colores por sección,
 * redes sociales y preguntas frecuentes. Migrado desde
 * portal-intranet/Sistema_Seguridad/configuracion.php + api/configuracion.php.
 *
 * Contrato JSON (success/message/data) conservado 1:1. La validación
 * MIME real + saneo de SVG contra XSS vive intacta en
 * PortalIntranet\Services\PortalWeb\Configuracion\IdentidadVisualUploader.
 */
class IdentidadVisualController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('identidad_visual', 'view');

        $canEditVisual = hasPermission('identidad_visual', 'edit');

        $pageTitle = 'Identidad visual';
        $currentSection = 'estructura';
        $currentSubsection = 'identidad_visual';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/identidad_visual.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/identidad_visual --
     * obtener/guardar (guardar es multipart/form-data, no JSON puro:
     * mezcla campos anidados con hasta 3 + N + M archivos). Migrado
     * desde api/configuracion.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisoRequerido = $action === 'guardar' ? 'edit' : 'view';

        requireApiPermission([['mod' => 'identidad_visual', 'perm' => $permisoRequerido]]);

        try {
            $servicio = new IdentidadVisualService(
                new IdentidadVisualRepository(\DB::connect()),
                PROJECT_ROOT
            );

            switch ($action) {
                case 'obtener':
                    echo json_encode(['success' => true, 'data' => $servicio->obtener()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'guardar':
                    $servicio->guardar($_POST, $_FILES);
                    echo json_encode(['success' => true, 'message' => 'Configuración guardada correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Identidad visual: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo consultar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Identidad visual: ' . $error->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }
}
