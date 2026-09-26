<?php
namespace PortalAdmin\Controllers\PortalWeb\Contenido;

use PortalAdmin\Support\View;

class ComisionController
{
    public function index()
    {
        // 1. Cargar dependencias de seguridad y UI legacy
        require_once PROJECT_ROOT . '/api/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';

        // 2. Blindaje de ruta
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('comisiones', 'view');

        // 3. Resolución de permisos granulares
        $canViewComision = true; // Si pasó el requirePermission de arriba, es true
        $canCreateComision = hasPermission('comisiones', 'create');
        $canEditComision = hasPermission('comisiones', 'edit');
        $canDeleteComision = hasPermission('comisiones', 'delete');

        // 4. Variables de presentación
        $pageTitle = 'Comisiones';
        $currentSection = 'contenido';
        $currentSubsection = 'comisiones';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizar la Vista
        $vista = VIEWS_PATH . '/portalWeb/contenido/comisiones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}