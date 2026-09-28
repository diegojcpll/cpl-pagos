<?php
/**
 * PROPOSITO: Puente entre HTTP y el módulo Ambientes.
 * Recibe la petición, aplica el filtro de seguridad (Middleware), delega en el
 * Service y devuelve la Vista (index) o JSON (listar/guardar/actualizar/...).
 * NO contiene SQL ni reglas de negocio.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\AmbienteDto;
use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Services\PortalWeb\Configuracion\AmbienteService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\ValidationException;
use Throwable;

final class AmbienteController
{
    private const MODULO = 'ambientes';

    private AmbienteService $service;

    public function __construct()
    {
        $this->service = new AmbienteService();
    }

    /** GET /ambiente -- pantalla de mantenimiento. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $canCreateAmbiente = hasPermission(self::MODULO, 'create');
        $canEditAmbiente = hasPermission(self::MODULO, 'edit');
        $canDisableAmbiente = hasPermission(self::MODULO, 'disable');
        $canDeleteAmbiente = hasPermission(self::MODULO, 'delete');
        $hasAnyAmbienteAction = $canEditAmbiente || $canDisableAmbiente || $canDeleteAmbiente;

        $pageTitle = 'Ambientes';
        $currentSection = 'ambientes';
        $currentSubsection = 'ambientes';

        // Permisos que lee el JavaScript de la pantalla
        $ambientePermissions = [
            'canCreate' => $canCreateAmbiente,
            'canEdit' => $canEditAmbiente,
            'canDisable' => $canDisableAmbiente,
            'canDelete' => $canDeleteAmbiente,
        ];

        // Endpoints que consume el JavaScript (todos pasan por el router)
        $base = INTRANET_BASE . '/ambiente';
        $ambienteRoutes = [
            'listar' => $base . '/listar',
            'guardar' => $base . '/guardar',
            'actualizar' => $base . '/actualizar',
            'estado' => $base . '/estado',
            'eliminar' => $base . '/eliminar',
        ];

        View::render(VIEWS_PATH . '/portalWeb/configuracion/ambiente.php', get_defined_vars());
    }

    /** GET /ambiente/listar -- JSON para pintar la tabla. */
    public function listar(): void
    {
        Auth::json(self::MODULO, 'view');

        try {
            echo json_encode(
                ['ok' => true, 'data' => $this->service->listar()],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (Throwable $e) {
            error_log('AmbienteController::listar: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
        }
    }

    /** POST /ambiente/guardar */
    public function guardar(): void
    {
        Auth::json(self::MODULO, 'create');

        $this->responder(function () {
            $id = $this->service->registrar(AmbienteDto::desdeCreacion($_POST));

            return ['Ambiente registrado correctamente.', ['id' => $id]];
        });
    }

    /** POST /ambiente/actualizar */
    public function actualizar(): void
    {
        Auth::json(self::MODULO, 'edit');

        $this->responder(function () {
            $dto = AmbienteDto::desdeEdicion($_POST);
            $this->service->actualizar($dto);

            return ['Ambiente actualizado correctamente.', [
                'id' => $dto->id,
                'nombre' => $dto->nombre,
                'capacidad' => $dto->capacidad,
                'precio_base' => $dto->precioBase,
                'ruta_imagen' => $dto->imagen,
                'estado' => $dto->estado,
            ]];
        });
    }

    /** POST /ambiente/estado -- activar / poner en mantenimiento. */
    public function cambiarEstado(): void
    {
        Auth::json(self::MODULO, 'disable');

        $this->responder(function () {
            $ok = $this->service->cambiarEstado(
                (int) ($_POST['id'] ?? 0),
                (int) ($_POST['estado'] ?? -1)
            );

            return $ok
                ? ['Estado actualizado correctamente.', []]
                : [false, 'No se pudo actualizar el estado.'];
        });
    }

    /** POST /ambiente/eliminar */
    public function eliminar(): void
    {
        Auth::json(self::MODULO, 'delete');

        $this->responder(function () {
            $ok = $this->service->eliminar((int) ($_POST['id'] ?? 0));

            return $ok
                ? ['Ambiente eliminado correctamente.', []]
                : [false, 'No se pudo eliminar el Ambiente.'];
        });
    }

    /**
     * Ejecuta la acción y estandariza la respuesta {success, message, ...}.
     * La acción devuelve [mensaje, extra] si salió bien o [false, mensaje] si
     * falló de forma controlada; ValidationException → mensaje de validación.
     *
     * @param callable():array $accion
     */
    private function responder(callable $accion): void
    {
        try {
            $resultado = $accion();

            if ($resultado[0] === false) {
                $this->json(false, (string) $resultado[1]);
            }

            $this->json(true, (string) $resultado[0], $resultado[1] ?? []);
        } catch (ValidationException $e) {
            $this->json(false, $e->getMessage());
        } catch (Throwable $e) {
            error_log('AmbienteController: ' . $e->getMessage());
            $this->json(false, 'Error inesperado: ' . $e->getMessage());
        }
    }

    private function json(bool $success, string $message, array $extra = []): never
    {
        echo json_encode(
            array_merge(['success' => $success, 'message' => $message], $extra),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}
