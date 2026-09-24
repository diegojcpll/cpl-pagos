<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalAdmin\Support\View;

class FormacionProfesionalController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('formaciones_profesionales', 'view');

        // 2. Permisos Granulares
        $canCreateFormacion = hasPermission('formaciones_profesionales', 'create');
        $canEditFormacion = hasPermission('formaciones_profesionales', 'edit');
        $canDeleteFormacion = hasPermission('formaciones_profesionales', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Formación profesional';
        $currentSection = 'colegiado';
        $currentSubsection = 'formaciones_profesionales';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/formaciones_profesionales.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}