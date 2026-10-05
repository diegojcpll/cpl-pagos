<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\AccesoRapidoRepository;
use PortalIntranet\Repositories\PortalWeb\Configuracion\BannerRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\AccesoRapidoService;
use PortalIntranet\Services\PortalWeb\Configuracion\BannerService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Banners del portal público (carrusel/pop-up) + accesos rápidos de la
 * página de inicio, con su selección de orden (portal_home_seleccion).
 * Migrado desde portal-intranet/Sistema_Seguridad/Banners_AccesosRapidos.php
 * + api/banners_accesos.php.
 *
 * Contrato JSON (campos success/message/data/ruta, en vez de ok/msg
 * como el resto de Controllers nuevos) conservado tal cual para no
 * romper Banners_AccesosRapidos.js.
 */
class BannerAccesoRapidoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('accesos_rapidos', 'view');

        $canCreateAcceso = hasPermission('accesos_rapidos', 'create');
        $canEditAcceso = hasPermission('accesos_rapidos', 'edit');
        $canDeleteAcceso = hasPermission('accesos_rapidos', 'delete');

        $pageTitle = 'Banners y accesos rápidos';
        $currentSection = 'sistema';
        $currentSubsection = 'accesos_rapidos';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/banners_accesos_rapidos.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/banners_accesos_rapidos --
     * listar_banners/crear_banner/editar_banner/cambiar_estado_banner/
     * eliminar_banner/subir_imagen/listar_accesos/crear_acceso/
     * editar_acceso/cambiar_estado_acceso/cambiar_orden_acceso/
     * eliminar_acceso. Migrado desde api/banners_accesos.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisoRequerido = match (true) {
            in_array($action, ['listar_banners', 'listar_accesos'], true) => 'view',
            in_array($action, ['crear_banner', 'crear_acceso', 'subir_imagen'], true) => 'create',
            in_array($action, ['editar_banner', 'editar_acceso', 'cambiar_estado_banner', 'cambiar_orden_banner', 'cambiar_estado_acceso', 'cambiar_orden_acceso'], true) => 'edit',
            in_array($action, ['eliminar_banner', 'eliminar_acceso'], true) => 'delete',
            default => 'view',
        };

        requireApiPermission([['mod' => 'accesos_rapidos', 'perm' => $permisoRequerido]]);

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $bannerServicio = new BannerService(new BannerRepository(\DB::connect()));
            $accesoServicio = new AccesoRapidoService(new AccesoRapidoRepository(\DB::connect()));

            switch ($action) {
                // ── BANNERS ──────────────────────────────────────
                case 'listar_banners':
                    echo json_encode(
                        ['success' => true, 'data' => $bannerServicio->listar([
                            'estado' => (string) ($_GET['estado'] ?? ''),
                            'tipo' => (string) ($_GET['tipo'] ?? ''),
                            'q' => (string) ($_GET['q'] ?? ''),
                        ])],
                        JSON_UNESCAPED_UNICODE
                    );
                    break;

                case 'crear_banner':
                    $input = $leerInput();
                    $bannerServicio->crear(
                        (string) ($input['nombre'] ?? ''),
                        (string) ($input['imagen'] ?? ''),
                        (string) ($input['tipo'] ?? ''),
                        (string) ($input['link'] ?? '')
                    );
                    echo json_encode(['success' => true, 'message' => 'Banner creado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar_banner':
                    $input = $leerInput();
                    $bannerServicio->actualizar(
                        (int) ($input['id'] ?? 0),
                        (string) ($input['nombre'] ?? ''),
                        (string) ($input['tipo'] ?? ''),
                        !empty($input['imagen']) ? (string) $input['imagen'] : null,
                        (string) ($input['link'] ?? '')
                    );
                    echo json_encode(['success' => true, 'message' => 'Banner actualizado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado_banner':
                    $input = $leerInput();
                    $bannerServicio->cambiarEstado((int) ($input['id'] ?? 0), (int) ($input['estado'] ?? 0));
                    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_orden_banner':
                    $input = $leerInput();
                    $bannerServicio->cambiarOrden((int) ($input['id'] ?? 0), (int) ($input['orden'] ?? 0));
                    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_banner':
                    $input = $leerInput();
                    $imagen = $bannerServicio->eliminar((int) ($input['id'] ?? 0));

                    // Solo tras confirmar el borrado en BD se elimina el
                    // archivo físico -- mismo orden que el original.
                    if ($imagen !== null) {
                        $rutaFisica = \BASE_DIR . '/' . $imagen;

                        if (file_exists($rutaFisica)) {
                            @unlink($rutaFisica);
                        }
                    }

                    echo json_encode(['success' => true, 'message' => 'Banner y archivo eliminados correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'subir_imagen':
                    $this->subirImagenBanner();
                    break;

                // ── ACCESOS RÁPIDOS ──────────────────────────────
                case 'listar_accesos':
                    echo json_encode(
                        ['success' => true, 'data' => $accesoServicio->listar([
                            'estado' => (string) ($_GET['estado'] ?? ''),
                            'q' => (string) ($_GET['q'] ?? ''),
                        ])],
                        JSON_UNESCAPED_UNICODE
                    );
                    break;

                case 'cambiar_orden_acceso':
                    $input = $leerInput();
                    $accesoServicio->cambiarOrden((int) ($input['id'] ?? 0), (int) ($input['orden'] ?? 0));
                    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado_acceso':
                    $input = $leerInput();
                    $accesoServicio->cambiarEstado((int) ($input['id'] ?? 0), (int) ($input['estado'] ?? 0));
                    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear_acceso':
                    $input = $leerInput();
                    $accesoServicio->crear(
                        (string) ($input['nombre'] ?? ''),
                        (string) ($input['link'] ?? ''),
                        (string) ($input['icono'] ?? '')
                    );
                    echo json_encode(['success' => true, 'message' => 'Acceso creado correctamente'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar_acceso':
                    $input = $leerInput();
                    $accesoServicio->actualizar(
                        (int) ($input['id'] ?? 0),
                        (string) ($input['nombre'] ?? ''),
                        (string) ($input['link'] ?? ''),
                        (string) ($input['icono'] ?? '')
                    );
                    echo json_encode(['success' => true, 'message' => 'Acceso actualizado'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_acceso':
                    $input = $leerInput();
                    $accesoServicio->eliminar((int) ($input['id'] ?? 0));
                    echo json_encode(['success' => true, 'message' => 'Acceso eliminado'], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Acción no válida: ' . $action], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Banners/Accesos rápidos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo consultar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Banners/Accesos rápidos: ' . $error->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Sube la imagen de un banner a uploads/banners/ (repo root, mismo
     * lugar que uploads/documentos y uploads/multimedia ya usan) y
     * devuelve la ruta relativa para guardarla en portal_banner.ban_imagen.
     */
    private function subirImagenBanner(): void
    {
        if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('No se subió ninguna imagen o superó el tamaño permitido. Error interno: ' . ($_FILES['imagen']['error'] ?? 'Desconocido'));
        }

        $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $permitidos = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $permitidos, true)) {
            throw new \RuntimeException('Formato no permitido. Solo JPG, PNG, WEBP');
        }

        $nombre = 'banner_' . time() . '.' . $ext;
        $dirDestino = \BASE_DIR . '/uploads/banners/';

        if (!is_dir($dirDestino) && !@mkdir($dirDestino, 0777, true)) {
            throw new \RuntimeException('Fallo al crear la carpeta destino. Revisa los permisos de: ' . $dirDestino);
        }

        $destino = $dirDestino . $nombre;

        if (!@move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
            $errorUpload = error_get_last();
            throw new \RuntimeException('Fallo al guardar la imagen en el disco. Error: ' . ($errorUpload['message'] ?? 'Revisa permisos'));
        }

        echo json_encode(['success' => true, 'ruta' => 'uploads/banners/' . $nombre], JSON_UNESCAPED_UNICODE);
    }
}
