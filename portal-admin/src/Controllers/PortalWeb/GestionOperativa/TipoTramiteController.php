<?php
namespace PortalAdmin\Controllers\PortalWeb\GestionOperativa;

use PortalAdmin\Support\View;

class TipoTramiteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_tramites', 'view');

        // 2. Permisos Granulares
        $canCreateTipoTramite = hasPermission('tipo_tramites', 'create');
        $canEditTipoTramite = hasPermission('tipo_tramites', 'edit');
        $canDisableTipoTramite = hasPermission('tipo_tramites', 'disable');
        $canDeleteTipoTramite = hasPermission('tipo_tramites', 'delete');

        // 3. Contexto de Vista
        $pageTitle = 'Tipo de trámites';
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'tipo_tramites';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tipo_tramites.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}