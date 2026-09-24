<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Incorporar;

use PortalAdmin\Support\View;

class IncorporarColegiadosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('incorporar_colegiados', 'view');

        // 2. Permisos Granulares
        $canCreateIncorporacion = hasPermission('incorporar_colegiados', 'create');

        // 3. Variables de Vista
        $pageTitle = 'Incorporar colegiados';
        $currentSection = 'colegiatura';
        $currentSubsection = 'incorporar_colegiados';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/incorporacion/incorporar_colegiados.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}