<?php
namespace PortalAdmin\Controllers\PortalWeb\Contenido;

use PortalAdmin\Support\View;

use PortalAdmin\Repositories\PortalWeb\Contenido\BolsaLaboralRepository;

class BolsaLaboralController
{
    private BolsaLaboralRepository $repository;

    public function __construct() {
        $this->repository = new BolsaLaboralRepository();
    }

    public function index() {
        require_once PROJECT_ROOT . '/api/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';
        if (!function_exists('requireLogin')) die("Error: auth.php no cargado");
        requireLogin('/login_admin.php');
        // Sin bolsa_laboral:view no se carga ni se envía ningún dato de la bolsa.
        requirePermission('bolsa_laboral', 'view');

        $canViewOferta = hasPermission('bolsa_laboral', 'view');
        $canCreateOferta = hasPermission('bolsa_laboral', 'create');
        $canEditOferta = hasPermission('bolsa_laboral', 'edit');
        $canDeleteOferta = hasPermission('bolsa_laboral', 'delete');
        $canExportOferta = hasPermission('bolsa_laboral', 'export');

        $flash = $_SESSION['flash_bolsa'] ?? null;
        unset($_SESSION['flash_bolsa']);

        $tiposPermitidos = ['Tiempo Completo', 'Medio Tiempo', 'Prácticas', 'Freelance', 'Temporal'];
        $estadosPermitidos = ['Activa', 'Inactiva', 'Cerrada'];

        $busqueda = trim($_GET['q'] ?? '');
        $filtroEstado = in_array(trim($_GET['estado'] ?? ''), $estadosPermitidos, true) ? trim($_GET['estado']) : '';
        $filtroTipo = in_array(trim($_GET['tipo'] ?? ''), $tiposPermitidos, true) ? trim($_GET['tipo']) : '';

        // Exportación CSV
        if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
            if (!$canExportOferta) {
                http_response_code(403);
                die('No tienes permiso para exportar.');
            }
            $this->exportarCsv($busqueda, $filtroTipo, $filtroEstado);
            exit;
        }

        $paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 6;
        $totalFiltrado = $this->repository->contarOfertas($busqueda, $filtroTipo, $filtroEstado);
        $totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
        $paginaActual = min($paginaActual, $totalPaginas);
        $offset = ($paginaActual - 1) * $porPagina;

        $estadisticas = $this->repository->obtenerEstadisticas();
        $rawOfertas = $this->repository->obtenerOfertas($busqueda, $filtroTipo, $filtroEstado, $porPagina, $offset);

        $ofertas = [];
        foreach ($rawOfertas as $row) {
            $row['id'] = (int) $row['id'];
            $row['destacado'] = (int) $row['destacado'];
            $row['estado_num'] = (int) $row['estado_num'];
            $row['empresa'] = $row['tipo'];
            $row['sector'] = '';
            $row['categoria'] = '';
            $row['jornada'] = $row['tipo'];
            $row['requisitos'] = [];
            $row['habilidades'] = [];
            $ofertas[] = $row;
        }

        $queryExportar = $_GET;
        $queryExportar['exportar'] = 'csv';
        unset($queryExportar['pagina']);
        $urlExportar = '?' . http_build_query($queryExportar);

        $pageTitle = 'Bolsa laboral';
        $currentSection = 'contenido';
        $currentSubsection = 'bolsa_laboral';

        $vista = VIEWS_PATH . '/portalWeb/contenido/bolsa_laboral.php';
        View::render($vista, get_defined_vars());
    }

    private function exportarCsv($busqueda, $filtroTipo, $filtroEstado) {
        $ofertas = $this->repository->obtenerOfertas($busqueda, $filtroTipo, $filtroEstado);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="oportunidad_laboral_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Nombre', 'Descripción', 'Ubicación', 'Tipo', 'Imagen', 'Archivo PDF', 'Enlace', 'Destacado', 'Estado', 'Fecha publicación', 'Fecha finalización']);

        foreach ($ofertas as $fila) {
            fputcsv($out, [
                $fila['id'], $fila['titulo'], $fila['descripcion'], $fila['ubicacion'], $fila['tipo'],
                $fila['imagen'], $fila['archivo_pdf'], $fila['url_oficial'],
                (int) $fila['destacado'] === 1 ? 'Sí' : 'No', $fila['estado'],
                $fila['fecha_publicacion'], $fila['fecha_finalizacion'],
            ]);
        }
        fclose($out);
    }
}