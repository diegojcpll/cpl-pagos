<?php
/**
 * PROPOSITO: Puente entre HTTP y las Cuotas extraordinarias (Pagos > Colegiado): lista las ya generadas y genera una nueva para
 * todos los colegiados que cotizan, con el acuerdo de la Asamblea. Sin SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\CuotaExtraordinariaRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;
use PortalIntranet\Services\Pagos\Colegiado\CuotaExtraordinariaService;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class CuotaExtraordinariaController
{
    use RespondeJson;

    private const MODULO = 'cuotas_extraordinarias';

    private CuotaExtraordinariaService $service;

    public function __construct()
    {
        require_once PROJECT_ROOT . '/core/db.php';

        $pdo = \DB::connect();
        $this->service = new CuotaExtraordinariaService(
            new CuotaExtraordinariaRepository(),
            new CuotaAnualRepository($pdo),
            new CatalogoRepository($pdo),
            new BitacoraRepository($pdo)
        );
    }

    /** GET /cuotas_extraordinarias -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canCreate = hasPermission(self::MODULO, 'create');
        $canEdit = hasPermission(self::MODULO, 'edit');
        $canDelete = hasPermission(self::MODULO, 'delete');

        $pageTitle = 'Cuotas extraordinarias';
        $currentSection = 'Pagos';
        $currentSubsection = self::MODULO;
        $cuotaRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/pagos/colegiado/cuotas_extraordinarias.php', get_defined_vars());
    }

    /** GET /cuotas_extraordinarias/listar */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(function (): array {
            $r = $this->service->listar();

            return ['msg' => '', 'data' => $r['data'], 'cotizan' => $r['cotizan']];
        });
    }

    /** POST /cuotas_extraordinarias/crear */
    public function crear(): void
    {
        Auth::json(self::MODULO, 'create');

        $this->ejecutar(function (): array {
            $usuario = function_exists('userFullName') ? userFullName() : '';
            $r = $this->service->crear(Json::cuerpo(), (int) (currentUser()['id'] ?? 0) ?: null, $usuario !== '' ? $usuario : null);

            return ['msg' => "Cuota extraordinaria generada: {$r['generadas']} colegiado(s), S/ " . number_format($r['total'], 2), 'data' => $r];
        });
    }

    /** GET /cuotas_extraordinarias/detalle?id= -- datos de la cuota y la deuda de cada colegiado. */
    public function detalle(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->detalle((int) ($_GET['id'] ?? 0))]);
    }

    /** POST /cuotas_extraordinarias/editar */
    public function editar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $in = Json::cuerpo();
            $this->service->editar((int) ($in['id'] ?? 0), $in, (int) (currentUser()['id'] ?? 0) ?: null);

            return ['msg' => 'Cuota extraordinaria actualizada correctamente.'];
        });
    }

    /** POST /cuotas_extraordinarias/estado -- activa o desactiva el cobro de la cuota. */
    public function estado(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $in = Json::cuerpo();
            $r = $this->service->cambiarEstado((int) ($in['id'] ?? 0), (int) (currentUser()['id'] ?? 0) ?: null);

            return ['msg' => $r['activa']
                ? "Cuota activada: se generaron {$r['afectadas']} deuda(s) de nuevo."
                : "Cuota desactivada: se suspendió el cobro de {$r['afectadas']} deuda(s) pendiente(s).", 'data' => $r];
        });
    }

    /** POST /cuotas_extraordinarias/eliminar */
    public function eliminar(): void
    {
        Auth::json(self::MODULO, 'delete');

        $this->ejecutar(function (): array {
            $in = Json::cuerpo();
            $borradas = $this->service->eliminar((int) ($in['id'] ?? 0), (string) ($in['motivo'] ?? ''), (int) (currentUser()['id'] ?? 0) ?: null);

            return ['msg' => "Cuota extraordinaria eliminada junto con {$borradas} deuda(s)."];
        });
    }
}
