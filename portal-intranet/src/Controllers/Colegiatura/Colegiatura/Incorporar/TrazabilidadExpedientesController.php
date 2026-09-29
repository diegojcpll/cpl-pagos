<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedienteRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar\TrazabilidadExpedienteService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class TrazabilidadExpedientesController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('trazabilidad_expedientes', 'view');

        // 2. Permisos Granulares
        $canRegistrarEtapa = hasPermission('trazabilidad_expedientes', 'create');

        // 3. Variables de Vista
        $pageTitle = 'Trazabilidad de expedientes';
        $currentSection = 'colegiatura';
        $currentSubsection = 'trazabilidad_expedientes';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/incorporacion/trazabilidad_expedientes.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes --
     * listar/obtener_trazabilidad/crear. Migrado desde
     * api/gestion_colegiado/trazabilidad_expedientes.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        date_default_timezone_set('America/Lima');
        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('trazabilidad_expedientes');

        $action = trim((string) ($_REQUEST['action'] ?? 'listar'));

        try {
            $servicio = new TrazabilidadExpedienteService(new TrazabilidadExpedienteRepository());

            switch ($action) {
                case 'listar':
                    $expedientes = $servicio->listarExpedientes();

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Expedientes obtenidos correctamente.', 'data' => $expedientes, 'total' => count($expedientes)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'obtener_trazabilidad':
                    $trazabilidad = $servicio->obtenerTrazabilidad((int) ($_REQUEST['tc_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Trazabilidad obtenida correctamente.', 'data' => $trazabilidad, 'total' => count($trazabilidad)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    $usuarioId = $_SESSION['user']['id'] ?? null;
                    $servicio->crear($_POST, $usuarioId !== null ? (int) $usuarioId : null);

                    echo json_encode(['ok' => true, 'msg' => 'Etapa procesal registrada correctamente.'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error PDO en Trazabilidad de expedientes: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error de base de datos.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Trazabilidad de expedientes: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
