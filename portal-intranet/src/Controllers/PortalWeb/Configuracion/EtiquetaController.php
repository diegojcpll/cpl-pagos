<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\EtiquetaRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\EtiquetaService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Catálogo de etiquetas usadas al crear publicaciones. Migrado desde
 * portal-intranet/gestion_contenido/etiquetas.php + api/etiquetas.php.
 *
 * El JS de la vista (assets/js/contenido/contenido.js) también lo usa
 * nueva_publicacion.php como selector de etiquetas -- no se tocó ese
 * archivo, solo se actualizó ahí la URL de esta API.
 */
class EtiquetaController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('etiquetas', 'view');

        $canCreateEtiqueta = hasPermission('etiquetas', 'create');
        $canEditEtiqueta = hasPermission('etiquetas', 'edit');
        $canDeleteEtiqueta = hasPermission('etiquetas', 'delete');

        $pageTitle = 'Etiquetas';
        $currentSection = 'configuracion';
        $currentSubsection = 'etiquetas';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/etiquetas.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/etiquetas --
     * listar/crear/editar/cambiar_estado/eliminar. Migrado desde
     * api/etiquetas.php. Contrato JSON (campos eti_*, formas de
     * respuesta por acción) conservado tal cual para no afectar
     * assets/js/contenido/contenido.js.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisoRequerido = match ($action) {
            'crear' => 'create',
            'editar', 'cambiar_estado' => 'edit',
            'eliminar' => 'delete',
            default => 'view',
        };

        requireApiPermission([['mod' => 'etiquetas', 'perm' => $permisoRequerido]]);

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new EtiquetaService(new EtiquetaRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    echo json_encode(['ok' => true, 'data' => $servicio->listar()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $fila = $servicio->crear(
                        (string) ($input['eti_nombre'] ?? ''),
                        !empty($input['eti_estado']) ? 1 : 0
                    );

                    echo json_encode(
                        ['ok' => true, 'id' => $fila['eti_id'], 'msg' => 'Etiqueta creada correctamente'],
                        JSON_UNESCAPED_UNICODE
                    );
                    break;

                case 'editar':
                    $input = $leerInput();
                    $msg = $servicio->editar(
                        (int) ($input['eti_id'] ?? 0),
                        (string) ($input['eti_nombre'] ?? ''),
                        !empty($input['eti_estado']) ? 1 : 0
                    );

                    echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $nuevoEstado = $servicio->cambiarEstado((int) ($input['eti_id'] ?? 0));

                    echo json_encode(['ok' => true, 'estado' => $nuevoEstado], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['eti_id'] ?? 0));

                    echo json_encode(['ok' => true, 'msg' => 'Etiqueta eliminada correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Etiquetas: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Etiquetas: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.'], JSON_UNESCAPED_UNICODE);
        }
    }
}
