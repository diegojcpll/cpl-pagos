<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\MultimediaRepository;
use PortalIntranet\Services\PortalWeb\Contenido\MultimediaService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

class MultimediaController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('multimedia', 'view');

        // 2. Control de Permisos Granulares
        $canDeleteMultimedia = hasPermission('multimedia', 'delete');

        // 3. Variables de Vista
        $currentSection = 'contenido';
        $currentSubsection = 'multimedia';
        $pageTitle = 'Multimedia';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Inyección a la Vista
        $vista = VIEWS_PATH . '/portalWeb/contenido/multimedia.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/contenido/multimedia --
     * listar/subir/vincular/desvincular/eliminar/eliminar_multiple.
     * 'subir' es multipart/form-data. Migrado desde api/multimedia.php.
     */
    public function api(): void
    {
        // upload_max_filesize/post_max_size no se pueden cambiar en runtime
        // (PHP los evalúa antes de ejecutar el script); se dejan aquí solo
        // por continuidad con el original -- max_execution_time/max_input_time/
        // memory_limit sí tienen efecto y son los que realmente permiten
        // subir videos grandes sin timeout.
        @ini_set('upload_max_filesize', '5120M');
        @ini_set('post_max_size', '5120M');
        @ini_set('max_execution_time', '2700');
        @ini_set('max_input_time', '2700');
        @ini_set('memory_limit', '512M');

        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'subir' => 'create',
            'vincular' => 'edit',
            'desvincular' => 'edit',
            'portada' => 'edit',
            'eliminar' => 'delete',
            'eliminar_multiple' => 'delete',
        ];

        if (isset($permisosPorAccion[$action])) {
            requireApiPermission([['mod' => 'multimedia', 'perm' => $permisosPorAccion[$action]]]);
        } else {
            requireApiPermission();
        }

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new MultimediaService(
                new MultimediaRepository(\DB::connect()),
                UPLOAD_DIR,
                UPLOAD_URL
            );

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            switch ($action) {
                case 'listar':
                    $data = $servicio->listar(['tipo' => $_GET['tipo'] ?? '', 'q' => $_GET['q'] ?? '', 'etiqueta' => $_GET['etiqueta'] ?? '']);
                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
                    break;

                case 'subir':
                    if (empty($_FILES['archivo'])) {
                        echo json_encode(['ok' => false, 'msg' => 'No se recibió archivo'], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    $file = $_FILES['archivo'];

                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        $erroresSubida = [
                            UPLOAD_ERR_INI_SIZE => 'El vídeo supera el límite de peso permitido por el servidor (upload_max_filesize: ' . ini_get('upload_max_filesize') . ').',
                            UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite permitido en la petición.',
                            UPLOAD_ERR_PARTIAL => 'La subida se interrumpió y solo se transfirió una parte.',
                            UPLOAD_ERR_NO_FILE => 'No se seleccionó ningún archivo.',
                            UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal en el servidor.',
                            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el disco.',
                            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida.',
                        ];
                        echo json_encode(['ok' => false, 'msg' => $erroresSubida[$file['error']] ?? ('Error al subir: código ' . $file['error'])], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    $pubId = !empty($_POST['pub_id']) ? (int) $_POST['pub_id'] : null;
                    $resultado = $servicio->subir($file, $pubId);
                    echo json_encode(['ok' => true, ...$resultado, 'msg' => 'Archivo subido correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'vincular':
                    $input = $leerInput();
                    $servicio->vincular((int) ($input['med_id'] ?? 0), (int) ($input['pub_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Vinculado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'desvincular':
                    $input = $leerInput();
                    $servicio->desvincular((int) ($input['med_id'] ?? 0), (int) ($input['pub_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Desvinculado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'portada':
                    $input = $leerInput();
                    $servicio->marcarPortada((int) ($input['pub_id'] ?? 0), (int) ($input['med_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Portada actualizada'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $medId = (int) ($input['med_id'] ?? 0);
                    if (!$medId) {
                        echo json_encode(['ok' => false, 'msg' => 'ID requerido'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $servicio->eliminar($medId);
                    echo json_encode(['ok' => true, 'msg' => 'Archivo eliminado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_multiple':
                    $input = $leerInput();
                    $ids = array_values(array_filter(array_map('intval', $input['ids'] ?? []), fn ($v) => $v > 0));
                    if ($ids === []) {
                        echo json_encode(['ok' => false, 'msg' => 'Sin IDs'], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    echo json_encode(['ok' => true, 'msg' => $servicio->eliminarVarios($ids)], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida'], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => array_values($error->errores)[0] ?? $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\RuntimeException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de BD en Multimedia: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud. (' . self::detalleError($error) . ')'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Multimedia: ' . $error->getMessage());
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
