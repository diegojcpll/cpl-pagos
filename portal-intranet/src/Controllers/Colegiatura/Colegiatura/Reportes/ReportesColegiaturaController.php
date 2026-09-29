<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Reportes;

use PortalIntranet\Support\View;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Reportes\ReporteColegiaturaRepository;
use PDO;

class ReportesColegiaturaController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('reportes_colegiatura', 'view');

        // 2. Variables de configuración de la página
        $pageTitle = 'Reportes';
        $currentSection = 'colegiatura';
        $currentSubsection = 'reportes_colegiatura';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 3. Obtención de datos mediante el Repositorio
        $pdo = \DB::connect();

        $repository = new ReporteColegiaturaRepository($pdo);

        $totalReq = $repository->getTotalRequisitos();
        $cumplidos = $repository->getCumplidosCount();
        $pendientes = $totalReq - $cumplidos;

        $porRequisitoRaw = $repository->getPorRequisito();
        $porRequisito = [];
        foreach ($porRequisitoRaw as $fila) {
            $porRequisito[] = [
                e($fila['req_nombre_web'] ?? 'Sin requisito'),
                '<span class="status-badge status-badge--active">' . (int) $fila['cumplidos'] . '</span>',
                '<span class="status-badge status-badge--inactive">' . (int) $fila['pendientes'] . '</span>',
            ];
        }

        $porAnioRaw = $repository->getPorAnio();
        $porAnio = [];
        foreach ($porAnioRaw as $fila) {
            $porAnio[] = [e((string) $fila['anio']), '<strong>' . (int) $fila['total'] . '</strong>'];
        }

        // 4. Configuración del arreglo de reporte esperado por admin_reporte.php
        $config = [
            'breadcrumbArea' => 'Colegiatura',
            'breadcrumbLabel' => 'Reportes',
            'titulo' => 'Reportes de colegiatura',
            'subtitulo' => 'Cumplimiento de requisitos e incorporaciones por año.',
            'stats' => [
                ['icon' => 'fa-solid fa-list-check', 'label' => 'Requisitos asignados', 'num' => $totalReq, 'variant' => 'gray'],
                ['icon' => 'fa-solid fa-check', 'label' => 'Cumplidos', 'num' => $cumplidos, 'variant' => 'green'],
                ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'Pendientes', 'num' => $pendientes, 'variant' => 'yellow'],
            ],
            'secciones' => [
                [
                    'titulo' => 'Cumplimiento por requisito',
                    'icono' => 'fa-solid fa-clipboard-check',
                    'headers' => ['Requisito', 'Cumplidos', 'Pendientes'],
                    'filas' => $porRequisito,
                ],
                [
                    'titulo' => 'Colegiados incorporados por año',
                    'icono' => 'fa-solid fa-calendar',
                    'headers' => ['Año', 'Total'],
                    'filas' => $porAnio,
                ],
            ],
        ];

        // 5. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/Reportes/reportes_colegiatura.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}