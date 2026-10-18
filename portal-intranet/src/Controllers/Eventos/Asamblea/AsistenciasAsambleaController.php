<?php
/**
 * PROPOSITO: Puente entre HTTP y las Asistencias de asamblea.
 * Aplica el filtro de seguridad (Middleware) según la acción, delega en el
 * Service y responde la Vista (index) o JSON. Sin SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Asamblea;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Services\Eventos\Asamblea\AsistenciaAsambleaService;
use PortalIntranet\Support\Ids;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;

final class AsistenciasAsambleaController
{
    use RespondeJson;

    private const MODULO = 'asistencias_asamblea';

    private AsistenciaAsambleaService $service;

    public function __construct()
    {
        $this->service = new AsistenciaAsambleaService();
    }

    /** GET /asistencias_asamblea -- pantalla (?asam_id=N preselecciona una asamblea). */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canGenerar = hasPermission(self::MODULO, 'generate');
        $canMarcar = hasPermission(self::MODULO, 'mark');
        $canEditAsis = hasPermission(self::MODULO, 'edit');
        $canCerrar = hasPermission(self::MODULO, 'close');
        $canDeleteAsis = hasPermission(self::MODULO, 'delete');

        $preAsamId = max(0, (int) ($_GET['asam_id'] ?? 0));

        $pageTitle = 'Asistencias de Asamblea';
        $currentSection = 'eventos';
        $currentSubsection = 'asistencias_asamblea';

        $asistenciaRutas = [
            'base' => INTRANET_BASE . '/asistencias_asamblea',
        ];

        View::render(VIEWS_PATH . '/eventos/asamblea/asistencias_asamblea.php', get_defined_vars());
    }

    /** GET /asistencias_asamblea/asambleas -- opciones del selector. */
    public function asambleas(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->asambleas()]);
    }

    /** GET /asistencias_asamblea/listar?asam_id=N */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        $condicion = strtoupper(trim((string) ($_GET['condicion'] ?? '')));
        $multa = $_GET['multa'] ?? '';

        $this->ejecutar(fn (): array => ['msg' => ''] + $this->service->padron((int) ($_GET['asam_id'] ?? 0), [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
            'condicion' => in_array($condicion, ['A', 'F', 'J', 'T', 'TJ'], true) ? $condicion : null,
            'multa' => in_array($multa, ['0', '1'], true) ? (int) $multa : null,
        ]));
    }

    /** POST /asistencias_asamblea/generar */
    public function generar(): void
    {
        Auth::json(self::MODULO, 'generate');

        $this->ejecutar(fn (): array => [
            'msg' => $this->service->generar((int) (Json::cuerpo()['asam_id'] ?? 0)),
        ]);
    }

    /** POST /asistencias_asamblea/marcar */
    public function marcar(): void
    {
        Auth::json(self::MODULO, 'mark');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();
            $condicion = (string) ($datos['condicion'] ?? '');

            return [
                'msg' => $this->service->marcar(
                    (int) ($datos['asis_id'] ?? 0),
                    $condicion,
                    $datos['justificacion'] ?? null,
                    $this->trabajadorActual(),
                    filter_var($datos['forzar'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ),
                'condicion' => strtoupper(trim($condicion)),
            ];
        });
    }

    /** POST /asistencias_asamblea/marcar_todos */
    public function marcarTodos(): void
    {
        Auth::json(self::MODULO, 'mark');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();

            return ['msg' => $this->service->marcarTodos(
                (int) ($datos['asam_id'] ?? 0),
                $this->trabajadorActual(),
                Ids::desde($datos['ids'] ?? null, 2000)
            )];
        });
    }

    /** POST /asistencias_asamblea/reiniciar */
    public function reiniciar(): void
    {
        Auth::json(self::MODULO, 'mark');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();

            return ['msg' => $this->service->reiniciar(
                (int) ($datos['asam_id'] ?? 0),
                Ids::desde($datos['ids'] ?? null, 2000)
            )];
        });
    }

    /** POST /asistencias_asamblea/guardar -- justificación / condición de una fila. */
    public function guardar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();

            return ['msg' => $this->service->guardarRevision(
                (int) ($datos['asis_id'] ?? 0),
                (string) ($datos['condicion'] ?? ''),
                $datos['justificacion'] ?? null,
                $this->trabajadorActual()
            )];
        });
    }

    /** POST /asistencias_asamblea/verificar_pago */
    public function verificarPago(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();
            $decision = strtolower(trim((string) ($datos['decision'] ?? '')));

            return [
                'msg' => $this->service->verificarPago((int) ($datos['asis_id'] ?? 0), $decision),
                'decision' => $decision,
            ];
        });
    }

    /** POST /asistencias_asamblea/cerrar -- cierra y genera las multas. */
    public function cerrar(): void
    {
        Auth::json(self::MODULO, 'close');

        $this->ejecutar(fn (): array => $this->service->cerrar((int) (Json::cuerpo()['asam_id'] ?? 0)));
    }

    /** POST /asistencias_asamblea/eliminar -- quita una fila del padrón. */
    public function eliminar(): void
    {
        Auth::json(self::MODULO, 'delete');

        $this->ejecutar(fn (): array => [
            'msg' => $this->service->eliminarFila((int) (Json::cuerpo()['asis_id'] ?? 0)),
        ]);
    }

    private function trabajadorActual(): ?int
    {
        return $this->service->trabajadorActual((int) (currentUser()['id'] ?? 0));
    }
}
