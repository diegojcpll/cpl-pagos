<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PortalIntranet\Repositories\Pagos\Administrar\ConfigMoraRepository;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\CierreCajaRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Services\Pagos\Administrar\ConfigMoraService;
use PortalIntranet\Services\Pagos\CierreCajaService;
use PortalIntranet\Services\Pagos\MoraService;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado: Moras y multas, Recalcular habilitación y Cierre de caja.
 * Migrado desde api/pagos_avanzado.php + api/exportar_habilitacion.php +
 * portal-admin/pagos/{moras_multas,recalcular_habilitacion,cierre_caja}.php.
 * La lógica vive en MoraService y CierreCajaService.
 *
 * Cada pantalla tiene su propio módulo de permisos (moras_multas,
 * recalcular_habilitacion, cierre_caja). La lista de morosidad la usan
 * Moras y multas y Recalcular habilitación, así que esas acciones de
 * lectura aceptan cualquiera de los dos permisos de "ver".
 */
class PagosAvanzadoController
{
    public function morasMultas(): void
    {
        $this->pantalla('moras_multas', 'moras_multas', 'Configuración de moras y multas', 'moras_multas', [
            'canGenerarMulta' => ['moras_multas', 'generate'],
            'canConfigurar' => ['moras_multas', 'configure'],
        ]);
    }

    public function recalcularHabilitacion(): void
    {
        $this->pantalla('recalcular_habilitacion', 'recalcular_habilitacion', 'Recalcular habilitación', 'recalcular_habilitacion', [
            'canRecalcular' => ['recalcular_habilitacion', 'recalculate'],
        ]);
    }

    public function cierreCaja(): void
    {
        $this->pantalla('cierre_caja', 'cierre_caja', 'Cierre de caja', 'cierre_caja', [
            'canRegistrarCierre' => ['cierre_caja', 'register'],
        ]);
    }

    /**
     * @param array<string,array{0:string,1:string}> $banderas variable => [módulo, acción]
     */
    private function pantalla(string $modulo, string $subseccion, string $titulo, string $vista, array $banderas): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission($modulo, 'view');

        $pageTitle = $titulo;
        $currentSection = 'Pagos';
        $currentSubsection = $subseccion;

        foreach ($banderas as $variable => [$mod, $accion]) {
            $$variable = hasPermission($mod, $accion);
        }

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $archivo = VIEWS_PATH . '/pagos/colegiado/' . $vista . '.php';

        if (!file_exists($archivo)) {
            die("Error crítico: No se encuentra la vista en $archivo");
        }

