<?php
/**
 * PROPOSITO: Puente entre HTTP y "Asignar permisos" (Portal web > Configuración).
 * Aplica el filtro de seguridad (Middleware), delega en el Service y responde
 * la Vista (index) o JSON. Sin SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\ActorPermisosDto;
use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Services\PortalWeb\Configuracion\PermisoService;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class PermisoController
{
    use RespondeJson;

    private const MODULO = 'gestion_permisos';

    private PermisoService $service;

    public function __construct()
    {
        $this->service = new PermisoService();
    }

    /** GET /permisos -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canEditPermisos = hasPermission(self::MODULO, 'edit');

        $pageTitle = 'Asignar permisos';
        $currentSection = 'sistema';
        $currentSubsection = 'gestion_permisos';

        $permisosRutas = ['base' => INTRANET_BASE . '/permisos'];

        View::render(VIEWS_PATH . '/portalWeb/configuracion/permisos.php', get_defined_vars());
    }

    /** GET /permisos/cargos */
    public function cargos(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->cargos()]);
    }

    /** GET /permisos/catalogo -- módulos, grupos, íconos y acciones. */
    public function catalogo(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->catalogo()]);
    }

    /** GET /permisos/contexto -- qué puede conceder/modificar el usuario actual. */
    public function contexto(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => [
            'msg' => '',
            'data' => $this->service->contexto(ActorPermisosDto::desdeSesion()),
        ]);
    }

    /** GET /permisos/asignados?cargo_id=N */
    public function asignados(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => [
            'msg' => '',
            'data' => $this->service->asignados((int) ($_GET['cargo_id'] ?? 0)),
        ]);
    }

    /** POST /permisos/guardar */
    public function guardar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $this->service->guardar(Json::cuerpo(), ActorPermisosDto::desdeSesion());

            return ['msg' => 'Permisos actualizados'];
        });
    }

    /**
     * GET /permisos/refrescar -- permisos de la sesión actual. Lo consulta
     * cada 30 s el monitor de permisos que carga todo el panel.
     */
    public function refrescar(): void
    {
        Auth::sesion();

        Json::enviar(['ok' => true, 'success' => true, 'data' => getUserPermissions()]);
    }
}
