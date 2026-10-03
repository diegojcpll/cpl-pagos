<?php
namespace PortalIntranet\Controllers\Colegiatura\Colegiado\MiembrosVitalicios;

use PortalIntranet\Repositories\Colegiatura\Colegiado\MiembrosVitalicios\MiembroVitalicioRepository;
use PortalIntranet\Services\Colegiatura\Colegiado\MiembrosVitalicios\MiembroVitalicioService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

class MiembrosVitaliciosController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('miembros_vitalicios', 'view');

        // 2. Permisos Granulares
        $canEditColegiado = hasPermission('miembros_vitalicios', 'edit');
        $canExportColegiado = hasPermission('miembros_vitalicios', 'export');

        // 3. Variables de Vista
        $pageTitle = 'Miembros vitalicios';
        $currentSection = 'colegiado';
        $currentSubsection = 'miembros_vitalicios';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiado/MiembrosVitalicios/miembros_vitalicios.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/colegiatura/colegiado/miembrosvitalicios/miembros_vitalicios --
     * listar/subir_documento/actualizar/exportar. Migrado desde
     * api/gestion_colegiado/miembros_vitalicios.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!isLoggedIn()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        // La acción "exportar" valida el permiso por separado más abajo
        // porque, a diferencia de las demás, no responde JSON sino un CSV.
        if (in_array($action, ['listar'], true) && !hasPermission('miembros_vitalicios', 'view')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para ver esta información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        if (in_array($action, ['actualizar', 'subir_documento'], true) && !hasPermission('miembros_vitalicios', 'edit')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para revisar solicitudes de colegiados.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        if ($action === 'exportar') {
            $this->exportar();
            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        try {
            $servicio = new MiembroVitalicioService(new MiembroVitalicioRepository());

            switch ($action) {
                case 'listar':
                    // Los documentos viven en assets/uploads/ de la raíz del dominio principal.
                    $resultado = $servicio->listar(MAIN_SITE_URL);

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Colegiados obtenidos correctamente.', 'data' => $resultado['colegiados'], 'total' => count($resultado['colegiados']), 'organos_aprobacion' => $resultado['organos']],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'subir_documento':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    $resultado = $servicio->subirDocumento($_FILES['documento'] ?? null, PROJECT_ROOT);

                    echo json_encode(
                        [
                            'ok' => true,
                            'msg' => 'Documento subido correctamente.',
                            'data' => [
                                // MAIN_SITE_URL es el dominio principal (donde se guardan los archivos); el front lo abre tal cual en una pestaña nueva.
                                'ruta' => MAIN_SITE_URL . $resultado['ruta_relativa'],
                                'ruta_relativa' => $resultado['ruta_relativa'],
                                'nombre' => $resultado['nombre'],
                            ],
                        ],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'actualizar':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    $inputJson = json_decode(file_get_contents('php://input'), true);
                    $input = is_array($inputJson) ? $inputJson : $_POST;

                    $resultado = $servicio->actualizar($input);

                    echo json_encode(['ok' => true, 'msg' => $resultado['mensaje'], 'data' => ['id' => $resultado['col_id'], 'decision' => $resultado['decision']]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Miembros Vitalicios: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Miembros Vitalicios: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }

    private function exportar(): void
    {
        if (!hasPermission('miembros_vitalicios', 'export')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para exportar esta información.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        $servicio = new MiembroVitalicioService(new MiembroVitalicioRepository());
        $filas = $servicio->listarParaExportar(trim((string) ($_GET['q'] ?? '')), trim((string) ($_GET['estado'] ?? '')));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=miembros_vitalicios_' . date('dmY') . '.csv');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($output, ['DNI/Doc.', 'Nombres', 'Apellido Paterno', 'Apellido Materno', 'Estado', 'Fecha de nacimiento', 'Email', 'Celular', 'Estado solicitud', 'Aprobado por', 'Fecha resolución', 'Documento de aprobación']);

        foreach ($filas as $fila) {
            fputcsv($output, [
                $fila['per_nro_dociden'], $fila['per_nombres'], $fila['per_ape_paterno'], $fila['per_ape_materno'],
                $fila['cat_nombre'], $fila['per_fecha_nacimiento'], $fila['per_email'], $fila['per_celular'],
                $fila['col_estado_solicitud_vitalicio'], $fila['col_aprobado_por'], $fila['col_fecha_vitalicio'], $fila['col_resolucion_vitalicio'],
            ]);
        }

        fclose($output);
    }
}