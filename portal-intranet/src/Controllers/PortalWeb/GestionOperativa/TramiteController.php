<?php
namespace PortalIntranet\Controllers\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TramiteRepository;
use PortalIntranet\Services\PortalWeb\GestionOperativa\TramiteService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class TramiteController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('tramites', 'view');

        // 2. Permisos Granulares (Flujo de aprobación)
        $canReviewTramites = hasPermission('tramites', 'review');
        $canApproveTramites = hasPermission('tramites', 'approve');
        $canRejectTramites = hasPermission('tramites', 'reject');
        $canObserveTramites = hasPermission('tramites', 'observe');
        $canDeleteTramites = hasPermission('tramites', 'delete');

        // 3. Variables de Vista
        $pageTitle = 'Trámites';
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'tramites';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tramites.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/gestionoperativa/tramites --
     * listar/detalle/gestionar(en_revision,aceptar,rechazar,observar)/eliminar.
     * Migrado desde api/tramites.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
            return;
        }

        $action = $_REQUEST['action'] ?? '';

        $accionesPorPermiso = [
            'view' => ['listar', 'detalle'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('tramites', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                return;
            }
        }

        try {
            $pdo = \DB::connect();
            $deudaRepo = new \PortalIntranet\Repositories\Pagos\DeudaRepository($pdo);
            $catalogoPagos = new \PortalIntranet\Repositories\Pagos\CatalogoRepository($pdo);
            $registrador = new \PortalIntranet\Services\Pagos\RegistrarPagoService($deudaRepo, new \PortalIntranet\Repositories\Pagos\PagoRepository($pdo));
            $servicio = new TramiteService(
                new TramiteRepository($pdo),
                $registrador,
                $deudaRepo,
                new \PortalIntranet\Services\Colegiatura\Colegiatura\Constancias\CobroConstanciaService($deudaRepo, $catalogoPagos, $registrador),
                $catalogoPagos
            );

            switch ($action) {
                case 'listar':
                    $resultado = $servicio->listar();
                    echo json_encode(['ok' => true, 'data' => $resultado['data'], 'stats' => $resultado['stats'], 'formas_pago' => $resultado['formas_pago']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'detalle':
                    $data = $servicio->detalle((int) ($_GET['id'] ?? 0));
                    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'gestionar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $traId = (int) ($input['tra_id'] ?? 0);
                    $comentario = trim((string) ($input['comentario'] ?? ''));
                    $nuevoEstado = $servicio->gestionar($traId, (string) ($input['accion'] ?? ''), $comentario, (string) ($input['fp_codigo'] ?? ''), (string) ($input['referencia'] ?? ''));

                    // Se responde YA y el aviso por correo al solicitante se envía después, en segundo plano.
                    $notificador = new \PortalIntranet\Services\Correo\NotificadorEstadoService();
                    $notificador->registrarSeguimiento($traId, $nuevoEstado, $comentario);
                    $aviso = $notificador->prepararTramite($traId, $nuevoEstado, $comentario);
                    \PortalIntranet\Support\RespuestaTemprana::json(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Trámite actualizado correctamente.']);
                    $notificador->enviar($aviso);
                    return;

                case 'eliminar':
                    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
                    $servicio->eliminar((int) ($input['tra_id'] ?? 0), PROJECT_ROOT);

                    echo json_encode(['ok' => true, 'msg' => 'Trámite eliminado correctamente.']);
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            }
        } catch (ValidationException $error) {
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage()]);
        } catch (\Throwable $error) {
            http_response_code(500);
            error_log('api/tramites: ' . $error->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
        }
    }

    /**
     * GET /api/portalweb/gestionoperativa/tramites_adjuntos?id=N[&i=K] --
     * descarga el adjunto número K (1, 2...) del trámite o, sin «i», todos en un ZIP.
     */
    public function descargarAdjuntos(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!isLoggedIn() || !hasPermission('tramites', 'view')) {
            http_response_code(403);
            echo 'No tienes permisos para descargar estos archivos.';
            return;
        }

        $id = (int) ($_GET['id'] ?? 0);
        $indice = (int) ($_GET['i'] ?? 0);

        try {
            $servicio = new TramiteService(new TramiteRepository(\DB::connect()));
            $datos = $servicio->archivosParaDescarga($id);
            $archivos = $datos['archivos'];

            if ($archivos === []) {
                http_response_code(404);
                echo 'El trámite no tiene archivos adjuntos.';
                return;
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            if ($indice > 0) {
                $ruta = $archivos[$indice - 1] ?? null;

                if ($ruta === null) {
                    http_response_code(404);
                    echo 'El archivo no existe.';
                    return;
                }

                $nombre = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', basename($ruta)) ?: 'adjunto';
                header('Content-Type: ' . (mime_content_type($ruta) ?: 'application/octet-stream'));
                header('Content-Disposition: attachment; filename="' . $nombre . '"');
                header('Content-Length: ' . filesize($ruta));
                header('Cache-Control: no-store');
                header('X-Content-Type-Options: nosniff');
                readfile($ruta);
                return;
            }

            if (!class_exists('ZipArchive')) {
                http_response_code(500);
                echo 'La extensión ZIP no está disponible en el servidor.';
                return;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'tr_zip_');
            $zip = new \ZipArchive();
            if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
                http_response_code(500);
                echo 'No se pudo crear el archivo ZIP.';
                return;
            }

            $usados = [];
            foreach ($archivos as $ruta) {
                $base = basename($ruta);
                $nombre = $base;
                $n = 1;
                while (isset($usados[strtolower($nombre)])) {
                    $n++;
                    $nombre = pathinfo($base, PATHINFO_FILENAME) . '_' . $n . '.' . pathinfo($base, PATHINFO_EXTENSION);
                }
                $usados[strtolower($nombre)] = true;
                $zip->addFile($ruta, $nombre);
            }
            $zip->close();

            $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $datos['titulo']), '_');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="Tramite_' . $datos['id'] . ($slug !== '' ? '_' . substr($slug, 0, 40) : '') . '.zip"');
            header('Content-Length: ' . filesize($tmp));
            header('Cache-Control: no-store');
            readfile($tmp);
            @unlink($tmp);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo $error->getMessage();
        } catch (\Throwable $error) {
            http_response_code(500);
            error_log('tramites_adjuntos [' . get_class($error) . ']: ' . $error->getMessage());
            echo 'Ocurrió un error al preparar la descarga.';
        }
    }
}
