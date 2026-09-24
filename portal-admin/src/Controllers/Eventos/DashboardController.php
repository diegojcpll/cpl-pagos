<?php
namespace PortalAdmin\Controllers\Eventos;

use PortalAdmin\Support\View;

use PortalAdmin\Repositories\Eventos\DashboardRepository;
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
        requirePermission('eventos_dashboard', 'view');

        // 2. Configuración de la página
        $pageTitle = 'Dashboard';
        $currentSection = 'eventos_dashboard';
        $currentSubsection = 'eventos_dashboard';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $pdo = \DB::connect();
        $repository = new DashboardRepository($pdo);

        // 3. Métricas principales
        try {
            $totalEventos = $repository->getTotalEventos();
            $eventosActivos = $repository->getEventosActivos();
            $totalInscripciones = $repository->getTotalInscripciones();
            $totalConvocatorias = $repository->getTotalConvocatorias();
        } catch (Throwable $error) {
            error_log('Error al calcular métricas del dashboard de eventos: ' . $error->getMessage());
            $totalEventos = 0;
            $eventosActivos = 0;
            $totalInscripciones = 0;
            $totalConvocatorias = 0;
        }

        $metricas = [
            [
                'titulo' => 'Cursos y eventos',
                'valor' => $totalEventos,
                'icono' => 'fa-solid fa-calendar-days',
                'variant' => 'gray',
            ],
            [
                'titulo' => 'Eventos activos',
                'valor' => $eventosActivos,
                'icono' => 'fa-solid fa-calendar-check',
                'variant' => 'green',
            ],
            [
                'titulo' => 'Inscripciones totales',
                'valor' => $totalInscripciones,
                'icono' => 'fa-solid fa-user-plus',
                'variant' => 'yellow',
            ],
            [
                'titulo' => 'Convocatorias a asamblea',
                'valor' => $totalConvocatorias,
                'icono' => 'fa-solid fa-bullhorn',
                'variant' => 'cyan',
            ],
        ];

        // Gráfico 1: Eventos por tipo
        $porTipo = ['labels' => [], 'valores' => []];
        try {
            foreach ($repository->getEventosPorTipo() as $fila) {
                $porTipo['labels'][] = $fila['tipo'];
                $porTipo['valores'][] = (int) $fila['total'];
            }
        } catch (Throwable $error) {
            error_log('Error al consultar eventos por tipo: ' . $error->getMessage());
        }

        // Gráfico 2: Top eventos
        $topEventos = ['labels' => [], 'valores' => []];
        try {
            foreach ($repository->getTopEventosInscripciones(8) as $fila) {
                $nombre = (string) $fila['ce_nombre'];
                $topEventos['labels'][] = mb_strlen($nombre) > 28 ? mb_substr($nombre, 0, 27) . '…' : $nombre;
                $topEventos['valores'][] = (int) $fila['total'];
            }
        } catch (Throwable $error) {
            error_log('Error al consultar el top de eventos por inscripciones: ' . $error->getMessage());
        }

        // Gráfico 3: Tendencia de inscripciones por mes
        $totalesPorMes = [];
        try {
            $totalesPorMes = $repository->getInscripcionesUltimosMeses();
        } catch (Throwable $error) {
            error_log('Error al consultar inscripciones por mes: ' . $error->getMessage());
        }

        $mesesLabels = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $tendenciaInscripciones = ['labels' => [], 'valores' => []];

        for ($i = 5; $i >= 0; $i--) {
            $marca = date('Y-m', strtotime("-{$i} months"));
            $tendenciaInscripciones['labels'][] = $mesesLabels[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
            $tendenciaInscripciones['valores'][] = (int) ($totalesPorMes[$marca] ?? 0);
        }

        // Próximos eventos
        $proximosEventos = [];
        try {
            $proximosEventos = $repository->getProximosEventos(5);
        } catch (Throwable $error) {
            error_log('Error al consultar los próximos eventos: ' . $error->getMessage());
        }

        $accionesRapidas = [
            [
                'titulo' => 'Gestionar eventos',
                'href' => BASE_PATH . '/portal-admin/curso_evento',
                'icono' => 'fa-solid fa-calendar-check',
            ],
            [
                'titulo' => 'Inscripción',
                'href' => BASE_PATH . '/portal-admin/inscripcion',
                'icono' => 'fa-solid fa-user-plus',
            ],
            [
                'titulo' => 'Convocatoria',
                'href' => BASE_PATH . '/portal-admin/convocatoria_asamblea',
                'icono' => 'fa-solid fa-bullhorn',
            ],
            [
                'titulo' => 'Asistencias',
                'href' => BASE_PATH . '/portal-admin/asistencias_asamblea',
                'icono' => 'fa-solid fa-clipboard-check',
            ],
        ];

        // 4. Renderizado de vista
        $vista = VIEWS_PATH . '/eventos/dashboard.php';
        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}