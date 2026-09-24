<?php
namespace PortalAdmin\Controllers\Eventos\Administrar;

use PortalAdmin\Support\View;

class TipoEventoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_evento', 'view');

        // 2. Permisos Granulares
        $canCreateTipoEvento = hasPermission('tipo_evento', 'create');
        $canEditTipoEvento = hasPermission('tipo_evento', 'edit');
        $canChangeEstadoTipoEvento = hasPermission('tipo_evento', 'change_status');
        $canDeleteTipoEvento = hasPermission('tipo_evento', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Tipo de Evento';
        $currentSection = 'eventos';
        $currentSubsection = 'tipo_evento';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/administrar/tipo_evento.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}