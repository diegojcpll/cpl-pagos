<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Administrar;

use PortalAdmin\Support\View;

class ConfigConstanciaController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('config_constancias', 'view');

        // 2. Permisos Granulares
        $canEditConfigConstancia = hasPermission('config_constancias', 'edit');

        // 3. Variables de Vista
        $pageTitle = 'Configuración de constancias';
        $currentSection = 'colegiatura';
        $currentSubsection = 'config_constancias';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/administrar/config_constancias.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}