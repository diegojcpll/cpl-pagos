<?php
namespace PortalIntranet\Controllers\PortalWeb;

use PortalIntranet\Support\View;

use PortalIntranet\Repositories\PortalWeb\DashboardRepository;

class DashboardController
{
    private DashboardRepository $repository;

    public function __construct()
    {
        $this->repository = new DashboardRepository();
    }

    public function index()
    {
        requireLogin('/login_admin.php');
        requirePermission('dashboard', 'view');

        // 1. Obtener datos crudos de la base de datos a través del repositorio
        $metricasDB = $this->repository->obtenerMetricasGlobales();
        $publicaciones = $this->repository->obtenerPublicacionesRecientes();
        $programados = $this->repository->obtenerProgramadosRecientes();
        $status_counts = $this->repository->obtenerConteoPorEstado();

        // 2. Lógica de presentación y configuración de la vista
        $pageTitle = 'Dashboard';
        $currentSection = 'dashboard';
        $currentSubsection = 'dashboard';
        $moduleIcon = 'fa-gauge'; // Ajusta el icono según tu configuración base

        // Formatear métricas para la vista
        $metricas = [
            ['titulo' => 'Total publicaciones', 'valor' => $metricasDB['publicaciones'], 'icono' => 'fa-regular fa-file-lines', 'variant' => 'gray'],
            ['titulo' => 'Archivos multimedia', 'valor' => $metricasDB['multimedia'], 'icono' => 'fa-regular fa-image', 'variant' => 'green'],
            ['titulo' => 'Documentos', 'valor' => $metricasDB['documentos'], 'icono' => 'fa-regular fa-folder-open', 'variant' => 'yellow'],
            ['titulo' => 'Publicaciones este mes', 'valor' => $metricasDB['mes'], 'icono' => 'fa-regular fa-calendar', 'variant' => 'cyan'],
        ];

        $total_publicaciones = array_sum($status_counts);

        // Exponemos las funciones auxiliares para que la vista las use
        $funciones = $this->obtenerFuncionesAuxiliares();

        // 3. Cargar la vista tonta (pasando las variables para que las renderice)
        $vista = VIEWS_PATH . '/portalWeb/dashboard.php';

        if (!file_exists($vista)) {
            die("Error crítico: Vista no encontrada en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    private function obtenerFuncionesAuxiliares(): array
    {
        return [
            'tiempoTranscurrido' => function($fecha) {
                $diff = time() - strtotime($fecha);
                if ($diff < 60) return "Hace segundos";
                if ($diff < 3600) return "Hace " . floor($diff / 60) . " min";
                if ($diff < 86400) return "Hace " . floor($diff / 3600) . " horas";
                return "Hace " . floor($diff / 86400) . " días";
            }
        ];
    }
}