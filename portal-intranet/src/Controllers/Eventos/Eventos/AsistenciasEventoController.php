<?php
/**
 * PROPOSITO: Puente entre HTTP y las Asistencias de cursos y eventos (marcar asistencia y emitir certificados).
 * Aplica el filtro de seguridad (Middleware) según la acción, delega en el Service y responde la Vista (index) o JSON.
 * Sin SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Eventos;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;
use PortalIntranet\Services\Eventos\Eventos\AsistenciaEventoService;
use PortalIntranet\Services\Eventos\Eventos\InscripcionService;
use PortalIntranet\Support\Ids;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\ValidationException;

final class AsistenciasEventoController
{
    use RespondeJson;

    private const MODULO = 'asistencias_evento';

    private AsistenciaEventoService $service;

    public function __construct()
    {
        require_once PROJECT_ROOT . '/core/db.php';

        $repositorio = new InscripcionRepository(\DB::connect());
        $this->service = new AsistenciaEventoService($repositorio, new InscripcionService($repositorio));
    }

    /** GET /asistencias_evento -- pantalla (?ce_id=N preselecciona un curso o evento). */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canMarcar = hasPermission(self::MODULO, 'mark');
        $canCertificar = hasPermission(self::MODULO, 'certify');
        $preCeId = max(0, (int) ($_GET['ce_id'] ?? 0));

        $pageTitle = 'Asistencias de Eventos';
        $currentSection = 'eventos';
        $currentSubsection = self::MODULO;
        $asistenciaRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/eventos/eventos/asistencias_evento.php', get_defined_vars());
    }

    /** GET /asistencias_evento/cursos -- cursos y eventos con inscritos (selector). */
    public function cursos(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => '', 'data' => $this->service->cursos()]);
    }

    /** GET /asistencias_evento/listar?ce_id=N */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => ['msg' => ''] + $this->service->inscritos((int) ($_GET['ce_id'] ?? 0)));
    }

    /** POST /asistencias_evento/marcar */
    public function marcar(): void
    {
        Auth::json(self::MODULO, 'mark');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();
            $asistio = filter_var($datos['asistio'] ?? false, FILTER_VALIDATE_BOOLEAN);

            return ['msg' => $this->service->marcar((int) ($datos['ins_id'] ?? 0), $asistio), 'asistio' => $asistio];
        });
    }

    /** POST /asistencias_evento/marcar_todos */
    public function marcarTodos(): void
    {
        Auth::json(self::MODULO, 'mark');

        $this->ejecutar(function (): array {
            $datos = Json::cuerpo();

            return ['msg' => $this->service->marcarTodos(
                (int) ($datos['ce_id'] ?? 0),
                filter_var($datos['asistio'] ?? true, FILTER_VALIDATE_BOOLEAN),
                Ids::desde($datos['ids'] ?? null, 2000)
            )];
        });
    }

    /** POST /asistencias_evento/emitir -- certificado de una inscripción. */
    public function emitir(): void
    {
        Auth::json(self::MODULO, 'certify');

        $this->ejecutar(function (): array {
            $r = $this->service->emitir((int) (Json::cuerpo()['ins_id'] ?? 0), $this->usuario());

            return ['msg' => $r['nuevo'] ? 'Certificado emitido: ' . $r['codigo'] : 'La inscripción ya tenía el certificado ' . $r['codigo'], 'codigo' => $r['codigo']];
        });
    }

    /** POST /asistencias_evento/emitir_todos -- certificados de todos los que asistieron y cumplen. */
    public function emitirTodos(): void
    {
        Auth::json(self::MODULO, 'certify');

        $this->ejecutar(fn (): array => $this->service->emitirTodos((int) (Json::cuerpo()['ce_id'] ?? 0), $this->usuario()));
    }

    /** GET /asistencias_evento/certificado?ins_id=N -- descarga el PDF de un certificado ya emitido. */
    public function certificado(): void
    {
        Auth::json(self::MODULO, 'view');

        try {
            $datos = $this->service->datosCertificado((int) ($_GET['ins_id'] ?? 0));
        } catch (ValidationException $e) {
            Json::error($e->getMessage(), 404);
        }

        require_once PROJECT_ROOT . '/core/certificado_curso_pdf.php';
        certificado_curso_emitir($datos);
    }

    private function usuario(): ?string
    {
        $nombre = function_exists('userFullName') ? userFullName() : '';

        return $nombre !== '' ? $nombre : null;
    }
}
