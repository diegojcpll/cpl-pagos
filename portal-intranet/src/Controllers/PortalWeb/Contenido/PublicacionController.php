<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\PublicacionRepository;
use PortalIntranet\Services\PortalWeb\Contenido\PublicacionService;
use PortalIntranet\Repositories\PortalWeb\Contenido\ColegiadoSelectRepository;
use PortalIntranet\Services\PortalWeb\Contenido\ColegiadoSelectService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class PublicacionController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('publicaciones', 'view');

        // 2. Control de Permisos Granulares
        $canCreatePublicacion = hasPermission('publicaciones', 'create');
        $canEditPublicacion = hasPermission('publicaciones', 'edit');
        $canDuplicatePublicacion = hasPermission('publicaciones', 'duplicate');
        $canChangeStatusPublicacion = hasPermission('publicaciones', 'change_status');
        $canDeletePublicacion = hasPermission('publicaciones', 'delete');

        // 3. Variables de Vista
        $currentSection = 'contenido';
        $currentSubsection = 'publicaciones';
        $pageTitle = 'Publicaciones';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Inyección a la Vista
        $vista = VIEWS_PATH . '/portalWeb/contenido/publicaciones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/contenido/publicaciones --
     * listar/obtener/crear/editar/cambiar_estado/cambiar_estado_multiple/
     * duplicar/vista/eliminar/eliminar_multiple. Migrado desde
     * api/publicaciones.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'obtener' => 'view',
            'crear' => 'create',
            'editar' => 'edit',
            'cambiar_estado' => 'change_status',
            'cambiar_estado_multiple' => 'change_status',
            'duplicar' => 'duplicate',
            'eliminar' => 'delete',
            'eliminar_multiple' => 'delete',
        ];

        // Catálogos de solo lectura para el Consejo Directivo (Misión/Visión):
        // basta con poder crear O editar publicaciones -- igual que
        // api/colegiados_select.php exigía view/create/edit indistintamente.
        $accionesCatalogo = ['colegiados', 'cargos', 'periodos'];

        // 'vista' (contador público de lecturas) es la única acción sin guard.
        if ($action !== 'vista') {
            if (in_array($action, $accionesCatalogo, true)) {
                requireApiPermission([
                    ['mod' => 'publicaciones', 'perm' => 'create'],
                    ['mod' => 'publicaciones', 'perm' => 'edit'],
                ]);
            } elseif (isset($permisosPorAccion[$action])) {
                requireApiPermission([['mod' => 'publicaciones', 'perm' => $permisosPorAccion[$action]]]);
            } else {
                requireApiPermission();
            }
        }

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new PublicacionService(new PublicacionRepository(\DB::connect()));

            switch ($action) {
                case 'colegiados':
                    $servicioCatalogo = new ColegiadoSelectService(new ColegiadoSelectRepository(\DB::connect()));
                    echo json_encode(['ok' => true, 'data' => $servicioCatalogo->listarColegiados()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cargos':
                    $servicioCatalogo = new ColegiadoSelectService(new ColegiadoSelectRepository(\DB::connect()));
                    echo json_encode(['ok' => true, 'data' => $servicioCatalogo->listarCargos()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'periodos':
                    $servicioCatalogo = new ColegiadoSelectService(new ColegiadoSelectRepository(\DB::connect()));
                    echo json_encode(['ok' => true, 'data' => $servicioCatalogo->listarPeriodos()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar':
                    $data = $servicio->listar([
                        'tipo' => $_GET['tipo'] ?? '',
                        'estado' => $_GET['estado'] ?? '',
                        'q' => $_GET['q'] ?? '',
                        'orden' => $_GET['orden'] ?? 'fecha-desc',
                    ]);
                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
                    break;

                case 'obtener':
                    $pub = $servicio->obtener((int) ($_GET['id'] ?? 0));
                    echo json_encode($pub === null
                        ? ['ok' => false, 'msg' => 'Publicación no encontrada']
                        : ['ok' => true, 'data' => $pub], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $id = $servicio->crear($leerInput());
                    echo json_encode(['ok' => true, 'id' => $id, 'msg' => 'Publicación creada correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar':
                    $servicio->editar($leerInput());
                    echo json_encode(['ok' => true, 'msg' => 'Publicación actualizada correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $servicio->cambiarEstado((int) ($input['pub_id'] ?? 0), (string) ($input['pub_estado'] ?? ''));
                    echo json_encode(['ok' => true, 'estado' => $input['pub_estado'], 'msg' => 'Estado actualizado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado_multiple':
                    $input = $leerInput();
                    $ids = array_values(array_filter(array_map('intval', $input['ids'] ?? [])));
                    $filas = $servicio->cambiarEstadoMultiple($ids, (string) ($input['estado'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => "$filas publicación(es) actualizadas"], JSON_UNESCAPED_UNICODE);
                    break;

                case 'duplicar':
                    $input = $leerInput();
                    $id = $servicio->duplicar((int) ($input['pub_id'] ?? 0));
                    echo json_encode(['ok' => true, 'id' => $id, 'msg' => 'Publicación duplicada'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'vista':
                    $input = $leerInput();
                    $servicio->sumarVista((int) ($input['pub_id'] ?? 0));
                    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['pub_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Publicación eliminada'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_multiple':
                    $input = $leerInput();
                    $ids = array_values(array_filter(array_map('intval', $input['ids'] ?? []), fn ($v) => $v > 0));
                    if ($ids === []) {
                        echo json_encode(['ok' => false, 'msg' => 'Sin IDs'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $filas = $servicio->eliminarMultiple($ids);
                    echo json_encode(['ok' => true, 'msg' => "$filas publicación(es) eliminada(s)"], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => array_values($error->errores)[0] ?? $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('api/publicaciones.php: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud. (' . self::detalleError($error) . ')'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Publicaciones: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud. (' . self::detalleError($error) . ')'], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Causa técnica resumida para mostrarla junto al aviso genérico: quien administra el sitio puede copiarla
     * sin necesidad de abrir el error_log del servidor. Solo llega a usuarios con permiso sobre esta API.
     */
    private static function detalleError(\Throwable $error): string
    {
        $clase = (new \ReflectionClass($error))->getShortName();
        $texto = preg_replace('/\s+/', ' ', $error->getMessage());
        $texto = mb_substr(trim((string) $texto), 0, 200);

        return $clase . ': ' . $texto . ' @' . basename($error->getFile()) . ':' . $error->getLine();
    }
}
