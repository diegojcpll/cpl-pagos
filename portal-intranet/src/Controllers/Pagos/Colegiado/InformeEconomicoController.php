<?php
/**
 * PROPOSITO: Puente entre HTTP y el Informe económico (Pagos > Colegiado). De solo lectura: aplica el filtro de seguridad,
 * delega en el Service y responde la Vista (index) o JSON.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Pagos\Colegiado\InformeEconomicoRepository;
use PortalIntranet\Services\Pagos\Colegiado\InformeEconomicoService;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class InformeEconomicoController
{
    use RespondeJson;

    private const MODULO = 'informe_economico';

    private InformeEconomicoService $service;

    public function __construct()
    {
        $this->service = new InformeEconomicoService(new InformeEconomicoRepository());
    }

    /** GET /informe_economico -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $pageTitle = 'Informe económico';
        $currentSection = 'Pagos';
        $currentSubsection = self::MODULO;
        $informeRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/pagos/colegiado/informe_economico.php', get_defined_vars());
    }

    /** GET /informe_economico/datos?anio=2026&periodo=anio|s1|s2 */
    public function datos(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => [
            'msg' => '',
            'data' => $this->service->informe((int) ($_GET['anio'] ?? date('Y')), (string) ($_GET['periodo'] ?? 'anio')),
        ]);
    }
}
