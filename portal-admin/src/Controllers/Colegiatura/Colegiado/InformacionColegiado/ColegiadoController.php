<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalAdmin\Support\View;

class ColegiadoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiados', 'view'); // O el permiso equivalente configurado

        // 2. Permisos Granulares
        $canCreateColegiado = hasPermission('colegiados', 'create');
        $canEliminarColegiado = hasPermission('colegiados', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Datos del colegiado';
        $currentSection = 'colegiado';
        $currentSubsection = 'datos_generales';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/datos_generales.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}