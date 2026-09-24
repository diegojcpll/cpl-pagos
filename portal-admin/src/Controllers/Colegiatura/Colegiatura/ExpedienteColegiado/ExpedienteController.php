<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\ExpedienteColegiado;

use PortalAdmin\Support\View;

class ExpedienteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('expediente_colegiado', 'view');

        // 2. Variables de Vista
        $pageTitle = 'Expediente';
        $currentSection = 'colegiado';
        $currentSubsection = 'expediente';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 3. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/expedienteColegiado/expediente.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}