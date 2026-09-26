<?php
namespace PortalAdmin\Controllers\PortalWeb\Contenido;

use PortalAdmin\Support\View;

class DocumentoInstitucionalController
{
    public function index()
    {
        // 1. Cargar dependencias core
        require_once PROJECT_ROOT . '/api/auth.php';

        // 2. Seguridad estricta
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('documentos', 'view');

        // 3. Resolución de permisos granulares
        $canViewDocumento = true; // Implícito si pasa requirePermission
        $canCreateDocumento = hasPermission('documentos', 'create');
        $canEditDocumento = hasPermission('documentos', 'edit');
        $canDeleteDocumento = hasPermission('documentos', 'delete');
        $canDownloadDocumento = hasPermission('documentos', 'download');

        // 4. Configuración de vista
        $pageTitle = 'Documentos institucionales';
        $currentSection = 'contenido';
        $currentSubsection = 'documentos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 5. Renderizar
        $vista = VIEWS_PATH . '/portalWeb/contenido/documentos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}