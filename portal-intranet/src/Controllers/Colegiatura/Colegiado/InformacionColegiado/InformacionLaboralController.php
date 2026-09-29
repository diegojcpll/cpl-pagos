<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado\InformacionLaboralService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class InformacionLaboralController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('informacion_laboral', 'view');

        // 2. Permisos Granulares
        $canCreateInformacionLaboral = hasPermission('informacion_laboral', 'create');
        $canEditInformacionLaboral = hasPermission('informacion_laboral', 'edit');
        $canDeleteInformacionLaboral = hasPermission('informacion_laboral', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Información laboral';
        $currentSection = 'colegiado';
        $currentSubsection = 'informacion_laboral';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/informacionColegiado/informacion_laboral.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales --
     * listar_colegiados/listar_por_colegiado/catalogos/crear/actualizar/
     * eliminar. Migrado desde api/gestion_colegiado/informaciones_laborales.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('informacion_laboral');

        $action = trim((string) ($_GET['action'] ?? ''));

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
            $servicio = new InformacionLaboralService(new InformacionLaboralRepository());

            switch ($action) {
                case 'listar_colegiados':
                    $data = $servicio->listarColegiados();

                    echo json_encode(['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'listar_por_colegiado':
                    $data = $servicio->listarPorColegiado((int) ($_GET['col_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Información laboral obtenida correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'msg' => 'Catálogos obtenidos correctamente.', 'data' => $servicio->catalogos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $idCreado = $servicio->crear($leerInput());

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Información laboral registrada correctamente.', 'data' => ['id' => $idCreado]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $ilId = (int) ($input['il_id'] ?? 0);
                    $servicio->actualizar($ilId, $input);

                    echo json_encode(['ok' => true, 'msg' => 'Información laboral actualizada correctamente.', 'data' => ['id' => $ilId]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $resultado = $servicio->eliminar((int) ($input['il_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Información laboral eliminada correctamente.', 'data' => $resultado], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores, 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Información laboral: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información laboral.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Información laboral: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}