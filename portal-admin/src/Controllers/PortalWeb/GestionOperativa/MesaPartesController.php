<?php
namespace PortalAdmin\Controllers\PortalWeb\GestionOperativa;

use PortalAdmin\Support\View;

class MesaPartesController
{
    public function index()
    {
        // 1. Dependencias Core
        require_once PROJECT_ROOT . '/api/auth.php';

        // 2. Seguridad General
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('mesa_partes', 'view');

        // 3. Permisos de Operación (Flujo de estado)
        $canAcceptMesaPartes = hasPermission('mesa_partes', 'accept');
        $canObserveMesaPartes = hasPermission('mesa_partes', 'observe');
        $canRejectMesaPartes = hasPermission('mesa_partes', 'reject');
        $canDeriveMesaPartes = hasPermission('mesa_partes', 'derive');
        $canDeleteMesaPartes = hasPermission('mesa_partes', 'delete');

        // 4. Variables de Vista
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'mesa_partes';
        $pageTitle = 'Mesa de partes';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/mesa_partes.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}