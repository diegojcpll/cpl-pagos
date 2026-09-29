<?php

namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\CdlRedSocialRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Administrar\CdlRedSocialService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Enlaces reales del colegio hacia cada red social del catálogo
 * (CDL_REDES_SOCIALES, FK cdl_id -> CDL_DATOS_GENERALES, FK rs_id ->
 * REDES_SOCIALES). Migrado desde portal-intranet/gestion_colegiado/
 * cdl_redes_sociales.php + api/cdl_redes_sociales.php.
 *
 * Sin enlace en el sidebar (el docente aún no indica en qué menú debe
 * mostrarse): sigue disponible por URL directa para quien tenga el
 * permiso, mismo criterio ya aplicado en RedSocialController.
 */
class CdlRedSocialController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('cdl_redes_sociales', 'view');

        $canCreateCdlRedSocial = hasPermission('cdl_redes_sociales', 'create');
        $canEditCdlRedSocial = hasPermission('cdl_redes_sociales', 'edit');
        $canChangeEstadoCdlRedSocial = hasPermission('cdl_redes_sociales', 'change_status');
        $canDeleteCdlRedSocial = hasPermission('cdl_redes_sociales', 'delete');

        $pageTitle = 'Redes sociales del colegio';
        $currentSection = 'colegiado';
        $currentSubsection = 'cdl_redes_sociales';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/cdl_redes_sociales.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/administrar/cdl_redes_sociales --
     * listar/cdls/redes/crear/actualizar/cambiar_estado/eliminar.
     * Migrado desde api/cdl_redes_sociales.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('cdl_redes_sociales');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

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
            $servicio = new CdlRedSocialService(new CdlRedSocialRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Enlaces obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cdls':
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Colegios obtenidos correctamente.', 'data' => $servicio->listarCdls()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'redes':
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Redes sociales obtenidas correctamente.', 'data' => $servicio->listarRedes()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->crear(
                        (int) ($input['cdl_id'] ?? 0),
                        (int) ($input['rs_id'] ?? 0),
                        (string) ($input['cdlrs_enlace'] ?? ''),
                        !empty($input['cdlrs_estado'])
                    );

                    http_response_code(201);
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Enlace registrado correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->actualizar(
                        (int) ($input['cdlrs_id'] ?? 0),
                        (int) ($input['cdl_id'] ?? 0),
                        (int) ($input['rs_id'] ?? 0),
                        (string) ($input['cdlrs_enlace'] ?? ''),
                        !empty($input['cdlrs_estado'])
                    );

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Enlace actualizado correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['cdlrs_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $dto->activo ? 'Enlace activado correctamente.' : 'Enlace desactivado correctamente.',
                            'data' => $dto->toArray(),
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'eliminar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['cdlrs_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Enlace eliminado correctamente.', 'data' => []],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(
                ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en CDL Redes Sociales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en CDL Redes Sociales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
