<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Reportes;

use PortalIntranet\Support\View;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Reportes\ReporteRepository;
use PDO;

class ReporteController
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
        requirePermission('reportes_colegiado', 'view');

        // 2. Variables de configuración de la página
        $pageTitle = 'Reportes';
        $currentSection = 'colegiado';
        $currentSubsection = 'reportes_colegiado';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 3. Obtención de datos mediante el Repositorio
        $pdo = \DB::connect();

        $repository = new ReporteRepository($pdo);

        $totalColegiados = $repository->getTotalColegiados();

        $idHabilitado = $repository->getIdHabilitado();
        $habilitados = 0;
        if ($idHabilitado !== false) {
            $habilitados = $repository->getHabilitadosCount((int) $idHabilitado);
        }
        $noHabilitados = $totalColegiados - $habilitados;

        $porCategoriaRaw = $repository->getPorCategoria();
        $porCategoria = [];
        foreach ($porCategoriaRaw as $fila) {
            $porCategoria[] = [e($fila['cat_nombre'] ?? 'Sin categoría'), '<strong>' . (int) $fila['total'] . '</strong>'];
        }

        $porGradoRaw = $repository->getPorGrado();
        $porGrado = [];
        foreach ($porGradoRaw as $fila) {
            $porGrado[] = [e($fila['ga_nombre'] ?? 'Sin grado académico'), '<strong>' . (int) $fila['total'] . '</strong>'];
        }

        // 4. Configuración del arreglo de reporte esperado por admin_reporte.php
        $config = [
            'breadcrumbArea' => 'colegiado',
            'breadcrumbLabel' => 'Reportes',
            'titulo' => 'Reportes de colegiado',
            'subtitulo' => 'Resumen de los colegiados registrados en el sistema.',
            'stats' => [
                ['icon' => 'fa-solid fa-user-graduate', 'label' => 'Total colegiados', 'num' => $totalColegiados, 'variant' => 'gray'],
                ['icon' => 'fa-solid fa-check', 'label' => 'Habilitados', 'num' => $habilitados, 'variant' => 'green'],
                ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'No habilitados', 'num' => $noHabilitados, 'variant' => 'yellow'],
            ],
            'secciones' => [
                [
                    'titulo' => 'Colegiados por categoría',
                    'icono' => 'fa-solid fa-tags',
                    'headers' => ['Categoría', 'Total'],
                    'filas' => $porCategoria,
                ],
                [
                    'titulo' => 'Colegiados por grado académico',
                    'icono' => 'fa-solid fa-graduation-cap',
                    'headers' => ['Grado académico', 'Total'],
                    'filas' => $porGrado,
                ],
            ],
        ];

        // 5. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/reportes/reportes_colegiado.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}