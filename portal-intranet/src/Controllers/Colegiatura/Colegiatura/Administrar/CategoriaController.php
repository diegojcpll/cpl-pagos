<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\CategoriaRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Administrar\CategoriaService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class CategoriaController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('categorias', 'view');

        // 2. Permisos Granulares
        $canCreateCategoria = hasPermission('categorias', 'create');
        $canEditCategoria = hasPermission('categorias', 'edit');
        $canChangeEstadoCategoria = hasPermission('categorias', 'change_status');
        $canDeleteCategoria = hasPermission('categorias', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Categorías';
        $currentSection = 'colegiatura';
        $currentSubsection = 'categorias';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/administrar/categorias.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/Administrar/categorias -- listar/crear/
     * actualizar/cambiar_estado/eliminar. Migrado desde
     * api/gestion_colegiado/categorias.php (patrón puente delgado sobre
     * PortalIntranet\Services\Colegiatura\Colegiatura\Administrar\CategoriaService, sin cambios de lógica
     * ni de contrato JSON -- assets/js/.../categorias.js sigue igual).
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('categorias');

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
            $servicio = new CategoriaService(new CategoriaRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Categorías obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->crear(
                        (string) ($input['cat_nombre'] ?? ''),
                        (string) ($input['cat_abreviatura'] ?? '')
                    );

                    http_response_code(201);
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Categoría registrada correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->actualizar(
                        (int) ($input['cat_id'] ?? 0),
                        (string) ($input['cat_nombre'] ?? ''),
                        (string) ($input['cat_abreviatura'] ?? '')
                    );

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Categoría actualizada correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['cat_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $dto->activo ? 'Categoría activada correctamente.' : 'Categoría desactivada correctamente.',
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
                    $servicio->eliminar((int) ($input['cat_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Categoría eliminada correctamente.', 'data' => []],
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
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(
                ['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Categorías: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Categorías: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}