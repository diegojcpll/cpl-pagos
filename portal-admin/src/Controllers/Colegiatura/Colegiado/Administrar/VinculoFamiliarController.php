<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class VinculoFamiliarController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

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
}