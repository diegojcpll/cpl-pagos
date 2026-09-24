<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias;

use PortalAdmin\Support\View;

class GenerarConstanciasController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('generar_constancias', 'view');

        // 2. Permisos Granulares
        $canCreateConstancia = hasPermission('generar_constancias', 'create');

        // 3. Variables de Vista
        $pageTitle = 'Generar constancias';
        $currentSection = 'colegiatura';
        $currentSubsection = 'generar_constancias';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/constancias/generar_constancias.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}