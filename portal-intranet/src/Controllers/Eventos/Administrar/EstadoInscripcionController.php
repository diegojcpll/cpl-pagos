<?php
/**
 * PROPOSITO: Puente entre HTTP y el mantenimiento de «Estados de inscripción» (Eventos > Administrar).
 * Aplica el filtro de seguridad (Middleware) según la acción, delega en el Service y responde la Vista (index) o JSON.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Administrar;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Eventos\Administrar\EstadoInscripcionRepository;
use PortalIntranet\Services\Eventos\Administrar\EstadoInscripcionService;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class EstadoInscripcionController
{
    use RespondeJson;

    private const MODULO = 'estado_inscripcion';

    private EstadoInscripcionService $service;

    public function __construct()
    {
        require_once PROJECT_ROOT . '/core/db.php';

        $this->service = new EstadoInscripcionService(new EstadoInscripcionRepository(\DB::connect()));
    }

    /** GET /estado_inscripcion -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canEditEstado = hasPermission(self::MODULO, 'edit');
        $canChangeEstado = hasPermission(self::MODULO, 'change_status');

        $pageTitle = 'Estados de inscripción';
        $currentSection = 'eventos';
        $currentSubsection = self::MODULO;
        $estadoRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/eventos/administrar/estado_inscripcion.php', get_defined_vars());
    }

    /** GET /estado_inscripcion/listar */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->listar()]);
    }

    /** POST /estado_inscripcion/editar -- cambia el nombre. */
    public function editar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();
            $this->service->renombrar((string) ($datos['codigo'] ?? ''), (string) ($datos['nombre'] ?? ''));

            return ['msg' => 'Estado actualizado correctamente'];
        });
    }

    /** POST /estado_inscripcion/estado -- activa o desactiva. */
    public function estado(): void
    {
        Auth::json(self::MODULO, 'change_status');

        $this->ejecutar(function (): array {
            $activo = $this->service->alternarEstado((string) (Json::cuerpo()['codigo'] ?? ''));

            return ['msg' => $activo ? 'Estado activado' : 'Estado desactivado', 'activo' => $activo];
        });
    }
}
