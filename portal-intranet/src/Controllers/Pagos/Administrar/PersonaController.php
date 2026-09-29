<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Administrar\PersonaRepository;
use PortalIntranet\Services\Pagos\Administrar\PersonaService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Migrado desde portal-intranet/pagos/personas.php + api/persona.php. PERSONA
 * es la tabla maestra compartida con colegiado y el resto de Pagos -- ver
 * PortalIntranet\Repositories\Pagos\Administrar\PersonaRepository::contarTodasLasRelaciones().
 */
class PersonaController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('persona', 'view');

        $canCreatePersona = hasPermission('persona', 'create');

        $pageTitle = 'Datos generales de personas';
        $currentSection = 'Pagos';
        $currentSubsection = 'persona';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/personas.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/administrar/personas --
     * listar/catalogos/crear/actualizar/cambiar_estado/eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'catalogos' => 'view',
            'crear' => 'create',
            'actualizar' => 'edit',
            'cambiar_estado' => 'change_status',
            'eliminar' => 'delete',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'persona', 'perm' => $permisosPorAccion[$action]]] : [],
            !in_array($action, ['listar', 'catalogos', ''], true)
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $pdo = \DB::connect();
            $servicio = new PersonaService(new PersonaRepository($pdo), new CatalogoRepository($pdo));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());
                    echo json_encode(['ok' => true, 'msg' => 'Personas obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogosFormulario()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $dto = $servicio->crear($leerInput());
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Persona registrada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $dto = $servicio->actualizar((int) ($input['per_id'] ?? 0), $input);
                    echo json_encode(['ok' => true, 'msg' => 'Persona actualizada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['per_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => $dto->activo ? 'Persona activada correctamente.' : 'Persona desactivada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['per_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Persona eliminada correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Persona: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Persona: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
