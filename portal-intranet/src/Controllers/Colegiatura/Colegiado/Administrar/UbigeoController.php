<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\UbigeoRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Administrar\UbigeoService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class UbigeoController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('ubigeo', 'view');

        // 2. Permisos Granulares
        $canCreateUbigeo = hasPermission('ubigeo', 'create');
        $canEditUbigeo = hasPermission('ubigeo', 'edit');
        $canDeleteUbigeo = hasPermission('ubigeo', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Ubigeo';
        $currentSection = 'colegiado';
        $currentSubsection = 'ubigeo';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/ubigeo.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/administrar/ubigeo --
     * listar/regiones/crear/actualizar/asignar_region/eliminar.
     * Migrado desde api/ubigeo.php.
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
            'view' => ['listar', 'regiones'],
            'create' => ['crear'],
            'edit' => ['actualizar', 'asignar_region'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('ubigeo', $permiso)) {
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
            $servicio = new UbigeoService(new UbigeoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Ubigeos obtenidos correctamente.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'regiones':
                    echo json_encode(['ok' => true, 'msg' => 'Regiones obtenidas correctamente.', 'data' => $servicio->listarRegiones()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->crear(
                        (string) ($input['ubigeo_id'] ?? ''),
                        (string) ($input['ubigeo_dep'] ?? ''),
                        (string) ($input['ubigeo_prov'] ?? ''),
                        (string) ($input['ubigeo_dis'] ?? ''),
                        (string) ($input['ubigeo_nomcapitallegal'] ?? ''),
                        !empty($input['regnat_id']) ? (int) $input['regnat_id'] : null
                    );

                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Registro de ubigeo creado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->actualizar(
                        (string) ($input['ubigeo_id'] ?? ''),
                        (string) ($input['ubigeo_dep'] ?? ''),
                        (string) ($input['ubigeo_prov'] ?? ''),
                        (string) ($input['ubigeo_dis'] ?? ''),
                        (string) ($input['ubigeo_nomcapitallegal'] ?? ''),
                        !empty($input['regnat_id']) ? (int) $input['regnat_id'] : null
                    );

                    echo json_encode(['ok' => true, 'msg' => 'Registro de ubigeo actualizado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'asignar_region':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $regionId = array_key_exists('regnat_id', $input) && $input['regnat_id'] !== '' && $input['regnat_id'] !== null
                        ? (int) $input['regnat_id']
                        : null;
                    $data = $servicio->asignarRegion((string) ($input['ubigeo_id'] ?? ''), $regionId);

                    echo json_encode(['ok' => true, 'msg' => 'Región natural asignada correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $data = $servicio->eliminar((string) ($input['ubigeo_id'] ?? ''));

                    echo json_encode(['ok' => true, 'msg' => 'Registro de ubigeo eliminado correctamente.', 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            $esDuplicado = ($error->errores['ubigeo_id'] ?? '') === 'Ya existe un registro con este código.';
            http_response_code($esDuplicado ? 409 : 422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones, 'puede_eliminar' => false]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Ubigeo: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Ubigeo: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}