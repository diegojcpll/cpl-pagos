<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar;

use PortalAdmin\Support\View;

class EstadoHabilitacionController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('estados_habilitacion', 'view');

        // 2. Permisos Granulares
        $canCreateEstadoHabilitacion = hasPermission('estados_habilitacion', 'create');
        $canEditEstadoHabilitacion = hasPermission('estados_habilitacion', 'edit');
        $canChangeEstadoEstadoHabilitacion = hasPermission('estados_habilitacion', 'change_status');
        $canDeleteEstadoHabilitacion = hasPermission('estados_habilitacion', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Estado de habilitación';
        $currentSection = 'colegiatura';
        $currentSubsection = 'estados_habilitacion';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/administrar/estados_habilitacion.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}