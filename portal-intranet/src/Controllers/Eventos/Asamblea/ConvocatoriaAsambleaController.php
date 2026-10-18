<?php
/**
 * PROPOSITO: Puente entre HTTP y la Convocatoria de asambleas.
 * Aplica el filtro de seguridad (Middleware), delega en el Service y
 * responde la Vista (index) o JSON. Sin SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Asamblea;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Services\Eventos\Asamblea\ConvocatoriaAsambleaService;
use PortalIntranet\Support\Ids;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJsonPorFamilia;
use PortalIntranet\Support\View;

class ConvocatoriaAsambleaController
{
    use RespondeJsonPorFamilia;

    /** Módulo (permisos y ruta) y familia de la pantalla; la de ceremonias los redefine. */
    protected const MODULO = 'convocatoria_asamblea';
    protected const FAMILIA = 'asamblea';

    private ConvocatoriaAsambleaService $service;

    public function __construct()
    {
        $this->service = new ConvocatoriaAsambleaService(familia: static::FAMILIA);
    }

    /** GET /convocatoria_asamblea -- pantalla. */
    public function index(): void
    {
        Auth::pagina(static::MODULO, 'view');

        $canCreateAsamblea = hasPermission(static::MODULO, 'create');
        $canEditAsamblea = hasPermission(static::MODULO, 'edit');
        $canChangeEstadoAsamblea = hasPermission(static::MODULO, 'change_status');
        $canDeleteAsamblea = hasPermission(static::MODULO, 'delete');

        ['conceptos' => $conceptos, 'conceptoMonto' => $conceptoMonto] = $this->service->datosFormulario();

        $esCeremonia = static::FAMILIA === 'ceremonia';
        $pageTitle = $esCeremonia ? 'Ceremonias' : 'Asambleas';
        $currentSection = 'eventos';
        $currentSubsection = static::MODULO;

        // Endpoints que consume el JavaScript (todos pasan por el router)
        $asambleaRutas = [
            'base' => INTRANET_BASE . '/' . static::MODULO,
            'asistencias' => INTRANET_BASE . '/' . ($esCeremonia ? 'asistencias_ceremonia' : 'asistencias_asamblea'),
        ];

        View::render(VIEWS_PATH . '/eventos/asamblea/convocatoria_asamblea.php', get_defined_vars());
    }

    /** GET /convocatoria_asamblea/listar */
    public function listar(): void
    {
        Auth::json(static::MODULO, 'view');

        $this->ejecutar(fn (): array => [
            'msg' => '',
            'data' => $this->service->listar([
                'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
                'estado' => $this->opcion($_GET['estado'] ?? null, ['0', '1']) === null
                    ? null
                    : (int) $_GET['estado'],
                'tipo' => $this->opcion($_GET['tipo'] ?? null, ['O', 'E', 'C']),
                'registro' => $this->opcion($_GET['registro'] ?? null, ['C', 'E', 'R', 'A']),
            ]),
        ]);
    }

    /** POST /convocatoria_asamblea/crear */
    public function crear(): void
    {
        Auth::json(static::MODULO, 'create');

        $this->ejecutar(fn (): array => [
            'msg' => 'Asamblea creada correctamente',
            'id' => $this->service->crear(Json::cuerpo()),
        ]);
    }

    /** POST /convocatoria_asamblea/editar */
    public function editar(): void
    {
        Auth::json(static::MODULO, 'edit');

        $this->ejecutar(function (): array {
            $this->service->editar(Json::cuerpo());

            return ['msg' => 'Asamblea actualizada correctamente'];
        });
    }

    /** POST /convocatoria_asamblea/estado -- activar / desactivar una. */
    public function estado(): void
    {
        Auth::json(static::MODULO, 'change_status');

        $this->ejecutar(fn (): array => [
            'msg' => 'Estado actualizado',
            'estado' => $this->service->alternarEstado((int) (Json::cuerpo()['asam_id'] ?? 0)),
        ]);
    }

    /** POST /convocatoria_asamblea/estado_multiple */
    public function estadoMultiple(): void
    {
        Auth::json(static::MODULO, 'change_status');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();
            $total = $this->service->cambiarEstadoVarias(Ids::desde($datos['ids'] ?? null), $datos['estado'] ?? null);

            return ['msg' => $total . ' asambleas actualizadas'];
        });
    }

    /** POST /convocatoria_asamblea/eliminar */
    public function eliminar(): void
    {
        Auth::json(static::MODULO, 'delete');

        $this->ejecutar(function (): array {
            $this->service->eliminar((int) (Json::cuerpo()['asam_id'] ?? 0));

            return ['msg' => 'Asamblea eliminada correctamente'];
        });
    }

    /** POST /convocatoria_asamblea/eliminar_multiple */
    public function eliminarMultiple(): void
    {
        Auth::json(static::MODULO, 'delete');

        $this->ejecutar(fn (): array => [
            'msg' => $this->service->eliminarVarias(Ids::desde(Json::cuerpo()['ids'] ?? null)),
        ]);
    }

    /** Valor de un filtro si es uno de los permitidos; null si viene vacío o inválido. */
    private function opcion(mixed $valor, array $permitidos): ?string
    {
        $valor = is_scalar($valor) ? strtoupper(trim((string) $valor)) : '';

        return in_array($valor, $permitidos, true) ? $valor : null;
    }
}
