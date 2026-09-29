<?php
namespace PortalIntranet\Controllers\Eventos\Administrar;

use PortalIntranet\Repositories\Eventos\Administrar\TipoEventoRepository;
use PortalIntranet\Services\Eventos\Administrar\TipoEventoService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class TipoEventoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_evento', 'view');

        // 2. Permisos Granulares
        $canCreateTipoEvento = hasPermission('tipo_evento', 'create');
        $canEditTipoEvento = hasPermission('tipo_evento', 'edit');
        $canChangeEstadoTipoEvento = hasPermission('tipo_evento', 'change_status');
        $canDeleteTipoEvento = hasPermission('tipo_evento', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Tipo de Evento';
        $currentSection = 'eventos';
        $currentSubsection = 'tipo_evento';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/eventos/administrar/tipo_evento.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/eventos/administrar/tipo_evento --
     * listar/crear/actualizar/cambiar_estado/eliminar.
     * Migrado desde api/tipo_evento.php.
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
            'view' => ['listar'],
            'create' => ['crear'],
            'edit' => ['actualizar'],
            'change_status' => ['cambiar_estado'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('tipo_evento', $permiso)) {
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
            $servicio = new TipoEventoService(new TipoEventoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Tipos de curso/evento obtenidos correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->crear((string) ($input['tce_nombre'] ?? ''), (string) ($input['tce_tipo'] ?? ''), !empty($input['tce_estado']));

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de curso/evento registrado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->actualizar(
                        (int) ($input['tce_id'] ?? 0),
                        (string) ($input['tce_nombre'] ?? ''),
                        (string) ($input['tce_tipo'] ?? ''),
                        !empty($input['tce_estado'])
                    );

                    echo json_encode(['ok' => true, 'msg' => 'Tipo de curso/evento actualizado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->cambiarEstado((int) ($input['tce_id'] ?? 0));

                    echo json_encode([
                        'ok' => true,
                        'msg' => $data['estado'] === '1' ? 'Tipo activado correctamente.' : 'Tipo desactivado correctamente.',
                        'data' => $data,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->eliminar((int) ($input['tce_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Tipo de curso/evento eliminado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            $esDuplicado = str_contains($error->getMessage(), 'Ya existe');
            http_response_code($esDuplicado ? 409 : 422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones, 'puede_eliminar' => false]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Tipo de Evento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Tipo de Evento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}