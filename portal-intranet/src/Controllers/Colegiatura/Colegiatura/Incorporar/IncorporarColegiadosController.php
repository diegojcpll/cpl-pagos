<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\DocumentoPostulanteRepository;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadoRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar\DocumentoPostulanteService;
use PortalIntranet\Services\Colegiatura\Colegiatura\Incorporar\IncorporarColegiadoService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class IncorporarColegiadosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('incorporar_colegiados', 'view');

        // 2. Permisos Granulares
        $canCreateIncorporacion = hasPermission('incorporar_colegiados', 'create');

        // 3. Variables de Vista
        $pageTitle = 'Incorporar colegiados';
        $currentSection = 'colegiatura';
        $currentSubsection = 'incorporar_colegiados';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/incorporacion/incorporar_colegiados.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiatura/incorporar/incorporar_colegiados --
     * listar/catalogos/obtener/incorporar. Migrado desde
     * api/gestion_colegiado/incorporar_colegiados.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('incorporar_colegiados');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        try {
            $documentos = new DocumentoPostulanteService(new DocumentoPostulanteRepository());
            $servicio = new IncorporarColegiadoService(new IncorporarColegiadoRepository(), $documentos);

            switch ($action) {
                case 'listar':
                    $data = $servicio->listarPendientes();

                    echo json_encode(['ok' => true, 'msg' => 'Postulantes listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'obtener':
                    $data = $servicio->obtener((int) ($_REQUEST['tc_id'] ?? 0), MAIN_SITE_URL);

                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'incorporar':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    requireApiPermission([['mod' => 'incorporar_colegiados', 'perm' => 'create']]);

                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;

                    $resultado = $servicio->incorporar($input);

                    echo json_encode(['ok' => true, 'msg' => 'colegiado incorporado correctamente.', 'data' => $resultado], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'descartar':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    // Mismo permiso que incorporar: quien puede incorporar puede descartar.
                    requireApiPermission([['mod' => 'incorporar_colegiados', 'perm' => 'create']]);

                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;

                    $servicio->descartar((int) ($input['tc_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Solicitud descartada.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                // ---- Pestaña «Documentos»: revisión de cada requisito del postulante ----
                case 'documentos':
                    echo json_encode(['ok' => true, 'data' => $documentos->panel((int) ($_REQUEST['tc_id'] ?? 0), MAIN_SITE_URL)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'revisar_documento':
                case 'marcar_recibido':
                case 'adjuntar_documento':
                case 'elegir_foto':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    // Mismo permiso que incorporar: quien puede incorporar puede revisar sus documentos.
                    requireApiPermission([['mod' => 'incorporar_colegiados', 'perm' => 'create']]);

                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;
                    $tcId = (int) ($input['tc_id'] ?? 0);
                    $usuId = (int) ($_SESSION['user']['id'] ?? 0);
                    $extra = [];

                    if ($action === 'revisar_documento') {
                        $extra = $documentos->revisar($tcId, (int) ($input['req_id'] ?? 0), (string) ($input['decision'] ?? ''), (string) ($input['observacion'] ?? ''), $usuId);
                        $mensaje = 'Documento actualizado.';
                    } elseif ($action === 'marcar_recibido') {
                        $total = $documentos->marcarRecibidoVentanilla($tcId, (int) ($input['req_id'] ?? 0), $usuId);
                        $mensaje = $total === 1 ? 'Requisito registrado como recibido en ventanilla.' : $total . ' requisitos registrados como recibidos en ventanilla.';
                    } elseif ($action === 'adjuntar_documento') {
                        require_once PROJECT_ROOT . '/core/lib/SubidaSegura.php';
                        $documentos->adjuntar($tcId, (int) ($input['req_id'] ?? 0), \SubidaSegura::listaDeArchivos('archivo'), $usuId);
                        $mensaje = 'Archivo adjuntado.';
                    } else {
                        $documentos->elegirFoto($tcId, (int) ($input['tcd_id'] ?? 0));
                        $mensaje = 'Foto de perfil elegida.';
                    }

                    echo json_encode(['ok' => true, 'msg' => $mensaje, 'data' => $extra + ['panel' => $documentos->panel($tcId, MAIN_SITE_URL)]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Incorporar colegiados: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Incorporar colegiados: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}