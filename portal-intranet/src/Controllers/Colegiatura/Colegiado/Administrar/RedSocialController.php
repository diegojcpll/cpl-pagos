<?php

namespace PortalIntranet\Controllers\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\RedSocialRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\Administrar\RedSocialService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Catálogo REDES_SOCIALES. Migrado desde portal-intranet/gestion_colegiado/
 * redes_sociales.php + api/redes_sociales.php.
 *
 * Sin enlace en el sidebar (a pedido de Junior, igual que
 * cdl_redes_sociales): sigue disponible por URL directa para quien
 * tenga el permiso, por si se reactiva más adelante.
 */
class RedSocialController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('redes_sociales', 'view');

        $canCreateRedSocial = hasPermission('redes_sociales', 'create');
        $canEditRedSocial = hasPermission('redes_sociales', 'edit');
        $canChangeEstadoRedSocial = hasPermission('redes_sociales', 'change_status');
        $canDeleteRedSocial = hasPermission('redes_sociales', 'delete');

        $pageTitle = 'Redes sociales';
        $currentSection = 'colegiado';
        $currentSubsection = 'redes_sociales';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/colegiatura/colegiado/administrar/redes_sociales.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/Administrar/redes_sociales --
     * listar/crear/actualizar/cambiar_estado/eliminar. Migrado desde
     * api/redes_sociales.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiColegiatura('redes_sociales');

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
            $servicio = new RedSocialService(new RedSocialRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Redes sociales obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'crear':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->crear(
                        (string) ($input['rs_nombre'] ?? ''),
                        (string) ($input['rs_abreviatura'] ?? ''),
                        (string) ($input['rs_uso'] ?? ''),
                        !empty($input['rs_estado'])
                    );

                    http_response_code(201);
                    echo json_encode(
                        ['ok' => true, 'msg' => 'Red social registrada correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'actualizar':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->actualizar(
                        (int) ($input['rs_id'] ?? 0),
                        (string) ($input['rs_nombre'] ?? ''),
                        (string) ($input['rs_abreviatura'] ?? ''),
                        (string) ($input['rs_uso'] ?? ''),
                        !empty($input['rs_estado'])
                    );

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Red social actualizada correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'cambiar_estado':
                    if (!$requierePost()) {
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['rs_id'] ?? 0));

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => $dto->activo ? 'Red social activada correctamente.' : 'Red social desactivada correctamente.',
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
                    $servicio->eliminar((int) ($input['rs_id'] ?? 0));

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Red social eliminada correctamente.', 'data' => []],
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
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(
                ['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Redes Sociales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Redes Sociales: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