        View::render($archivo, get_defined_vars());
    }

    private function servicioMora(\PDO $pdo, BitacoraRepository $bitacora): MoraService
    {
        return new MoraService(
            new ColegiadoPagoRepository($pdo),
            new DeudaRepository($pdo),
            new CatalogoRepository($pdo),
            $bitacora
        );
    }

    /**
     * GET/POST /api/pagos/colegiado/avanzado -- config_mora/listar_mora/
     * deudas_vencidas/historial_habilitacion/guardar_config_mora/
     * generar_multa/recalcular_habilitacion/recalcular_todos/
     * totales_fecha/listar_cierres/registrar_cierre.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $verMora = [['mod' => 'moras_multas', 'perm' => 'view'], ['mod' => 'recalcular_habilitacion', 'perm' => 'view']];

        $permisosPorAccion = [
            'config_mora' => $verMora,
            'listar_mora' => $verMora,
            'deudas_vencidas' => $verMora,
            'historial_habilitacion' => $verMora,
            'guardar_config_mora' => [['mod' => 'moras_multas', 'perm' => 'configure']],
            // Mantenimiento de la tabla config_mora
            'listar_ajustes_mora' => [['mod' => 'moras_multas', 'perm' => 'view']],
            'crear_ajuste_mora' => [['mod' => 'moras_multas', 'perm' => 'configure']],
            'editar_ajuste_mora' => [['mod' => 'moras_multas', 'perm' => 'configure']],
            'estado_ajuste_mora' => [['mod' => 'moras_multas', 'perm' => 'configure']],
            'eliminar_ajuste_mora' => [['mod' => 'moras_multas', 'perm' => 'configure']],
            'generar_multa' => [['mod' => 'moras_multas', 'perm' => 'generate']],
            'recalcular_habilitacion' => [['mod' => 'recalcular_habilitacion', 'perm' => 'recalculate']],
            'recalcular_todos' => [['mod' => 'recalcular_habilitacion', 'perm' => 'recalculate']],
            'totales_fecha' => [['mod' => 'cierre_caja', 'perm' => 'view']],
            'listar_cierres' => [['mod' => 'cierre_caja', 'perm' => 'view']],
            'registrar_cierre' => [['mod' => 'cierre_caja', 'perm' => 'register']],
        ];

        requireApiPermission(
            $permisosPorAccion[$action] ?? [],
            in_array($action, ['guardar_config_mora', 'generar_multa', 'recalcular_habilitacion', 'recalcular_todos', 'registrar_cierre', 'crear_ajuste_mora', 'editar_ajuste_mora', 'estado_ajuste_mora', 'eliminar_ajuste_mora'], true)
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            return is_array($inputJson) ? $inputJson : $_POST;
        };

        try {
            $pdo = \DB::connect();
            $usuId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            $bitacora = new BitacoraRepository($pdo);
            $mora = $this->servicioMora($pdo, $bitacora);
            $cierre = new CierreCajaService(new CierreCajaRepository($pdo), new CatalogoRepository($pdo), $bitacora);
            $ajustes = new ConfigMoraService(new ConfigMoraRepository($pdo), $bitacora, (bool) ($mora->config()['multa_desde_uit'] ?? false));

            switch ($action) {
                case 'listar_mora':
                    $data = $mora->listarMorosidad();
                    echo json_encode(['ok' => true, 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'deudas_vencidas':
                    $data = $mora->deudasVencidas((int) ($_GET['per_id'] ?? 0));
                    echo json_encode(['ok' => true, 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'historial_habilitacion':
                    $data = $mora->historialHabilitacion((int) ($_GET['col_id'] ?? 0));
                    echo json_encode(['ok' => true, 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'config_mora':
                    echo json_encode(['ok' => true, 'data' => $mora->config()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'guardar_config_mora':
                    $input = $leerInput();
                    $cfg = $mora->guardarConfig(
                        (float) ($input['tolerancia'] ?? 0),
                        (float) ($input['limite'] ?? 0),
                        (float) ($input['multa'] ?? 0),
                        $usuId
                    );
                    echo json_encode(['ok' => true, 'msg' => 'Configuración guardada.', 'data' => $cfg], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_ajustes_mora':
                    echo json_encode(['ok' => true, 'data' => $ajustes->listar()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear_ajuste_mora':
                    $ajustes->crear($leerInput(), $usuId);
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Ajuste registrado correctamente.'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'editar_ajuste_mora':
                    $input = $leerInput();
                    $ajustes->editar((string) ($input['clave'] ?? ''), $input, $usuId);
                    echo json_encode(['ok' => true, 'msg' => 'Ajuste actualizado correctamente.'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'estado_ajuste_mora':
                    $input = $leerInput();
                    $activo = $ajustes->cambiarEstado((string) ($input['clave'] ?? ''), $usuId);
                    echo json_encode(['ok' => true, 'msg' => $activo ? 'Ajuste activado.' : 'Ajuste desactivado: se usa el valor del Reglamento.', 'data' => ['activo' => $activo]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_ajuste_mora':
                    $input = $leerInput();
                    $ajustes->eliminar((string) ($input['clave'] ?? ''), $usuId);
                    echo json_encode(['ok' => true, 'msg' => 'Ajuste eliminado correctamente.'], JSON_UNESCAPED_UNICODE);
                    break;

                case 'generar_multa':
                    $input = $leerInput();
                    $deuId = $mora->generarMulta((int) ($input['per_id'] ?? 0), $usuId);
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Multa generada correctamente.', 'data' => ['deu_id' => $deuId]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'recalcular_habilitacion':
                    $input = $leerInput();
                    $resultado = $mora->recalcularHabilitacion((int) ($input['col_id'] ?? 0), $usuId);
                    echo json_encode(['ok' => true, 'msg' => 'Habilitación recalculada.', 'data' => $resultado], JSON_UNESCAPED_UNICODE);
                    break;

                case 'recalcular_todos':
                    $resultado = $mora->recalcularTodos($usuId);
                    echo json_encode(['ok' => true, 'msg' => 'Habilitación recalculada para todos los colegiados.', 'data' => $resultado], JSON_UNESCAPED_UNICODE);
                    break;

                case 'totales_fecha':
                    $fecha = (string) ($_REQUEST['fecha'] ?? date('Y-m-d'));
                    echo json_encode(['ok' => true, 'data' => $cierre->totalesParaFecha($fecha)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_cierres':
                    $data = array_map(static fn ($dto) => $dto->toArray(), $cierre->listar());
                    echo json_encode(['ok' => true, 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'registrar_cierre':
                    $input = $leerInput();
                    $detalle = is_array($input['detalle'] ?? null) ? $input['detalle'] : [];
                    $dto = $cierre->registrar(
                        (string) ($input['cc_fecha'] ?? ''),
                        !empty($input['tra_id']) ? (int) $input['tra_id'] : null,
                        $detalle,
                        (string) ($input['cc_observacion'] ?? ''),
                        $usuId
                    );
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Cierre de caja registrado correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(
                ['ok' => false, 'msg' => (count($error->errores) === 1 ? (string) array_values($error->errores)[0] : $error->getMessage()), 'errors' => $error->errores],
                JSON_UNESCAPED_UNICODE
            );
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Moras / Habilitación / Cierre de caja: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Moras / Habilitación / Cierre de caja: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * GET /recalcular_habilitacion/exportar?q=&discrepancias=1&estado= --
     * descarga el padrón de habilitación en .xlsx con los filtros de la pantalla.
     */
    public function exportarHabilitacion(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('recalcular_habilitacion', 'view');

        $pdo = \DB::connect();
        $servicio = $this->servicioMora($pdo, new BitacoraRepository($pdo));

        // Mismo filtro que recalcular_habilitacion.js
        $normalizar = static function (string $texto): string {
            $texto = mb_strtolower($texto, 'UTF-8');

            return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        };

        $q = $normalizar(trim((string) ($_GET['q'] ?? '')));
        $soloDiscrepancias = (string) ($_GET['discrepancias'] ?? '') === '1';
        $estado = (string) ($_GET['estado'] ?? '');

        $filas = array_values(array_filter(
            $servicio->listarMorosidad(),
            static function (array $f) use ($q, $soloDiscrepancias, $estado, $normalizar): bool {
                if ($soloDiscrepancias && !$f['desactualizado']) {
                    return false;
                }
                if ($estado !== '' && (string) $f['esthab_id'] !== $estado) {
                    return false;
                }

                return $q === '' || str_contains($normalizar($f['nombre'] . ' ' . $f['num_colegiatura']), $q);
            }
        ));

        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Habilitación');
        $hoja->setCellValue('A1', 'Padrón de habilitación de colegiados');
        $hoja->setCellValue('A2', 'Generado el ' . date('d/m/Y H:i') . ($soloDiscrepancias ? ' · solo estados desactualizados' : ''));
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $hoja->fromArray(
            ['Nº colegiatura', 'Nombre', 'Cuotas vencidas', 'Saldo vencido S/', 'Estado actual', 'Estado correcto', '¿Desactualizado?', 'Multa por mora pendiente'],
            null,
            'A4'
        );
        $hoja->getStyle('A4:H4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hoja->getStyle('A4:H4')->getFill()->setFillType('solid')->getStartColor()->setRGB('C90000');

        $fila = 5;
        foreach ($filas as $f) {
            $hoja->fromArray([
                $f['num_colegiatura'],
                $f['nombre'],
                $f['cuotas_vencidas'],
                $f['saldo_vencido'],
                $f['esthab_nombre'],
                in_array((int) $f['esthab_id'], [3, 5], true) ? $f['esthab_nombre'] : $f['estado_correcto'],
                $f['desactualizado'] ? 'Sí' : 'No',
                $f['multa_pendiente'] ? 'Sí' : 'No',
            ], null, 'A' . $fila);
            $fila++;
        }

        $hoja->getStyle('D5:D' . max(5, $fila))->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'H') as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }
        $hoja->setAutoFilter('A4:H' . max(4, $fila - 1));
        $hoja->freezePane('A5');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="habilitacion_' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: max-age=0');

        (new Xlsx($libro))->save('php://output');
    }
}
