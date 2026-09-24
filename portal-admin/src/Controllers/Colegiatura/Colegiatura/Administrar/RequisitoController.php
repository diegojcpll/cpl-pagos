<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar;

use PortalAdmin\Support\View;

class RequisitoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('requisitos', 'view');

        // 2. Permisos Granulares
        $canCreateRequisito = hasPermission('requisitos', 'create');
        $canEditRequisito = hasPermission('requisitos', 'edit');
        $canChangeEstadoRequisito = hasPermission('requisitos', 'change_status');
        $canDeleteRequisito = hasPermission('requisitos', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Requisitos';
        $currentSection = 'colegiatura';
        $currentSubsection = 'requisitos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/administrar/requisitos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}