<?php
/**
 * PROPOSITO: Puente entre HTTP y el mantenimiento «Parámetros económicos» (Pagos > Administrar).
 * Aplica el filtro de seguridad (Middleware) según la acción, delega en el Service y responde la Vista (index) o JSON.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Pagos\Administrar\ParametroEconomicoRepository;
use PortalIntranet\Services\Pagos\Administrar\ParametroEconomicoService;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class ParametroEconomicoController
{
    use RespondeJson;

    private const MODULO = 'parametros_economicos';

    private ParametroEconomicoService $service;

    public function __construct()
    {
        $this->service = new ParametroEconomicoService(new ParametroEconomicoRepository());
    }

    /** GET /parametros_economicos -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canCreate = hasPermission(self::MODULO, 'create');
        $canEdit = hasPermission(self::MODULO, 'edit');

        $pageTitle = 'Parámetros económicos';
        $currentSection = 'Pagos';
        $currentSubsection = self::MODULO;
        $parametroRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/pagos/administrar/parametros_economicos.php', get_defined_vars());
    }

    /** GET /parametros_economicos/listar */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->listar()]);
    }

    /** POST /parametros_economicos/crear */
    public function crear(): void
    {
        Auth::json(self::MODULO, 'create');

        $this->ejecutar(function (): array {
            $this->service->crear(Json::cuerpo());

            return ['msg' => 'Parámetros registrados correctamente'];
        });
    }

    /** POST /parametros_economicos/editar */
    public function editar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $this->service->editar(Json::cuerpo());

            return ['msg' => 'Parámetros actualizados correctamente'];
        });
    }
}
