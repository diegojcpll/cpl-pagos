<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Support\View;

class GradoAcademicoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_grado_academico', 'view'); // O el permiso correspondiente según tu tabla

        // 2. Permisos Granulares
        $canCreateGradoAcademico = hasPermission('tipo_grado_academico', 'create');
        $canEditGradoAcademico = hasPermission('tipo_grado_academico', 'edit');
        $canChangeEstadoGradoAcademico = hasPermission('tipo_grado_academico', 'change_status');
        $canDeleteGradoAcademico = hasPermission('tipo_grado_academico', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Tipo de grado académico';
        $currentSection = 'colegiado';
        $currentSubsection = 'grados_academicos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/tipoGradoAcademico.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}