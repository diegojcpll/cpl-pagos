<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiatura\Traslados;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionRepository;
use PortalIntranet\Services\Colegiatura\Colegiatura\Traslados\TrasladoAdscripcionService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Traslados de adscripción entre Consejos Departamentales (Estatuto/Reglamento Art. 49 a 52). */
class TrasladoAdscripcionController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('traslados_adscripcion', 'view');

        $canCreateTraslado = hasPermission('traslados_adscripcion', 'create');
        $canEditTraslado = hasPermission('traslados_adscripcion', 'edit');
        $canDeleteTraslado = hasPermission('traslados_adscripcion', 'delete');

        $pageTitle = 'Traslados de adscripción';
        $currentSection = 'colegiatura';
        $currentSubsection = 'traslados_adscripcion';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/colegiatura/colegiatura/traslados/traslados_adscripcion.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiatura/traslados/traslados_adscripcion --
     * listar, catalogos, obtener, verificar, crear, actualizar, aprobar_traslado, rechazar_traslado,
     * completar_traslado, registrar_aviso_traslado, eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        date_default_timezone_set('America/Lima');
        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('traslados_adscripcion');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $esPost = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };
        $json = static fn (array $d, int $http = 200) => print json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $servicio = new TrasladoAdscripcionService(new TrasladoAdscripcionRepository());
            $accionesPost = ['crear', 'actualizar', 'aprobar_traslado', 'rechazar_traslado', 'completar_traslado', 'registrar_aviso_traslado', 'eliminar'];

            if (in_array($action, $accionesPost, true) && !$esPost) {
                http_response_code(405);
                $json(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []]);

                return;
            }

            $input = $esPost ? $leerInput() : [];
            $id = (int) ($input['tas_id'] ?? $_REQUEST['tas_id'] ?? 0);

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    $json(['ok' => true, 'msg' => 'Traslados listados.', 'data' => $data, 'total' => count($data)]);
                    break;

                case 'catalogos':
                    $json(['ok' => true, 'data' => $servicio->catalogos()]);
                    break;

                case 'obtener':
                    $json(['ok' => true, 'data' => $servicio->obtener($id)]);
                    break;

                case 'verificar':
                    $json(['ok' => true, 'data' => $servicio->verificar((int) ($_REQUEST['col_id'] ?? 0))]);
                    break;

                case 'crear':
                    $usuario = function_exists('currentUser') ? currentUser() : null;
                    $usuId = isset($usuario['id']) ? (int) $usuario['id'] : (isset($usuario['usu_id']) ? (int) $usuario['usu_id'] : null);
                    http_response_code(201);
                    $json(['ok' => true, 'msg' => 'Traslado registrado correctamente.', 'data' => $servicio->crear($input, $usuId)]);
                    break;

                case 'actualizar':
                    $json(['ok' => true, 'msg' => 'Traslado actualizado correctamente.', 'data' => $servicio->actualizar($id, $input)]);
                    break;

                case 'aprobar_traslado':
                    $json(['ok' => true, 'msg' => 'Traslado aprobado.', 'data' => $servicio->aprobar($id)]);
                    break;

                case 'rechazar_traslado':
                    $json(['ok' => true, 'msg' => 'Traslado rechazado.', 'data' => $servicio->rechazar($id, (string) ($input['motivo'] ?? ''))]);
                    break;

                case 'completar_traslado':
                    $json(['ok' => true, 'msg' => 'Traslado completado.', 'data' => $servicio->completar($id, (string) ($input['nro_registro'] ?? ''))]);
                    break;

                case 'registrar_aviso_traslado':
                    $json(['ok' => true, 'msg' => 'Aviso al Consejo Directivo Nacional registrado.', 'data' => $servicio->registrarAviso($id, (string) ($input['fecha'] ?? ''))]);
                    break;

                case 'eliminar':
                    $servicio->eliminar($id);
                    $json(['ok' => true, 'msg' => 'Traslado eliminado correctamente.', 'data' => []]);
                    break;

                default:
                    http_response_code(400);
                    $json(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []]);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            $json(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores]);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            $json(['ok' => false, 'msg' => $error->getMessage(), 'data' => []]);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            $json(['ok' => false, 'msg' => $error->getMessage(), 'data' => []]);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Traslados de adscripción: ' . $error->getMessage());
            http_response_code(500);
            $json(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []]);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Traslados de adscripción: ' . $error->getMessage());
            http_response_code(500);
            $json(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []]);
        }
    }
}
