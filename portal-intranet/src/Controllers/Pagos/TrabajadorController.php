<?php

namespace PortalIntranet\Controllers\Pagos;

use PortalIntranet\Repositories\Pagos\TrabajadorRepository;
use PortalIntranet\Services\Pagos\TrabajadorService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Trabajadores del colegio -- sin enlace en el sidebar (el documento no
 * lo lista, pedido explícito de Junior), pero la página sigue
 * accesible por URL directa; PortalIntranet\Repositories\Pagos\CatalogoRepository
 * ya depende de esta misma tabla para el <select> "Registrado por" de
 * colegiado_pago/gestionar_pagos_eventos. Migrado desde
 * portal-intranet/pagos/trabajadores.php + api/trabajador.php.
 */
class TrabajadorController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('trabajador', 'view');

        $canCreateTrabajador = hasPermission('trabajador', 'create');
        $canEditTrabajador = hasPermission('trabajador', 'edit');
        $canChangeEstadoTrabajador = hasPermission('trabajador', 'change_status');
        $canDeleteTrabajador = hasPermission('trabajador', 'delete');

        $pageTitle = 'Trabajadores';
        $currentSection = 'Pagos';
        $currentSubsection = 'trabajador';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/trabajadores.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/trabajadores --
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
            isset($permisosPorAccion[$action]) ? [['mod' => 'trabajador', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new TrabajadorService(new TrabajadorRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = $servicio->listar();
                    echo json_encode(['ok' => true, 'msg' => 'Trabajadores obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $datos = $servicio->crear((string) ($input['tra_apellidos_nombres'] ?? ''), (string) ($input['tra_nro_dociden'] ?? ''), !empty($input['tra_estado']));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Trabajador registrado correctamente.', 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $datos = $servicio->actualizar((int) ($input['tra_id'] ?? 0), (string) ($input['tra_apellidos_nombres'] ?? ''), (string) ($input['tra_nro_dociden'] ?? ''), !empty($input['tra_estado']));
                    echo json_encode(['ok' => true, 'msg' => 'Trabajador actualizado correctamente.', 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $datos = $servicio->cambiarEstado((int) ($input['tra_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => $datos['estado'] === '1' ? 'Trabajador activado correctamente.' : 'Trabajador desactivado correctamente.', 'data' => $datos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $datos = $servicio->eliminar((int) ($input['tra_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Trabajador eliminado correctamente.', 'data' => $datos + ['puede_eliminar' => true]], JSON_UNESCAPED_UNICODE);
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
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones, 'puede_eliminar' => false]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Trabajador: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Trabajador: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
