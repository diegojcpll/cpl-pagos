<?php
namespace PortalAdmin\Controllers\PortalWeb;

use PortalAdmin\Support\View;

class MultimediaController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('multimedia', 'view');

        // 2. Control de Permisos Granulares
        $canDeleteMultimedia = hasPermission('multimedia', 'delete');

        // 3. Variables de Vista
        $currentSection = 'contenido';
        $currentSubsection = 'multimedia';
        $pageTitle = 'Multimedia';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Inyección a la Vista
        $vista = VIEWS_PATH . '/portalWeb/multimedia.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}