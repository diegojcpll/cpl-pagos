<?php

namespace PortalIntranet\Controllers\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\ConceptoCobroRepository;
use PortalIntranet\Services\Pagos\Administrar\ConceptoCobroService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/** Migrado desde portal-intranet/pagos/conceptos_cobro.php + api/concepto_cobro.php. */
class ConceptoCobroController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('concepto_cobro', 'view');

        $canCreateConceptoCobro = hasPermission('concepto_cobro', 'create');

        $pageTitle = 'Concepto de cobro';
        $currentSection = 'Pagos';
        $currentSubsection = 'concepto_cobro';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/administrar/conceptos_cobro.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/administrar/conceptos_cobro --
     * listar/crear/actualizar/cambiar_estado/eliminar.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar' => 'view',
            'crear' => 'create',
            'actualizar' => 'edit',
            'cambiar_estado' => 'change_status',
            'eliminar' => 'delete',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'concepto_cobro', 'perm' => $permisosPorAccion[$action]]] : [],
            $action !== 'listar' && $action !== ''
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        // Regla del Estatuto del concepto (concepto_regla); sin «rg_activa» en la petición no se toca
        $leerRegla = static fn (array $input): array => array_key_exists('rg_activa', $input) ? [
            'activa' => !empty($input['rg_activa']),
            'pct_uit' => $input['rg_pct_uit'] ?? '',
            'pct_nacional' => $input['rg_pct_nacional'] ?? '',
            'base' => $input['rg_base'] ?? '',
        ] : [];

        try {
            $servicio = new ConceptoCobroService(new ConceptoCobroRepository(\DB::connect()));

            switch ($action) {
                case 'listar':
                    $datos = array_map(static fn ($dto) => $dto->toArray(), $servicio->listar());
                    echo json_encode(['ok' => true, 'msg' => 'Conceptos de cobro obtenidos correctamente.', 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear':
                    $input = $leerInput();
                    $dto = $servicio->crear(
                        (string) ($input['conc_codigo'] ?? ''),
                        (string) ($input['conc_nombre'] ?? ''),
                        (string) ($input['conc_descripcion'] ?? ''),
                        !empty($input['conc_afecto_igv']),
                        $leerRegla($input)
                    );
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Concepto de cobro registrado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'actualizar':
                    $input = $leerInput();
                    $dto = $servicio->actualizar(
                        (int) ($input['conc_id'] ?? 0),
                        (string) ($input['conc_codigo'] ?? ''),
                        (string) ($input['conc_nombre'] ?? ''),
                        (string) ($input['conc_descripcion'] ?? ''),
                        !empty($input['conc_afecto_igv']),
                        $leerRegla($input)
                    );
                    echo json_encode(['ok' => true, 'msg' => 'Concepto de cobro actualizado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'cambiar_estado':
                    $input = $leerInput();
                    $dto = $servicio->cambiarEstado((int) ($input['conc_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => $dto->activo ? 'Concepto de cobro activado correctamente.' : 'Concepto de cobro desactivado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar':
                    $input = $leerInput();
                    $servicio->eliminar((int) ($input['conc_id'] ?? 0));
                    echo json_encode(['ok' => true, 'msg' => 'Concepto de cobro eliminado correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Concepto de cobro: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Concepto de cobro: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
