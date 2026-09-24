<?php
namespace PortalAdmin\Controllers\Colegiatura;

use PortalAdmin\Support\View;

use PortalAdmin\Repositories\Colegiatura\DashboardRepository;
use Throwable;
use PDO;

class DashboardController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiatura_dashboard', 'view');

        // 2. Configuración de la página
        $pageTitle = 'Dashboard';
        $currentSection = 'colegiatura_dashboard';
        $currentSubsection = 'colegiatura_dashboard';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $pdo = \DB::connect();
        $repository = new DashboardRepository($pdo);

        // 3. Extracción de métricas y datos
        try {
            $totalColegiados = $repository->getTotalColegiados();
            $totalHabilitados = $repository->getTotalHabilitados();
            $postulantesPendientes = $repository->getPostulantesPendientesCount();
            $sancionesVigentes = $repository->getSancionesVigentesCount();
        } catch (Throwable $error) {
            error_log('Error al calcular métricas del dashboard de colegiatura: ' . $error->getMessage());
            $totalColegiados = 0;
            $totalHabilitados = 0;
            $postulantesPendientes = 0;
            $sancionesVigentes = 0;
        }

        $pctHabilitados = $totalColegiados > 0
            ? (int) round(($totalHabilitados / $totalColegiados) * 100)
            : 0;

        $metricas = [
            [
                'titulo' => 'Colegiados registrados',
                'valor' => $totalColegiados,
                'icono' => 'fa-solid fa-address-card',
                'variant' => 'gray',
            ],
            [
                'titulo' => 'Habilitados',
                'valor' => $totalHabilitados,
                'icono' => 'fa-solid fa-user-check',
                'variant' => 'green',
                'nota' => $pctHabilitados . '% del total',
            ],
            [
                'titulo' => 'Postulantes por incorporar',
                'valor' => $postulantesPendientes,
                'icono' => 'fa-solid fa-user-plus',
                'variant' => 'yellow',
            ],
            [
                'titulo' => 'Sanciones vigentes',
                'valor' => $sancionesVigentes,
                'icono' => 'fa-solid fa-gavel',
                'variant' => 'cyan',
            ],
        ];

        // Gráficos
        $porCategoria = ['labels' => [], 'valores' => []];
        try {
            foreach ($repository->getPorCategoria() as $fila) {
                $porCategoria['labels'][] = $fila['cat_nombre'];
                $porCategoria['valores'][] = (int) $fila['total'];
            }
        } catch (Throwable $error) {
            error_log('Error al consultar colegiados por categoría: ' . $error->getMessage());
        }

        $porEstadoHabilitacion = ['labels' => [], 'valores' => []];
        try {
            foreach ($repository->getPorEstadoHabilitacion() as $fila) {
                $porEstadoHabilitacion['labels'][] = $fila['esthab_nombre'];
                $porEstadoHabilitacion['valores'][] = (int) $fila['total'];
            }
        } catch (Throwable $error) {
            error_log('Error al consultar colegiados por estado de habilitación: ' . $error->getMessage());
        }

        $incorporacionesPorMes = [];
        try {
            $incorporacionesPorMes = $repository->getIncorporacionesUltimosMeses();
        } catch (Throwable $error) {
            error_log('Error al consultar incorporaciones por mes: ' . $error->getMessage());
        }

        $mesesLabelsColegiatura = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $tendenciaIncorporaciones = ['labels' => [], 'valores' => []];

        for ($i = 5; $i >= 0; $i--) {
            $marca = date('Y-m', strtotime("-{$i} months"));
            $tendenciaIncorporaciones['labels'][] = $mesesLabelsColegiatura[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
            $tendenciaIncorporaciones['valores'][] = (int) ($incorporacionesPorMes[$marca] ?? 0);
        }

        $ultimosColegiados = [];
        try {
            $ultimosColegiados = $repository->getUltimosColegiados(7);
        } catch (Throwable $error) {
            error_log('Error al consultar los últimos colegiados incorporados: ' . $error->getMessage());
        }

        $postulantesRecientes = [];
        try {
            $postulantesRecientes = $repository->getPostulantesRecientes(5);
        } catch (Throwable $error) {
            error_log('Error al consultar postulantes pendientes: ' . $error->getMessage());
        }

        $accionesRapidas = [
            [
                'titulo' => 'Incorporar colegiados',
                'href' => BASE_PATH . '/portal-admin/incorporar_colegiados',
                'icono' => 'fa-solid fa-user-plus',
            ],
            [
                'titulo' => 'Sanciones',
                'href' => BASE_PATH . '/portal-admin/sanciones',
                'icono' => 'fa-solid fa-gavel',
            ],
            [
                'titulo' => 'Establecer requisitos',
                'href' => BASE_PATH . '/portal-admin/establecer_requisitos',
                'icono' => 'fa-solid fa-square-check',
            ],
            [
                'titulo' => 'Generar constancias',
                'href' => BASE_PATH . '/portal-admin/generar_constancias',
                'icono' => 'fa-solid fa-file-invoice',
            ],
        ];

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/dashboard.php';
        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}