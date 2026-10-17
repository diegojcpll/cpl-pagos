<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Renuncias;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Renuncias\RenunciaOrdenRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Renuncias\RenunciaOrdenService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Renuncia a la Orden Profesional (Estatuto Art. 24.a y 88.d). */
class RenunciaOrdenController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('renuncias_orden', 'view');

        $canCreateRenuncia = hasPermission('renuncias_orden', 'create');
        $canEditRenuncia = hasPermission('renuncias_orden', 'edit');
        $canDeleteRenuncia = hasPermission('renuncias_orden', 'delete');

        $pageTitle = 'Renuncias a la Orden';
        $currentSection = 'colegiado';
        $currentSubsection = 'renuncias_orden';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/colegiatura/colegiado/renuncias/renuncias_orden.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/renuncias/renuncias_orden --
     * listar, catalogos, obtener, informacion, crear, actualizar, aceptar_renuncia, rechazar_renuncia, eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        date_default_timezone_set('America/Lima');
        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('renuncias_orden');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $esPost = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };
        $json = static fn (array $d) => print json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $servicio = new RenunciaOrdenService(new RenunciaOrdenRepository());
            $accionesPost = ['crear', 'actualizar', 'aceptar_renuncia', 'rechazar_renuncia', 'eliminar'];

            if (in_array($action, $accionesPost, true) && !$esPost) {
                http_response_code(405);
                $json(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []]);

                return;
            }

            $input = $esPost ? $leerInput() : [];
            $id = (int) ($input['ren_id'] ?? $_REQUEST['ren_id'] ?? 0);

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    $json(['ok' => true, 'msg' => 'Renuncias listadas.', 'data' => $data, 'total' => count($data)]);
                    break;

                case 'catalogos':
                    $json(['ok' => true, 'data' => $servicio->catalogos()]);
                    break;

                case 'obtener':
                    $json(['ok' => true, 'data' => $servicio->obtener($id)]);
                    break;

                case 'informacion':
                    $json(['ok' => true, 'data' => $servicio->informacion((int) ($_REQUEST['col_id'] ?? 0))]);
                    break;

                case 'crear':
                    $usuario = function_exists('currentUser') ? currentUser() : null;
                    $usuId = isset($usuario['id']) ? (int) $usuario['id'] : null;
                    $data = $servicio->crear($input, $usuId);
                    http_response_code(201);
                    $json(['ok' => true, 'msg' => 'Solicitud de renuncia registrada correctamente.', 'data' => $data]);
                    break;

                case 'actualizar':
                    $json(['ok' => true, 'msg' => 'Solicitud actualizada correctamente.', 'data' => $servicio->actualizar($id, $input)]);
                    break;

                case 'aceptar_renuncia':
                    $json(['ok' => true, 'msg' => 'Renuncia aceptada: el colegiado fue retirado del registro.', 'data' => $servicio->aceptar($id)]);
                    break;

                case 'rechazar_renuncia':
                    $json(['ok' => true, 'msg' => 'Solicitud rechazada.', 'data' => $servicio->rechazar($id, (string) ($input['motivo'] ?? ''))]);
                    break;

                case 'eliminar':
                    $servicio->eliminar($id);
                    $json(['ok' => true, 'msg' => 'Solicitud eliminada correctamente.', 'data' => []]);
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
            error_log('Error de base de datos en Renuncias a la Orden: ' . $error->getMessage());
            http_response_code(500);
            $json(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []]);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Renuncias a la Orden: ' . $error->getMessage());
            http_response_code(500);
            $json(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []]);
        }
    }
}
