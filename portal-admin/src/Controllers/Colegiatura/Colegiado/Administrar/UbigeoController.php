<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class UbigeoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('ubigeo', 'view');

        // 2. Permisos Granulares
        $canCreateUbigeo = hasPermission('ubigeo', 'create');
        $canEditUbigeo = hasPermission('ubigeo', 'edit');
        $canDeleteUbigeo = hasPermission('ubigeo', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Ubigeo';
        $currentSection = 'colegiado';
        $currentSubsection = 'ubigeo';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/ubigeo.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}