<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\Administrar\PersonaRepository;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\ComprobanteRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\DeudaSolicitudRepository;
use PortalIntranet\Services\Pagos\Colegiado\DeudaSolicitudService;
use PortalIntranet\Repositories\Pagos\DeudorRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Services\Pagos\Administrar\PersonaService;
use PortalIntranet\Services\Pagos\Colegiado\GestionPagosColegiadoService;
use PortalIntranet\Services\Pagos\ComprobanteService;
use PortalIntranet\Services\Pagos\CuotasAutomaticas;
use PortalIntranet\Services\Pagos\TrabajadorActual;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\View;

/**
 * Maestro/detalle: colegiados -> sus deudas y pagos. Migrado desde
 * portal-intranet/pagos/colegiados.php + api/colegiado_pago.php. La
 * lógica de negocio (crear deuda, registrar pago con su transacción)
 * vive en PortalIntranet\Services\Pagos\Colegiado\GestionPagosColegiadoService.
 */
class ColegiadoPagoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $canCrearDeuda = hasPermission('colegiado_pago', 'create');
        $canEliminarDeuda = hasPermission('colegiado_pago', 'delete');
        $canRegistrarPago = hasPermission('colegiado_pago', 'register_payment');

        $pageTitle = 'Gestionar pagos del colegiado';
        $currentSection = 'Pagos';
        $currentSubsection = 'colegiado_pago';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/colegiados.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET/POST /api/pagos/colegiado/colegiados --
     * listar_colegiados/listar_por_colegiado/catalogos/crear_deuda/
     * eliminar_deuda/registrar_pago. Migrado desde api/colegiado_pago.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        $action = trim((string) ($_REQUEST['action'] ?? ''));

        $permisosPorAccion = [
            'listar_colegiados' => 'view',
            'listar_por_colegiado' => 'view',
            'catalogos' => 'view',
            'resumen' => 'view',
            'listar_deudores' => 'view',
            'ver_voucher' => 'view',
            'periodos_cuota' => 'create',
            'listar_comprobantes' => 'view',
            'pagos_sin_comprobante' => 'view',
            'crear_deuda' => 'create',
            'crear_externo' => 'create',
            'eliminar_deuda' => 'delete',
            'registrar_pago' => 'register_payment',
            'emitir_comprobante' => 'comprobante_emit',
            'anular_comprobante' => 'comprobante_void',
            'extornar_pago' => 'extorno',
            // Deudas a externos: se solicitan con sustento y las resuelve otro usuario
            'listar_solicitudes' => 'view',
            'aprobar_solicitud' => 'deuda_aprobar',
            'rechazar_solicitud' => 'deuda_aprobar',
        ];

        requireApiPermission(
            isset($permisosPorAccion[$action]) ? [['mod' => 'colegiado_pago', 'perm' => $permisosPorAccion[$action]]] : [],
            in_array($action, ['crear_deuda', 'crear_externo', 'eliminar_deuda', 'registrar_pago', 'emitir_comprobante', 'anular_comprobante', 'extornar_pago', 'aprobar_solicitud', 'rechazar_solicitud'], true)
        );

        $leerInput = static function (): array {
            $inputJson = json_decode(file_get_contents('php://input'), true);

            if (is_array($inputJson)) {
                return $inputJson;
            }

            // Formulario con archivo (voucher): la lista de deudas llega como texto JSON
            $post = $_POST;
            if (isset($post['aplicaciones']) && is_string($post['aplicaciones'])) {
                $decodificada = json_decode($post['aplicaciones'], true);
                $post['aplicaciones'] = is_array($decodificada) ? $decodificada : [];
            }

            return $post;
        };

        try {
            $pdo = \DB::connect();
            $deudaRepo = new DeudaRepository($pdo);
            $pagoRepo = new PagoRepository($pdo);
            $usuId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            $bitacora = new BitacoraRepository($pdo);
            $comprobanteRepo = new ComprobanteRepository($pdo);
            $servicio = new GestionPagosColegiadoService(
                new ColegiadoPagoRepository($pdo),
                $deudaRepo,
                $pagoRepo,
                new CatalogoRepository($pdo),
                new RegistrarPagoService($deudaRepo, $pagoRepo),
                new DeudorRepository($pdo),
                new PersonaService(new PersonaRepository($pdo), new CatalogoRepository($pdo)),
                CuotasAutomaticas::servicio($pdo)
            );
            $comprobantes = new ComprobanteService($comprobanteRepo, $pagoRepo);
            $solicitudes = new DeudaSolicitudService(new DeudaSolicitudRepository($pdo), $servicio);

            switch ($action) {
                case 'listar_colegiados':
                    $data = $servicio->listarColegiados();
                    echo json_encode(['ok' => true, 'msg' => 'Colegiados listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_por_colegiado':
                    $perId = (int) ($_REQUEST['per_id'] ?? 0);
                    if ($perId <= 0) {
                        http_response_code(422);
                        echo json_encode(['ok' => false, 'msg' => 'Identificador de colegiado no válido.', 'data' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }
                    $resultado = $servicio->listarDeudasYPagos($perId);
                    echo json_encode([
                        'ok' => true,
                        'msg' => 'Deudas y pagos obtenidos.',
                        'data' => [
                            'deudas' => array_map(static fn ($dto) => $dto->toArray(), $resultado['deudas']),
                            'pagos' => array_map(static fn ($dto) => $dto->toArray(), $resultado['pagos']),
                        ],
                    ], JSON_UNESCAPED_UNICODE);
                    break;

                case 'catalogos':
                    $catalogos = $servicio->catalogosFormulario();
                    // «Registrado por» es siempre quien tiene la sesión abierta
                    $catalogos['usuario_actual'] = TrabajadorActual::deUsuario($pdo, (int) $usuId);
                    echo json_encode(['ok' => true, 'data' => $catalogos], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear_deuda':
                    $input = $leerInput();
                    $periodoCuota = trim((string) ($input['periodo'] ?? ''));

                    if ($periodoCuota !== '') {
                        // Cuota ordinaria de uno o varios meses seguidos (adelantar cuotas)
                        $dtos = $servicio->crearCuotasDeMeses(
                            (int) ($input['per_id'] ?? 0),
                            (int) ($input['conc_id'] ?? 0),
                            $periodoCuota,
                            max(1, (int) ($input['cantidad'] ?? 1)),
                            (float) ($input['deu_monto_original'] ?? 0)
                        );
                        $bitacora->registrar($usuId, 'colegiado_pago', 'crear_deuda', count($dtos) . ' cuota(s) ordinaria(s) desde ' . $periodoCuota . ' (per_id=' . $dtos[0]->perId . ', ' . number_format($dtos[0]->montoOriginal, 2) . ' c/u)');
                        http_response_code(201);
                        echo json_encode(['ok' => true, 'msg' => count($dtos) === 1 ? 'Cuota generada correctamente.' : count($dtos) . ' cuotas generadas correctamente.', 'data' => array_map(static fn ($d) => $d->toArray(), $dtos)], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    // Externo (no colegiado): no se crea la deuda, se registra la solicitud con su sustento
                    if ($solicitudes->requiereAprobacion((int) ($input['per_id'] ?? 0))) {
                        $solicitud = $solicitudes->solicitar(
                            (int) ($input['per_id'] ?? 0),
                            (int) ($input['conc_id'] ?? 0),
                            (string) ($input['deu_descripcion'] ?? ''),
                            (float) ($input['deu_monto_original'] ?? 0),
                            (string) ($input['deu_fecha_vencimiento'] ?? ''),
                            (string) ($input['ds_sustento'] ?? ''),
                            $usuId
                        );
                        $bitacora->registrar($usuId, 'colegiado_pago', 'solicitar_deuda', 'Solicitud #' . $solicitud['ds_id'] . ' (per_id=' . (int) ($input['per_id'] ?? 0) . ', ' . number_format((float) ($input['deu_monto_original'] ?? 0), 2) . ')');
                        http_response_code(201);
                        echo json_encode(['ok' => true, 'msg' => 'Solicitud registrada: la deuda se creará cuando otro usuario la apruebe en «Aprobación de deudas».', 'data' => ['pendiente' => true, 'ds_id' => $solicitud['ds_id']]], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    $dto = $servicio->crearDeuda(
                        (int) ($input['per_id'] ?? 0),
                        (int) ($input['conc_id'] ?? 0),
                        (string) ($input['deu_descripcion'] ?? ''),
                        (float) ($input['deu_monto_original'] ?? 0),
                        (string) ($input['deu_fecha_vencimiento'] ?? '')
                    );
                    $bitacora->registrar($usuId, 'colegiado_pago', 'crear_deuda', 'Deuda #' . $dto->id . ' (per_id=' . $dto->perId . ', ' . number_format($dto->montoOriginal, 2) . ')');
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Deuda registrada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'eliminar_deuda':
                    $input = $leerInput();
                    $deuIdEliminar = (int) ($input['deu_id'] ?? 0);
                    $servicio->eliminarDeuda($deuIdEliminar);
                    $bitacora->registrar($usuId, 'colegiado_pago', 'eliminar_deuda', 'Deuda #' . $deuIdEliminar);
                    echo json_encode(['ok' => true, 'msg' => 'Deuda eliminada correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                case 'registrar_pago':
                    $input = $leerInput();
                    $aplicacionesInput = is_array($input['aplicaciones'] ?? null) ? $input['aplicaciones'] : [];
                    $aplicaciones = array_map(
                        static fn ($a): array => ['deu_id' => (int) ($a['deu_id'] ?? 0), 'monto' => (float) ($a['monto'] ?? 0)],
                        $aplicacionesInput
                    );
                    $responsable = TrabajadorActual::deUsuario($pdo, (int) $usuId);
                    $voucher = $this->guardarVoucher();

                    try {
                        $dtos = $servicio->registrarPagoConReferencia(
                            $aplicaciones,
                            (string) ($input['fp_codigo'] ?? ''),
                            $responsable !== null ? $responsable['tra_id'] : 0,
                            trim((string) ($input['referencia'] ?? '')),
                            $voucher,
                            max(0, (int) ($input['adelanto_meses'] ?? 0)),
                            (int) ($input['per_id'] ?? 0)
                        );
                    } catch (\Throwable $error) {
                        // El pago no se registró: no queda un archivo suelto
                        if ($voucher !== null) {
                            @unlink(PROJECT_ROOT . '/' . $voucher);
                        }
                        throw $error;
                    }
                    $totalPagoRegistrado = $dtos !== [] ? $dtos[0]->montoTotalPago : 0.0;
                    $bitacora->registrar($usuId, 'colegiado_pago', 'registrar_pago', count($dtos) . ' deuda(s) cubiertas, total aplicado S/ ' . number_format($totalPagoRegistrado, 2));
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Pago registrado correctamente.', 'data' => array_map(static fn ($dto) => $dto->toArray(), $dtos)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'periodos_cuota':
                    echo json_encode(['ok' => true, 'data' => $servicio->periodosDeCuota((int) ($_GET['per_id'] ?? 0))], JSON_UNESCAPED_UNICODE);
                    break;

                case 'ver_voucher':
                    $this->mostrarVoucher($pagoRepo->rutaVoucher((int) ($_GET['pago_id'] ?? 0)));
                    break;

                case 'resumen':
                    echo json_encode(['ok' => true, 'data' => $servicio->resumen()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_deudores':
                    $data = $servicio->listarDeudores();
                    echo json_encode(['ok' => true, 'msg' => 'Deudores listados.', 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'crear_externo':
                    $input = $leerInput();
                    $dto = $servicio->crearExterno($input);
                    $bitacora->registrar($usuId, 'colegiado_pago', 'crear_externo', 'Persona #' . $dto->id);
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Persona registrada correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'extornar_pago':
                    $input = $leerInput();
                    $pagoIdExtorno = (int) ($input['pago_id'] ?? 0);
                    $servicio->extornarPago(
                        $pagoIdExtorno,
                        (string) ($input['motivo'] ?? ''),
                        static fn (int $pagoId): bool => $comprobanteRepo->vigentePorPago($pagoId) !== null
                    );
                    $bitacora->registrar($usuId, 'colegiado_pago', 'extornar_pago', 'Pago #' . $pagoIdExtorno . ': ' . (string) ($input['motivo'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Pago extornado correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_comprobantes':
                    $data = array_map(static fn ($dto) => $dto->toArray(), $comprobantes->listar());
                    echo json_encode(['ok' => true, 'data' => $data, 'total' => count($data)], JSON_UNESCAPED_UNICODE);
                    break;

                case 'pagos_sin_comprobante':
                    echo json_encode(['ok' => true, 'data' => $comprobantes->pagosSinComprobante()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'emitir_comprobante':
                    $input = $leerInput();
                    $dto = $comprobantes->emitir(
                        (int) ($input['pago_id'] ?? 0),
                        (string) ($input['tcp_id'] ?? ''),
                        (string) ($input['serie'] ?? ''),
                        (string) ($input['observacion'] ?? '')
                    );
                    $bitacora->registrar($usuId, 'colegiado_pago', 'emitir_comprobante', 'Comprobante ' . $dto->serie . '-' . $dto->correlativo . ' (S/ ' . number_format($dto->total, 2) . ')');
                    http_response_code(201);
                    echo json_encode(['ok' => true, 'msg' => 'Comprobante emitido correctamente.', 'data' => $dto->toArray()], JSON_UNESCAPED_UNICODE);
                    break;

                case 'anular_comprobante':
                    $input = $leerInput();
                    $cpIdAnular = (int) ($input['cp_id'] ?? 0);
                    $comprobantes->anular($cpIdAnular, (string) ($input['observacion'] ?? ''));
                    $bitacora->registrar($usuId, 'colegiado_pago', 'anular_comprobante', 'Comprobante #' . $cpIdAnular . ': ' . (string) ($input['observacion'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Comprobante anulado correctamente.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                case 'listar_solicitudes':
                    $data = $solicitudes->listar(strtoupper(trim((string) ($_GET['estado'] ?? 'P'))), $usuId);
                    echo json_encode(['ok' => true, 'msg' => 'Solicitudes listadas.', 'data' => $data, 'puede_resolver' => hasPermission('colegiado_pago', 'deuda_aprobar')], JSON_UNESCAPED_UNICODE);
                    break;

                case 'aprobar_solicitud':
                    $input = $leerInput();
                    $dsId = (int) ($input['ds_id'] ?? 0);
                    $deuId = $solicitudes->aprobar($dsId, (int) $usuId);
                    $bitacora->registrar($usuId, 'colegiado_pago', 'aprobar_deuda', 'Solicitud #' . $dsId . ' aprobada: deuda #' . $deuId);
                    echo json_encode(['ok' => true, 'msg' => 'Solicitud aprobada: la deuda ya está registrada.', 'data' => ['deu_id' => $deuId]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'rechazar_solicitud':
                    $input = $leerInput();
                    $dsId = (int) ($input['ds_id'] ?? 0);
                    $solicitudes->rechazar($dsId, (int) $usuId, (string) ($input['motivo'] ?? ''));
                    $bitacora->registrar($usuId, 'colegiado_pago', 'rechazar_deuda', 'Solicitud #' . $dsId . ' rechazada: ' . (string) ($input['motivo'] ?? ''));
                    echo json_encode(['ok' => true, 'msg' => 'Solicitud rechazada.', 'data' => []], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => (count($error->errores) === 1 ? (string) array_values($error->errores)[0] : $error->getMessage()), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (RegistroNoEncontradoException $error) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (RegistroEnUsoException $error) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => $error->getMessage(), 'data' => ['relaciones' => $error->cantidadRelaciones]], JSON_UNESCAPED_UNICODE);
        } catch (\PDOException $error) {
            error_log('Error de base de datos en Gestionar pagos del colegiado: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Error inesperado en Gestionar pagos del colegiado: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Guarda el comprobante opcional (campo «voucher»: imagen JPG/PNG o PDF, hasta 5 MB) en uploads/vouchers.
     * El tipo se decide por el contenido del archivo, nunca por su extensión. Devuelve la ruta relativa o null si no se envió.
     */
    private function guardarVoucher(): ?string
    {
        require_once PROJECT_ROOT . '/core/lib/SubidaSegura.php';

        $archivos = \SubidaSegura::listaDeArchivos('voucher');
        if ($archivos === []) {
            return null;
        }

        $a = $archivos[0];
        if ($a['error'] !== UPLOAD_ERR_OK) {
            throw new ValidationException(['voucher' => 'El comprobante: ' . \SubidaSegura::mensajeError($a['error'])]);
        }

        $r = \SubidaSegura::inspeccionar($a['tmp_name'], false, 5 * 1024 * 1024);
        if (!$r['ok']) {
            throw new ValidationException(['voucher' => 'El comprobante: ' . $r['error']]);
        }

        $dir = PROJECT_ROOT . '/uploads/vouchers';
        if (!\SubidaSegura::prepararCarpeta($dir)) {
            throw new ValidationException(['voucher' => 'No se pudo preparar la carpeta del comprobante.']);
        }

        $nombre = \SubidaSegura::nombreSeguro('voucher_' . date('Ymd'), $r['ext']);
        if (!\SubidaSegura::guardar($a['tmp_name'], $dir . '/' . $nombre)) {
            throw new ValidationException(['voucher' => 'No se pudo guardar el comprobante.']);
        }

        return 'uploads/vouchers/' . $nombre;
    }

    /** Entrega el comprobante de un pago (solo a quien puede ver pagos; los archivos no se exponen por URL directa). */
    private function mostrarVoucher(?string $ruta): void
    {
        $base = realpath(PROJECT_ROOT . '/uploads/vouchers');
        $abs = $ruta !== null && $base !== false ? realpath(PROJECT_ROOT . '/' . $ruta) : false;

        if ($abs === false || strncmp($abs, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) !== 0 || !is_file($abs)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Este pago no tiene comprobante adjunto.';

            return;
        }

        require_once PROJECT_ROOT . '/core/lib/SubidaSegura.php';
        $tipo = \SubidaSegura::tipoPorContenido($abs);
        $mimes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];

        header('Content-Type: ' . ($mimes[$tipo] ?? 'application/octet-stream'));
        header('Content-Disposition: inline; filename="comprobante.' . ($tipo ?? 'bin') . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($abs));
        readfile($abs);
    }
}
