<?php
namespace PortalAdmin\Controllers\Eventos\Eventos;

use PortalAdmin\Support\View;

class InscripcionController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('inscripcion', 'view');

        // 2. Permisos Granulares
        $canCreateInscripcion = hasPermission('inscripcion', 'create');
        $canEditInscripcion = hasPermission('inscripcion', 'edit');
        $canDeleteInscripcion = hasPermission('inscripcion', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Inscripción';
        $currentSection = 'eventos';
        $currentSubsection = 'inscripcion';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/eventos/inscripcion.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}