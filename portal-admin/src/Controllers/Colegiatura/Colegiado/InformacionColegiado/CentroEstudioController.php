<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalAdmin\Support\View;

class CentroEstudioController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('centros_estudio', 'view'); // O el permiso equivalente configurado

        // 2. Permisos Granulares
        $canCreateCentroEstudio = hasPermission('centros_estudio', 'create');
        $canEditCentroEstudio = hasPermission('centros_estudio', 'edit');
        $canChangeEstadoCentroEstudio = hasPermission('centros_estudio', 'change_status');
        $canDeleteCentroEstudio = hasPermission('centros_estudio', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Centros de estudios';
        $currentSection = 'colegiado';
        $currentSubsection = 'centros_estudio';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/centros_estudio.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}