<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\EstadoCivilRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Administrar\EstadoCivilService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class EstadoCivilController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('estado_civil', 'view');

        // 2. Permisos Granulares
        $canCreateEstadoCivil = hasPermission('estado_civil', 'create');
        $canEditEstadoCivil = hasPermission('estado_civil', 'edit');
        $canChangeEstadoEstadoCivil = hasPermission('estado_civil', 'change_status');
        $canDeleteEstadoCivil = hasPermission('estado_civil', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Estado civil';
        $currentSection = 'colegiado';
        $currentSubsection = 'estado_civil';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/estado_civil.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/Administrar/estado_civil --
     * listar/crear/actualizar/cambiar_estado/eliminar. Migrado desde
     * api/estado_civil.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('estado_civil');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $requierePost = static function (): bool {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
                return true;
            }

            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return false;
        };

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new EstadoCivilService(new EstadoCivilRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Estados civiles obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->crear(
                        (string) ($input['ecv_nombre'] ?? ''),
                        (string) ($input['ecv_abreviatura'] ?? ''),
                        !empty($input['ecv_estado'])
                    );

                    http_response_code(201);
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Estado civil registrado correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->actualizar(
                        (int) ($input['ecv_id'] ?? 0),
                        (string) ($input['ecv_nombre'] ?? ''),
                        (string) ($input['ecv_abreviatura'] ?? ''),
                        !empty($input['ecv_estado'])
                    );

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Estado civil actualizado correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['ecv_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $dto->activo ? 'Estado civil activado correctamente.' : 'Estado civil desactivado correctamente.',
                            'data' => $dto->toArray(),
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['ecv_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Estado civil eliminado correctamente.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(
                ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Estado civil: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Estado civil: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}