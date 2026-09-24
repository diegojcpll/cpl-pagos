<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class CentroLaboralController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('centro_laboral', 'view');

        // 2. Permisos Granulares
        $canCreateCentroLaboral = hasPermission('centro_laboral', 'create');
        $canEditCentroLaboral = hasPermission('centro_laboral', 'edit');
        $canChangeEstadoCentroLaboral = hasPermission('centro_laboral', 'change_status');
        $canDeleteCentroLaboral = hasPermission('centro_laboral', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Centro laboral';
        $currentSection = 'colegiado';
        $currentSubsection = 'centro_laboral';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/centro_laboral.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}