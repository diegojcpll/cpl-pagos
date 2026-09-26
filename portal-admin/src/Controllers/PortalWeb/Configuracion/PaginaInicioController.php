<?php

namespace PortalAdmin\Controllers\PortalWeb\Configuracion;

use App\PortalWeb\Repositories\PaginaInicioRepository;
use App\PortalWeb\Services\PaginaInicioService;
use PortalAdmin\Support\View;

/**
 * Página de inicio del portal: secciones visibles y sus ítems
 * seleccionados (banners, popup, accesos rápidos, reconocimientos,
 * convenios). Migrado desde
 * portal-admin/estructura/pagina_inicio.php + guardar_home_config.php.
 *
 * Único endpoint de escritura ('guardar'), a diferencia del resto de
 * módulos migrados que exponen varias acciones -- refleja que el
 * archivo original también era una sola API sin parámetro 'action'.
 */
class PaginaInicioController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/api/auth.php';

        requireLogin('/login_admin.php');
        requirePermission('pagina_inicio', 'view');

        $canEditHome = hasPermission('pagina_inicio', 'edit');
        $canDeleteHome = hasPermission('pagina_inicio', 'delete');

        $pageTitle = 'Página de Inicio';
        $currentSection = 'estructura';
        $currentSubsection = 'pagina_inicio';

        require_once PROJECT_ROOT . '/core/db.php';
        require_once PROJECT_ROOT . '/app/autoload.php';

        $servicio = new PaginaInicioService(new PaginaInicioRepository(\DB::connect()));
        extract($servicio->obtenerParaVista());

        $vista = VIEWS_PATH . '/portalWeb/configuracion/pagina_inicio.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * POST /api/portalweb/configuracion/pagina_inicio -- guardar (JSON
     * puro, cuerpo leído de php://input). Migrado desde
     * estructura/guardar_home_config.php.
     */
    public function guardar(): void
    {
        require_once PROJECT_ROOT . '/api/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';
        require_once PROJECT_ROOT . '/app/autoload.php';

        header('Content-Type: application/json');

        requireApiPermission([['mod' => 'pagina_inicio', 'perm' => 'edit']], true);

        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'No se recibieron datos válidos']);
            return;
        }

        try {
            $servicio = new PaginaInicioService(new PaginaInicioRepository(\DB::connect()));
            $servicio->guardar($data);
            echo json_encode(['success' => true]);
        } catch (\Throwable $error) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $error->getMessage()]);
        }
    }
}
