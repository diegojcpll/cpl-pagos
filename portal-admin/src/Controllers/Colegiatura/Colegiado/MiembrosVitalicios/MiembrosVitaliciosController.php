<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\MiembrosVitalicios;

use PortalAdmin\Support\View;

class MiembrosVitaliciosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('miembros_vitalicios', 'view');

        // 2. Permisos Granulares
        $canEditColegiado = hasPermission('miembros_vitalicios', 'edit');
        $canExportColegiado = hasPermission('miembros_vitalicios', 'export');

        // 3. Variables de Vista
        $pageTitle = 'Miembros vitalicios';
        $currentSection = 'colegiado';
        $currentSubsection = 'miembros_vitalicios';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/MiembrosVitalicios/miembros_vitalicios.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}