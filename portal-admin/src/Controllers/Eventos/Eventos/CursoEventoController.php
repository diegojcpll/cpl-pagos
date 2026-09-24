<?php
namespace PortalAdmin\Controllers\Eventos\Eventos;

use PortalAdmin\Support\View;

class CursoEventoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('curso_evento', 'view');

        // 2. Permisos Granulares
        $canCreateCursoEvento = hasPermission('curso_evento', 'create');
        $canEditCursoEvento = hasPermission('curso_evento', 'edit');
        $canChangeEstadoCursoEvento = hasPermission('curso_evento', 'change_status');
        $canDeleteCursoEvento = hasPermission('curso_evento', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Gestionar eventos';
        $currentSection = 'eventos';
        $currentSubsection = 'curso_evento';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/eventos/curso_evento.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}