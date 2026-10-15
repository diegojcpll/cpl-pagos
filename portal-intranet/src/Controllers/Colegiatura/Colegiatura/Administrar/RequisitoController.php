<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\RequisitoRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Administrar\RequisitoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class RequisitoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('requisitos', 'view');

        // 2. Permisos Granulares
        $canCreateRequisito = hasPermission('requisitos', 'create');
        $canEditRequisito = hasPermission('requisitos', 'edit');
        $canChangeEstadoRequisito = hasPermission('requisitos', 'change_status');
        $canDeleteRequisito = hasPermission('requisitos', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Requisitos';
        $currentSection = 'colegiatura';
        $currentSubsection = 'requisitos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/administrar/requisitos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/Administrar/requisitos --
     * listar/obtener/crear/actualizar/cambiar_estado/eliminar. Migrado
     * desde api/gestion_colegiado/requisitos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('requisitos');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $requerirMetodoPost = static function (): bool {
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
            $servicio = new RequisitoService(new RequisitoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Requisitos obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'obtener':
                    $dto = $servicio->obtener((int) ($_REQUEST['req_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => 'Requisito obtenido.',
                            'data' => [
                                'id' => $dto->id,
                                'nombre_web' => $dto->nombreWeb,
                                'nombre_app' => $dto->nombreApp,
                                'abreviatura' => $dto->abreviatura,
                                'cat_id' => $dto->catId,
                                'estado' => $dto->activo ? '1' : '0',
                            ],
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                case 'actualizar':
                    if (!$requerirMetodoPost()) {
                        break;
                    }

                    $input = $leerInput();
                    $nombreWeb = (string) ($input['req_nombre_web'] ?? '');
                    $nombreApp = (string) ($input['req_nombre_app'] ?? '');
                    $abreviatura = (string) ($input['req_abreviatura'] ?? '');
                    $catId = (int) ($input['req_cat_id'] ?? 0) ?: null;

                    if ($action === 'actualizar') {
                        $servicio->actualizar((int) ($input['req_id'] ?? 0), $nombreWeb, $nombreApp, $abreviatura, $catId);
                        $msg = 'Requisito actualizado correctamente.';
                    } else {
                        $servicio->crear($nombreWeb, $nombreApp, $abreviatura, $catId);
                        $msg = 'Requisito registrado correctamente.';
                    }

                    echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cambiar_estado':
                    if (!$requerirMetodoPost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['req_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $dto->activo ? 'Requisito activado.' : 'Requisito desactivado.',
                            'data' => ['id' => $dto->id, 'estado' => $dto->activo ? '1' : '0'],
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'eliminar':
                    if (!$requerirMetodoPost()) {
                        break;
                    }

                    $input = $leerInput();
                    $reqId = (int) ($input['req_id'] ?? 0);
                    $servicio->eliminar($reqId);

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Requisito eliminado correctamente.', 'data' => ['id' => $reqId]],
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
                $error->errores === []
                    ? ['ok' => false, 'msg' => $error->getMessage(), 'data' => []]
                    : ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}