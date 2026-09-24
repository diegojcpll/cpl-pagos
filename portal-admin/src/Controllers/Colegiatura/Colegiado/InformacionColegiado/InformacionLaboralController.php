<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalAdmin\Support\View;

class InformacionLaboralController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('informacion_laboral', 'view');

        // 2. Permisos Granulares
        $canCreateInformacionLaboral = hasPermission('informacion_laboral', 'create');
        $canEditInformacionLaboral = hasPermission('informacion_laboral', 'edit');
        $canDeleteInformacionLaboral = hasPermission('informacion_laboral', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Información laboral';
        $currentSection = 'colegiado';
        $currentSubsection = 'informacion_laboral';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/informacion_laboral.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}