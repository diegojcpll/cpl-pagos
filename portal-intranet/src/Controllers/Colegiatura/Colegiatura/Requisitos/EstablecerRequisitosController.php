<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos\RequisitoColegiadoRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Requisitos\RequisitoColegiadoService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class EstablecerRequisitosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('establecer_requisitos', 'view');

        // 2. Permisos Granulares
        $canEditRequisitos = hasPermission('establecer_requisitos', 'edit');

        // 3. Variables de Vista
        $pageTitle = 'Establecer requisitos';
        $currentSection = 'colegiatura';
        $currentSubsection = 'establecer_requisitos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/requisitos/establecer_requisitos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiatura/requisitos/establecer_requisitos --
     * listar_colegiados/listar_por_colegiado/establecer/cumplir_todos.
     * Migrado desde api/gestion_colegiado/establecer_requisitos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $accionesDeEdicion = ['establecer', 'cumplir_todos'];

        requireApiPermission([
            ['mod' => 'establecer_requisitos', 'perm' => in_array($action, $accionesDeEdicion, true) ? 'edit' : 'view'],
        ], in_array($action, $accionesDeEdicion, true));

        try {
            $servicio = new RequisitoColegiadoService(new RequisitoColegiadoRepository(\DB::connect()));

            switch ($action) {
                case 'listar_colegiados':
                    $resultado = $servicio->listarColegiados();

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => 'Colegiados listados.',
                            'data' => $resultado['colegiados'],
                            'total' => count($resultado['colegiados']),
                            'total_requisitos_activos' => $resultado['total_requisitos_activos'],
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'listar_por_colegiado':
                    $colId = (int) ($_REQUEST['col_id'] ?? 0);
                    $datos = $servicio->listarPorColegiado($colId);

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Requisitos obtenidos.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'establecer':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;

                    $resultado = $servicio->establecer(
                        (int) ($input['col_id'] ?? 0),
                        (int) ($input['req_id'] ?? 0),
                        $input['cumplido'] ?? null
                    );

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $resultado['cumplido'] ? 'Requisito marcado como cumplido.' : 'Requisito marcado como pendiente.',
                            'data' => $resultado,
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cumplir_todos':
                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;

                    $resultado = $servicio->cumplirTodos((int) ($input['col_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $resultado['marcados'] > 0
                                ? 'Se marcaron como cumplidos ' . $resultado['marcados'] . ' requisito(s).'
                                : 'El colegiado ya tenía todos los requisitos cumplidos.',
                            'data' => $resultado,
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Establecer requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Establecer requisitos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}