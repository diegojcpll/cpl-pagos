<?php

namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\TipoContenidoRepository;
use PortalIntranet\Services\PortalWeb\Contenido\TipoContenidoService;
use PortalIntranet\Shared\ValidationException;

/**
 * Catálogo de tipos de publicación -- sin vista propia (consumido por
 * Publicaciones y Nueva publicación). Migrado desde api/tipo_contenido.php.
 */
class TipoContenidoController
{
    /**
     * GET/POST /api/portalweb/contenido/tipo_contenido --
     * listar/obtener/campos/crear/editar/cambiar_estado/eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'crear' => 'create',
            'editar' => 'edit',
            'cambiar_estado' => 'edit',
            'eliminar' => 'delete',
        ];

        if (isset($permisosPorAccion[$action])) {
            requireApiPermission([['mod' => 'tipos_contenido', 'perm' => $permisosPorAccion[$action]]]);
        } else {
            requireApiPermission([
                ['mod' => 'tipos_contenido', 'perm' => 'view'],
                ['mod' => 'publicaciones', 'perm' => 'view'],
                ['mod' => 'publicaciones', 'perm' => 'create'],
                ['mod' => 'publicaciones', 'perm' => 'edit'],
            ]);
        }

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new TipoContenidoService(new TipoContenidoRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    echo json_encode(['ok' => true, 'data' => $servicio->listar()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'obtener':
                    $tipo = $servicio->obtener((int) ($_GET['id'] ?? 0));
                    echo json_encode($tipo === null
                        ? ['ok' => false, 'msg' => 'No encontrado']
                        : ['ok' => true, 'data' => $tipo], JSON_UNESCAPED_UNICODE);
                    break;

                case 'campos':
                    $tcId = (int) ($_GET['tc_id'] ?? 0);
                    if (!$tcId) {
                        echo json_encode(['ok' => false, 'msg' => 'tc_id requerido'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    echo json_encode(['ok' => true, 'data' => $servicio->campos($tcId)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $id = $servicio->crear(
                        (string) ($input['tc_nombre'] ?? ''),
                        (string) ($input['tc_slug'] ?? ''),
                        (string) ($input['tc_descripcion'] ?? ''),
                        isset($input['tc_estado']),
                        isset($input['tc_req_aprobacion']),
                        isset($input['tc_menu_publico']),
                        $input['campos'] ?? []
                    );
                    echo json_encode(['ok' => true, 'id' => $id, 'msg' => 'Tipo creado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar':
                    $input = $leerInput();
                    $servicio->editar(
                        (int) ($input['tc_id'] ?? 0),
                        (string) ($input['tc_nombre'] ?? ''),
                        (string) ($input['tc_slug'] ?? ''),
                        (string) ($input['tc_descripcion'] ?? ''),
                        !empty($input['tc_estado']),
                        !empty($input['tc_req_aprobacion']),
                        !empty($input['tc_menu_publico']),
                        $input['campos'] ?? []
                    );
                    echo json_encode(['ok' => true, 'msg' => 'Tipo actualizado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $id = (int) ($input['tc_id'] ?? 0);
                    if (!$id) {
                        echo json_encode(['ok' => false, 'msg' => 'ID requerido'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $estado = $servicio->cambiarEstado($id);
                    echo json_encode(['ok' => true, 'estado' => $estado ? 1 : 0], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $id = (int) ($input['tc_id'] ?? 0);
                    if (!$id) {
                        echo json_encode(['ok' => false, 'msg' => 'ID requerido'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $servicio->eliminar($id);
                    echo json_encode(['ok' => true, 'msg' => 'Tipo eliminado'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Accion no reconocida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => array_values($error->errores)[0] ?? $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            if (in_array((int) $error->getCode(), [23000, 1451], true)) {
                echo json_encode(['ok' => false, 'msg' => 'No se puede realizar la acción: este tipo de contenido o sus campos ya están siendo usados en publicaciones.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            error_log('Error de BD en Tipo de contenido: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Error de BD: ' . $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Tipo de contenido: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.'], JSON_UNESCAPED_UNICODE);
        }
    }
}
