<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Support\View;

use PortalIntranet\Repositories\PortalWeb\Contenido\BolsaLaboralRepository;
use PortalIntranet\Services\PortalWeb\Contenido\BolsaLaboralService;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class BolsaLaboralController
{
    private BolsaLaboralRepository $repository;

    public function __construct() {
        $this->repository = new BolsaLaboralRepository();
    }

    public function index() {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';
        if (!function_exists('requireLogin')) die("Error: auth.php no cargado");
        requireLogin('/login_admin.php');
        // Sin bolsa_laboral:view no se carga ni se envía ningún dato de la bolsa.
        requirePermission('bolsa_laboral', 'view');

        $canViewOferta = hasPermission('bolsa_laboral', 'view');
        $canCreateOferta = hasPermission('bolsa_laboral', 'create');
        $canEditOferta = hasPermission('bolsa_laboral', 'edit');
        $canDeleteOferta = hasPermission('bolsa_laboral', 'delete');
        $canExportOferta = hasPermission('bolsa_laboral', 'export');

        $flash = $_SESSION['flash_bolsa'] ?? null;
        unset($_SESSION['flash_bolsa']);

        $tiposPermitidos = ['Tiempo Completo', 'Medio Tiempo', 'Prácticas', 'Freelance', 'Temporal'];
        $estadosPermitidos = ['Activa', 'Inactiva', 'Cerrada'];

        $busqueda = trim($_GET['q'] ?? '');
        $filtroEstado = in_array(trim($_GET['estado'] ?? ''), $estadosPermitidos, true) ? trim($_GET['estado']) : '';
        $filtroTipo = in_array(trim($_GET['tipo'] ?? ''), $tiposPermitidos, true) ? trim($_GET['tipo']) : '';

        // Exportación CSV
        if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
            if (!$canExportOferta) {
                http_response_code(403);
                die('No tienes permiso para exportar.');
            }
            $this->exportarCsv($busqueda, $filtroTipo, $filtroEstado);
            exit;
        }

        $paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
        $porPagina = 6;
        $totalFiltrado = $this->repository->contarOfertas($busqueda, $filtroTipo, $filtroEstado);
        $totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
        $paginaActual = min($paginaActual, $totalPaginas);
        $offset = ($paginaActual - 1) * $porPagina;

        $estadisticas = $this->repository->obtenerEstadisticas();
        $rawOfertas = $this->repository->obtenerOfertas($busqueda, $filtroTipo, $filtroEstado, $porPagina, $offset);

        $ofertas = [];
        foreach ($rawOfertas as $row) {
            $row['id'] = (int) $row['id'];
            $row['destacado'] = (int) $row['destacado'];
            $row['estado_num'] = (int) $row['estado_num'];
            $row['empresa'] = $row['tipo'];
            $row['sector'] = '';
            $row['categoria'] = '';
            $row['jornada'] = $row['tipo'];
            $row['requisitos'] = [];
            $row['habilidades'] = [];
            $ofertas[] = $row;
        }

        $queryExportar = $_GET;
        $queryExportar['exportar'] = 'csv';
        unset($queryExportar['pagina']);
        $urlExportar = '?' . http_build_query($queryExportar);

        $pageTitle = 'Bolsa laboral';
        $currentSection = 'contenido';
        $currentSubsection = 'bolsa_laboral';

        $vista = VIEWS_PATH . '/portalWeb/contenido/bolsa_laboral.php';
        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/contenido/bolsa_laboral --
     * listar/obtener/crear(_oferta)/editar(_oferta)/guardar/eliminar(_oferta).
     * Migrado desde api/bolsa_laboral_api.php. Contrato de respuesta especial:
     * {ok, success, type, message, redirect, ...extra} + flash de sesión +
     * fallback de redirect para el <form> nativo (no-AJAX) del panel.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        $accion = $_REQUEST['action'] ?? $_REQUEST['accion'] ?? '';

        // Cada acción exige su propio permiso (antes bastaba con tener sesión).
        // Las que modifican datos solo se aceptan por POST; un GET que borra se
        // puede disparar desde otro sitio con un simple enlace.
        $esEscritura = $accion !== '' && !in_array($accion, ['listar', 'obtener'], true);
        $permisoRequerido = match ($accion) {
            'crear', 'crear_oferta' => 'create',
            'editar', 'editar_oferta' => 'edit',
            'guardar' => ((int) ($_POST['ol_id'] ?? 0)) > 0 ? 'edit' : 'create',
            'eliminar', 'eliminar_oferta' => 'delete',
            default => 'view',
        };
        requireApiPermission([['mod' => 'bolsa_laboral', 'perm' => $permisoRequerido]], $esEscritura && $permisoRequerido !== 'view');

        $servicio = new BolsaLaboralService($this->repository);
        $projectRoot = PROJECT_ROOT;

        try {
            switch ($accion) {
                case 'listar':
                    $busqueda = trim((string) ($_GET['q'] ?? ''));
                    $filtroEstado = trim((string) ($_GET['estado'] ?? ''));
                    $filtroTipo = trim((string) ($_GET['tipo'] ?? $_GET['modalidad'] ?? ''));
                    $paginaActual = max(1, (int) ($_GET['pagina'] ?? 1));
                    $porPagina = max(1, min(50, (int) ($_GET['por_pagina'] ?? 10)));

                    $resultado = $servicio->listar($busqueda, $filtroTipo, $filtroEstado, $paginaActual, $porPagina);

                    $this->responder(true, 'Listado obtenido correctamente.', [
                        'data' => $resultado['data'],
                        'pagination' => $resultado['pagination'],
                    ]);
                    break;

                case 'obtener':
                    $id = (int) ($_GET['id'] ?? $_GET['ol_id'] ?? 0);
                    $oportunidad = $servicio->obtener($id);
                    $this->responder(true, 'Oportunidad obtenida correctamente.', ['data' => $oportunidad]);
                    break;

                case 'crear':
                case 'editar':
                case 'guardar':
                case 'crear_oferta':
                case 'editar_oferta':
                    $archivoImagen = $this->archivoSubido(['ol_imagen', 'imagen', 'logo']);
                    $archivoPdf = $this->archivoSubido(['ol_archivo', 'archivo_pdf', 'pdf', 'archivo']);

                    $resultado = $servicio->guardar($_POST, $archivoImagen, $archivoPdf, $projectRoot);

                    $this->responder(true, $resultado['mensaje'], ['id' => $resultado['id']]);
                    break;

                case 'eliminar':
                case 'eliminar_oferta':
                    $id = (int) ($_POST['ol_id'] ?? $_POST['oferta_id'] ?? $_GET['id'] ?? 0);
                    $servicio->eliminar($id, $projectRoot);
                    $this->responder(true, 'Oportunidad laboral eliminada correctamente.');
                    break;

                default:
                    $this->responder(false, 'Acción no válida.', [
                        'acciones_permitidas' => ['listar', 'obtener', 'crear', 'editar', 'guardar', 'eliminar'],
                    ], 400);
            }
        } catch (ValidationException $error) {
            $this->responder(false, $error->getMessage(), [], 422);
        } catch (RegistroNoEncontradoException $error) {
            $this->responder(false, $error->getMessage(), [], 404);
        } catch (\Throwable $error) {
            error_log('Error inesperado en BolsaLaboralController::api: ' . $error->getMessage());
            $this->responder(false, 'Ocurrió un error inesperado. Intenta nuevamente.', [], 500);
        }
    }

    /** @param array<int,string> $inputNames @return array{name:string,tmp_name:string,error:int,size:int}|null */
    private function archivoSubido(array $inputNames): ?array
    {
        foreach ($inputNames as $inputName) {
            if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName])) {
                return $_FILES[$inputName];
            }
        }

        return null;
    }

    private function quiereJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return stripos($accept, 'application/json') !== false
            || strtolower($requestedWith) === 'xmlhttprequest'
            || isset($_GET['json']);
    }

    /** Solo se acepta una ruta relativa que empiece con un único "/" -- evita open redirect vía protocol-relative ("//evil.com") u otro esquema ("javascript:", "data:"). */
    private function obtenerRedirectSeguro(): string
    {
        $redirect = trim((string) ($_POST['redirect_to'] ?? $_GET['redirect_to'] ?? ''));

        $esRelativoSeguro = $redirect !== ''
            && $redirect[0] === '/'
            && !str_starts_with($redirect, '//')
            && !preg_match('#^/\\\\#', $redirect)
            && !preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*:#', $redirect);

        if (!$esRelativoSeguro) {
            return (defined('INTRANET_BASE') ? INTRANET_BASE : '') . '/bolsa_laboral';
        }

        return $redirect;
    }

    /** @param array<string,mixed> $extra */
    private function responder(bool $ok, string $mensaje, array $extra = [], int $status = 200): void
    {
        $_SESSION['flash_bolsa'] = [
            'tipo' => $ok ? 'success' : 'error',
            'mensaje' => $mensaje,
        ];

        $payload = array_merge([
            'ok' => $ok,
            'success' => $ok,
            'type' => $ok ? 'success' : 'error',
            'message' => $mensaje,
            'redirect' => $this->obtenerRedirectSeguro(),
        ], $extra);

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$this->quiereJson() && isset($_POST['redirect_to'])) {
            header('Location: ' . $this->obtenerRedirectSeguro());
            exit;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function exportarCsv($busqueda, $filtroTipo, $filtroEstado) {
        $ofertas = $this->repository->obtenerOfertas($busqueda, $filtroTipo, $filtroEstado);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="oportunidad_laboral_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID', 'Nombre', 'Descripción', 'Ubicación', 'Tipo', 'Imagen', 'Archivo PDF', 'Enlace', 'Destacado', 'Estado', 'Fecha publicación', 'Fecha finalización']);

        foreach ($ofertas as $fila) {
            fputcsv($out, [
                $fila['id'], $fila['titulo'], $fila['descripcion'], $fila['ubicacion'], $fila['tipo'],
                $fila['imagen'], $fila['archivo_pdf'], $fila['url_oficial'],
                (int) $fila['destacado'] === 1 ? 'Sí' : 'No', $fila['estado'],
                $fila['fecha_publicacion'], $fila['fecha_finalizacion'],
            ]);
        }
        fclose($out);
    }
}