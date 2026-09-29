<?php

namespace PortalIntranet\Controllers\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\DatosGeneralesColegioRepository;
use PortalIntranet\Services\PortalWeb\Configuracion\DatosGeneralesColegioService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Identidad legal del colegio (RUC, razón social, registro PJ, fecha de
 * fundación, estado) -- registro único en CDL_DATOS_GENERALES. Migrado
 * desde portal-intranet/Sistema_Seguridad/datos_generales_colegio.php +
 * api/datos_generales_colegio.php.
 *
 * No confundir con Identidad visual (AmbienteController/configuracion.php
 * viejo), que administra las columnas de contacto y logos de la misma
 * tabla -- ninguna columna se repite entre ambas.
 */
class DatosGeneralesColegioController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('datos_generales_colegio', 'view');

        $canEditDatosGeneralesColegio = hasPermission('datos_generales_colegio', 'edit');

        $pageTitle = 'Datos generales del colegio';
        $currentSection = 'portal_web';
        $currentSubsection = 'datos_generales_colegio';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/configuracion/datos_generales_colegio.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/portalweb/configuracion/datos_generales_colegio --
     * obtener/guardar. Migrado desde api/datos_generales_colegio.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisoRequerido = $action === 'guardar' ? 'edit' : 'view';

        requireApiPermission([['mod' => 'datos_generales_colegio', 'perm' => $permisoRequerido]]);

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $servicio = new DatosGeneralesColegioService(new DatosGeneralesColegioRepository(\DB::connect()));

            switch ($action) {
                case 'obtener':
                    $dto = $servicio->obtener();

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Datos generales obtenidos correctamente.', 'data' => $dto?->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                case 'guardar':
                    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                        http_response_code(405);
                        echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        break;
                    }

                    $input = $leerInput();
                    $dto = $servicio->guardar(
                        (string) ($input['cdl_ruc'] ?? ''),
                        (string) ($input['cdl_razon_social_sunat'] ?? ''),
                        (string) ($input['cdl_nombre'] ?? ''),
                        (string) ($input['cdl_registro_pj'] ?? ''),
                        !empty($input['cdl_fecha_fundacion']) ? (string) $input['cdl_fecha_fundacion'] : null,
                        !empty($input['cdl_estado'])
                    );

                    echo json_encode(
                        ['ok' => true, 'msg' => 'Datos generales del colegio actualizados correctamente.', 'data' => $dto->toArray()],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(
                ['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Datos generales del colegio: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Datos generales del colegio: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}
