<?php
namespace PortalIntranet\Controllers\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;
use PortalIntranet\Services\Eventos\Eventos\InscripcionService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class InscripcionController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('inscripcion', 'view');

        // 2. Permisos Granulares
        $canCreateInscripcion = hasPermission('inscripcion', 'create');
        $canEditInscripcion = hasPermission('inscripcion', 'edit');
        $canDeleteInscripcion = hasPermission('inscripcion', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Inscripción';
        $currentSection = 'eventos';
        $currentSubsection = 'inscripcion';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/eventos/inscripcion.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/eventos/eventos/inscripcion --
     * listar/personas/cursos/crear/actualizar/eliminar.
     * Migrado desde api/inscripcion.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $accionesPorPermiso = [
            'view' => ['listar', 'personas', 'cursos', 'tarifa', 'certificado'],
            'create' => ['crear'],
            'edit' => ['actualizar', 'asistencia', 'emitir_certificado'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('inscripcion', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return;
            }
        }

        $requierePost = static function (): bool {
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
                return true;
            }

            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return false;
        };

        $leerInput = static function (): array {
            $input = json_decode(file_get_contents('php://input'), true);

            return is_array($input) ? $input : $_POST;
        };

        try {
            $servicio = new InscripcionService(new InscripcionRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Inscripciones obtenidas correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'personas':
                    echo json_encode(['ok' => true, 'msg' => 'Personas obtenidas correctamente.', 'data' => $servicio->listarPersonas()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cursos':
                    echo json_encode(['ok' => true, 'msg' => 'Cursos y eventos obtenidos correctamente.', 'data' => $servicio->listarCursos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'tarifa':
                    echo json_encode(['ok' => true, 'msg' => 'Tarifa calculada.', 'data' => $servicio->tarifa((int) ($_GET['per_id'] ?? 0), (int) ($_GET['ce_id'] ?? 0))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'certificado':
                    // Descarga del PDF (Estatuto Art. 43.b): solo si el certificado ya fue emitido.
                    $datos = $servicio->datosCertificado((int) ($_GET['ins_id'] ?? 0));
                    require_once PROJECT_ROOT . '/core/certificado_curso_pdf.php';
                    certificado_curso_emitir($datos);
                    break;

                case 'asistencia':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $asistio = $servicio->marcarAsistencia((int) ($input['ins_id'] ?? 0), filter_var($input['asistio'] ?? false, FILTER_VALIDATE_BOOLEAN));

                    echo json_encode(['ok' => true, 'msg' => $asistio ? 'Asistencia registrada.' : 'Asistencia quitada.', 'data' => ['asistio' => $asistio]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'emitir_certificado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $usuario = function_exists('userFullName') ? userFullName() : null;
                    $res = $servicio->emitirCertificado((int) ($input['ins_id'] ?? 0), $usuario !== '' ? $usuario : null);

                    echo json_encode(['ok' => true, 'msg' => $res['nuevo'] ? 'Certificado emitido: ' . $res['codigo'] : 'La inscripción ya tenía el certificado ' . $res['codigo'], 'data' => $res], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $data = $servicio->crear($leerInput());

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Inscripción registrada correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->actualizar((int) ($input['ins_id'] ?? 0), $input);

                    echo json_encode(['ok' => true, 'msg' => 'Inscripción actualizada correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $id = (int) ($input['ins_id'] ?? 0);
                    $servicio->eliminar($id);

                    echo json_encode(['ok' => true, 'msg' => 'Inscripción eliminada correctamente.', 'data' => ['id' => $id]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Inscripción: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Inscripción: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}