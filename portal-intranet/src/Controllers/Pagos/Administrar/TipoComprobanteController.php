<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\TipoComprobanteRepository;
use PortalIntranet\Services\Pagos\Administrar\TipoComprobanteService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/** Migrado desde portal-intranet/pagos/tipos_comprobante.php + api/tipo_comprobante.php. */
class TipoComprobanteController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tipo_comprobante_pago', 'view');

        $canCreateTipoComprobante = hasPermission('tipo_comprobante_pago', 'create');

        $pageTitle = 'Tipo de Comprobante de Pago';
        $currentSection = 'Pagos';
        $currentSubsection = 'tipo_comprobante_pago';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/tipos_comprobante.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/administrar/tipos_comprobante --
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
            isset($permisosPorAccion[$action]) ? [['mod' => 'tipo_comprobante_pago', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new TipoComprobanteService(new TipoComprobanteRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());
                    echo json_encode(['ok' => true, 'msg' => 'Tipos de comprobante obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $dto = $servicio->crear((string) ($input['tcp_id'] ?? ''), (string) ($input['tcp_nombre'] ?? ''), (string) ($input['tcp_abreviatura'] ?? ''));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de comprobante registrado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $dto = $servicio->actualizar((string) ($input['tcp_id'] ?? ''), (string) ($input['tcp_nombre'] ?? ''), (string) ($input['tcp_abreviatura'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de comprobante actualizado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((string) ($input['tcp_id'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => $dto->activo ? 'Tipo de comprobante activado correctamente.' : 'Tipo de comprobante desactivado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((string) ($input['tcp_id'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Tipo de comprobante eliminado correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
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
            error_log('Error de base de datos en Tipo de comprobante: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Tipo de comprobante: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
