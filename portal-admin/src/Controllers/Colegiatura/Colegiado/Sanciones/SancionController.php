<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Sanciones;

use PortalAdmin\Support\View;

class SancionController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('sanciones', 'view');

        // 2. Permisos Granulares
        $canCreateSancion = hasPermission('sanciones', 'create');
        $canEditSancion = hasPermission('sanciones', 'edit');
        $canChangeEstadoSancion = hasPermission('sanciones', 'change_status');
        $canDeleteSancion = hasPermission('sanciones', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Sanciones';
        $currentSection = 'colegiado';
        $currentSubsection = 'sanciones';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/sanciones/sanciones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}