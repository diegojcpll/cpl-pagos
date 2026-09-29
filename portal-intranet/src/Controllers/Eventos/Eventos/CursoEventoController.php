<?php
namespace PortalIntranet\Controllers\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\CursoEventoRepository;
use PortalIntranet\Services\Eventos\Eventos\CursoEventoService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class CursoEventoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('curso_evento', 'view');

        // 2. Permisos Granulares
        $canCreateCursoEvento = hasPermission('curso_evento', 'create');
        $canEditCursoEvento = hasPermission('curso_evento', 'edit');
        $canChangeEstadoCursoEvento = hasPermission('curso_evento', 'change_status');
        $canDeleteCursoEvento = hasPermission('curso_evento', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Gestionar eventos';
        $currentSection = 'eventos';
        $currentSubsection = 'curso_evento';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/eventos/curso_evento.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/eventos/eventos/curso_evento --
     * listar/tipos/crear/actualizar/cambiar_estado/eliminar.
     * Migrado desde api/curso_evento.php.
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
            'view' => ['listar', 'tipos'],
            'create' => ['crear'],
            'edit' => ['actualizar'],
            'change_status' => ['cambiar_estado'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('curso_evento', $permiso)) {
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
            $servicio = new CursoEventoService(new CursoEventoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Cursos y eventos obtenidos correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'tipos':
                    echo json_encode(['ok' => true, 'msg' => 'Tipos obtenidos correctamente.', 'data' => $servicio->listarTipos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $data = $servicio->crear($leerInput());

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Curso o evento registrado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->actualizar((int) ($input['ce_id'] ?? 0), $input);

                    echo json_encode(['ok' => true, 'msg' => 'Curso o evento actualizado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->cambiarEstado((int) ($input['ce_id'] ?? 0));

                    echo json_encode([
                        'ok' => true,
                        'msg' => $data['estado'] === '1' ? 'Curso o evento activado correctamente.' : 'Curso o evento desactivado correctamente.',
                        'data' => $data,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->eliminar((int) ($input['ce_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Curso o evento eliminado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones, 'puede_eliminar' => false]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Curso/Evento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Curso/Evento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}