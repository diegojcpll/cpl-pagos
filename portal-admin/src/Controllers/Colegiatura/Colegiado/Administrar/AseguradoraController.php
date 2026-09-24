<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class AseguradoraController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('aseguradora', 'view');

        // 2. Permisos Granulares
        $canCreateAseguradora = hasPermission('aseguradora', 'create');
        $canEditAseguradora = hasPermission('aseguradora', 'edit');
        $canChangeEstadoAseguradora = hasPermission('aseguradora', 'change_status');
        $canDeleteAseguradora = hasPermission('aseguradora', 'delete');

        // 3. Variables de Vista (Asegurándonos de que mapee con tu sidebar)
        $pageTitle = 'Aseguradora';
        $currentSection = 'colegiado';
        $currentSubsection = 'aseguradora';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/aseguradora.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}