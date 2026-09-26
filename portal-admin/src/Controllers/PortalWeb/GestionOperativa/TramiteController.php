<?php
namespace PortalAdmin\Controllers\PortalWeb\GestionOperativa;

use PortalAdmin\Support\View;

class TramiteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tramites', 'view');

        // 2. Permisos Granulares (Flujo de aprobación)
        $canReviewTramites = hasPermission('tramites', 'review');
        $canApproveTramites = hasPermission('tramites', 'approve');
        $canRejectTramites = hasPermission('tramites', 'reject');
        $canObserveTramites = hasPermission('tramites', 'observe');
        $canDeleteTramites = hasPermission('tramites', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Trámites';
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'tramites';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tramites.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}