<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\FormaPagoRepository;
use PortalIntranet\Services\Pagos\Administrar\FormaPagoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Migrado desde portal-intranet/pagos/formas_pago.php + api/forma_pago.php
 * ("piloto" original de la arquitectura por capas de Pagos -- el
 * Service/Repository ya existían, solo se movió el switch del
 * Controller aquí).
 */
class FormaPagoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('forma_pago', 'view');

        $canCreateFormaPago = hasPermission('forma_pago', 'create');

        $pageTitle = 'Formas de pago';
        $currentSection = 'Pagos';
        $currentSubsection = 'forma_pago';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/formas_pago.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/administrar/formas_pago --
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
            isset($permisosPorAccion[$action]) ? [['mod' => 'forma_pago', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new FormaPagoService(new FormaPagoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());
                    echo json_encode(['ok' => true, 'msg' => 'Formas de pago obtenidas correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $dto = $servicio->crear((string) ($input['fp_codigo'] ?? ''), (string) ($input['fp_nombre'] ?? ''));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Forma de pago registrada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $dto = $servicio->actualizar((string) ($input['fp_codigo'] ?? ''), (string) ($input['fp_nombre'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Forma de pago actualizada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((string) ($input['fp_codigo'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => $dto->activo ? 'Forma de pago activada correctamente.' : 'Forma de pago desactivada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((string) ($input['fp_codigo'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Forma de pago eliminada correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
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
            error_log('Error de base de datos en Forma de pago: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Forma de pago: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
