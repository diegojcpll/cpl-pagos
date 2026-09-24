<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class SituacionLaboralController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('situaciones_laborales', 'view');

        // 2. Permisos Granulares
        $canCreateSituacionLaboral = hasPermission('situaciones_laborales', 'create');
        $canEditSituacionLaboral = hasPermission('situaciones_laborales', 'edit');
        $canChangeEstadoSituacionLaboral = hasPermission('situaciones_laborales', 'change_status');
        $canDeleteSituacionLaboral = hasPermission('situaciones_laborales', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Tipo de situación laboral';
        $currentSection = 'colegiado';
        $currentSubsection = 'situaciones_laborales';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/situaciones_laborales.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}