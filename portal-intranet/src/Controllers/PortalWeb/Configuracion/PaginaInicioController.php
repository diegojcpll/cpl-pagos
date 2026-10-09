<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\PaginaInicioRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\PaginaInicioService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Página de inicio del portal. Una sola pantalla con cuatro pestañas:
 *  - Banners principales y Accesos rápidos (permiso del módulo accesos_rapidos;
 *    su API es BannerAccesoRapidoController::api);
 *  - Reconocimientos y Convenios (permiso del módulo pagina_inicio; su API es
 *    PaginaInicioController::api).
 *
 * Se conservan los dos módulos de permisos para que ningún cargo gane ni pierda
 * acceso: cada pestaña se muestra según el permiso que ya tenía.
 */
class PaginaInicioController
{
    /** Módulo de permisos que protege cada sección. */
    private const MODULO_POR_SECCION = [
        'accesos_rapidos' => 'accesos_rapidos',
        'reconocimientos' => 'pagina_inicio',
        'convenios' => 'pagina_inicio',
    ];

    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        requireLogin('/login_admin.php');

        $verBanners = hasPermission('accesos_rapidos', 'view');
        $verInicio = hasPermission('pagina_inicio', 'view');

        if (!$verBanners && !$verInicio) {
            requirePermission('pagina_inicio', 'view');
        }

        // Permisos de Banners y Accesos rápidos (módulo accesos_rapidos).
        $canCreateAcceso = hasPermission('accesos_rapidos', 'create');
        $canEditAcceso = hasPermission('accesos_rapidos', 'edit');
        $canDeleteAcceso = hasPermission('accesos_rapidos', 'delete');

        // Permiso de Reconocimientos y Convenios (módulo pagina_inicio).
        $canEditInicio = hasPermission('pagina_inicio', 'edit');

        $canVerPublicaciones = hasPermission('publicaciones', 'view');

        $pageTitle = 'Página de inicio';
        $currentSection = 'sistema';
        $currentSubsection = 'pagina_inicio';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/pagina_inicio.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET  /api/portalweb/configuracion/pagina_inicio?action=obtener_seccion&seccion=...
     * POST /api/portalweb/configuracion/pagina_inicio  (JSON)
     *      action=guardar_seccion     {seccion, activo, modo, cantidad, seleccionados}
     *      action=cambiar_visibilidad {seccion, activo}
     * Cada acción exige el permiso del módulo de la sección: ver para leer, editar para escribir.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $cuerpo = json_decode((string) file_get_contents('php://input'), true);
        $entrada = is_array($cuerpo) ? $cuerpo : $_POST;

        $action = trim((string) ($_GET['action'] ?? $entrada['action'] ?? ''));
        $seccion = trim((string) ($_GET['seccion'] ?? $entrada['seccion'] ?? ''));

        $esLectura = $action === 'obtener_seccion';
        $esEscritura = in_array($action, ['guardar_seccion', 'cambiar_visibilidad'], true);

        if (!$esLectura && !$esEscritura) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción no válida.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        $modulo = self::MODULO_POR_SECCION[$seccion] ?? null;

        if ($modulo === null) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'La sección indicada no es válida.'], JSON_UNESCAPED_UNICODE);

            return;
        }

        requireApiPermission([['mod' => $modulo, 'perm' => $esLectura ? 'view' : 'edit']], $esEscritura);

        try {
            $servicio = new PaginaInicioService(new PaginaInicioRepository(\DB::connect()));

            switch ($action) {
                case 'obtener_seccion':
                    echo json_encode(['success' => true, 'data' => $servicio->obtenerSeccion($seccion)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'guardar_seccion':
                    $estado = $servicio->guardarSeccion($seccion, $entrada);
                    echo json_encode(['success' => true, 'message' => 'Cambios guardados.', 'data' => $estado], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_visibilidad':
                    $servicio->cambiarVisibilidad($seccion, !empty($entrada['activo']));
                    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
                    break;
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Página de inicio: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo consultar o guardar la información.'], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Página de inicio: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo completar la operación.'], JSON_UNESCAPED_UNICODE);
        }
    }
}
