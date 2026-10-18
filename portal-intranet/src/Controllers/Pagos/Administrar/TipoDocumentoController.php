<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\TipoDocumentoRepository;
use PortalIntranet\Services\Pagos\Administrar\TipoDocumentoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/** Migrado desde portal-intranet/pagos/tipos_documento_identidad.php + api/tipo_documento_identidad.php. */
class TipoDocumentoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_documento_identidad', 'view');

        $canCreateTipoDocumento = hasPermission('tipo_documento_identidad', 'create');

        $pageTitle = 'Tipo de documento de identidad';
        $currentSection = 'Pagos';
        $currentSubsection = 'tipo_documento_identidad';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/tipos_documento_identidad.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET /tipos_documento_identidad/reglas -- largo y «solo números» de cada tipo activo, para que los formularios
     * validen el número de documento en pantalla (basta tener la sesión iniciada).
     */
    public function reglas(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);

            return;
        }

        require_once PROJECT_ROOT . '/core/lib/DocumentoIdentidad.php';

        echo json_encode(['ok' => true, 'data' => array_values(\DocumentoIdentidad::reglas())], JSON_UNESCAPED_UNICODE);
    }

    /**
     * GET/POST /api/pagos/administrar/tipos_documento_identidad --
     * listar/crear/actualizar/cambiar_estado/eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'crear' => 'create',
            'actualizar' => 'edit',
            'cambiar_estado' => 'change_status',
            'eliminar' => 'delete',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'tipo_documento_identidad', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new TipoDocumentoService(new TipoDocumentoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());
                    echo json_encode(['ok' => true, 'msg' => 'Tipos de documento obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $dto = $servicio->crear((string) ($input['tipo_dociden_id'] ?? ''), (string) ($input['tipo_dociden_nombre'] ?? ''), (string) ($input['tipo_dociden_abreviatura'] ?? ''), (int) ($input['tipo_dociden_long_min'] ?? 1), (int) ($input['tipo_dociden_long_max'] ?? 20), filter_var($input['tipo_dociden_solo_numeros'] ?? false, FILTER_VALIDATE_BOOLEAN));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de documento registrado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $dto = $servicio->actualizar((string) ($input['tipo_dociden_id'] ?? ''), (string) ($input['tipo_dociden_nombre'] ?? ''), (string) ($input['tipo_dociden_abreviatura'] ?? ''), (int) ($input['tipo_dociden_long_min'] ?? 1), (int) ($input['tipo_dociden_long_max'] ?? 20), filter_var($input['tipo_dociden_solo_numeros'] ?? false, FILTER_VALIDATE_BOOLEAN));
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de documento actualizado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((string) ($input['tipo_dociden_id'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => $dto->activo ? 'Tipo de documento activado correctamente.' : 'Tipo de documento desactivado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((string) ($input['tipo_dociden_id'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de documento eliminado correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Tipo de documento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Tipo de documento: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
