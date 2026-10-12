<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\ReversionRepository;
use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Anulaciones y extornos: consulta de comprobantes
 * vigentes/anulados y pagos activos/extornados. Migrado desde
 * api/anulaciones.php + portal-admin/pagos/anulaciones.php. Solo lee:
 * anular un comprobante y extornar un pago se ejecutan contra
 * /api/pagos/colegiado/colegiados (acciones anular_comprobante y
 * extornar_pago), igual que en la pantalla de Comprobantes.
 */
class AnulacionController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $pageTitle = 'Anulaciones y extornos';
        $currentSection = 'Pagos';
        $currentSubsection = 'anulaciones_pagos';

        $canAnular = hasPermission('colegiado_pago', 'comprobante_void');
        $canExtornar = hasPermission('colegiado_pago', 'extorno');

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/anulaciones.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /** '{serie}-{correlativo a 8 dígitos}', p. ej. B001-00000004. */
    private static function documento(array $f): string
    {
        return $f['cp_serie'] . '-' . str_pad((string) $f['cp_numero_correlativo'], 8, '0', STR_PAD_LEFT);
    }

    /** @return array<string,mixed> */
    private static function comprobante(array $f): array
    {
        return [
            'cp_id' => (int) $f['cp_id'],
            'documento' => self::documento($f),
            'tipo' => (string) ($f['tcp_nombre'] ?? ''),
            'fecha' => (string) $f['fecha'],
            'receptor' => (string) $f['receptor'],
            'doc_receptor' => (string) ($f['per_nro_dociden'] ?? ''),
            'total' => round((float) $f['cp_total'], 2),
            'motivo' => (string) ($f['cp_observacion'] ?? ''),
        ];
    }

    /** @return array<string,mixed> */
    private static function pago(array $f): array
    {
        return [
            'pago_id' => (int) $f['pago_id'],
            'fecha' => (string) $f['fecha'],
            'deudor' => (string) $f['deudor'],
            'doc_deudor' => (string) ($f['per_nro_dociden'] ?? ''),
            'importe' => round((float) $f['pago_total_pagado'], 2),
            'forma_pago' => (string) ($f['fp_nombre'] ?? $f['fp_codigo'] ?? ''),
            'referencia' => (string) ($f['pago_referencia'] ?? ''),
            'comprobante_vigente' => $f['comprobante_vigente'] !== null ? (string) $f['comprobante_vigente'] : null,
            'motivo' => (string) ($f['pago_motivo_extorno'] ?? ''),
        ];
    }

    /**
     * GET /api/pagos/colegiado/anulaciones -- listar/detalle_comprobante/detalle_pago.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        header('Content-Type: application/json; charset=utf-8');

        requireApiPermission([['mod' => 'colegiado_pago', 'perm' => 'view']]);

        $action = trim((string) ($_GET['action'] ?? ''));

        try {
            $repo = new ReversionRepository(\DB::connect());

            switch ($action) {
                case 'listar':
                    echo json_encode(['ok' => true, 'data' => [
                        'comprobantes' => array_map([self::class, 'comprobante'], $repo->comprobantes('E')),
                        'pagos' => array_map([self::class, 'pago'], $repo->pagos('A')),
                        'anulados' => array_map([self::class, 'comprobante'], $repo->comprobantes('A')),
                        'extornados' => array_map([self::class, 'pago'], $repo->pagos('X')),
                        'permisos' => [
                            'anular' => hasPermission('colegiado_pago', 'comprobante_void'),
                            'extornar' => hasPermission('colegiado_pago', 'extorno'),
                        ],
                    ]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'detalle_comprobante':
                    $cpId = (int) ($_GET['cp_id'] ?? 0);
                    $c = $repo->comprobante($cpId);

                    if ($c === null) {
                        http_response_code(404);
                        echo json_encode(['ok' => false, 'msg' => 'El comprobante no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    echo json_encode(['ok' => true, 'data' => [
                        'documento' => self::documento($c),
                        'tipo' => (string) ($c['tcp_nombre'] ?? ''),
                        'fecha' => (string) $c['fecha'],
                        'hora' => (string) ($c['hora'] ?? ''),
                        'receptor' => (string) $c['receptor'],
                        'doc_receptor' => (string) ($c['per_nro_dociden'] ?? ''),
                        'gravado' => round((float) $c['cp_total_gravado'], 2),
                        'inafecto' => round((float) $c['cp_total_inafecto'], 2),
                        'igv' => round((float) $c['cp_igv'], 2),
                        'total' => round((float) $c['cp_total'], 2),
                        'son' => (string) ($c['cp_son'] ?? ''),
                        'observacion' => (string) ($c['cp_observacion'] ?? ''),
                        'anulado' => $c['cp_estado_sunat'] === 'A',
                        'pagos' => $repo->pagosDeComprobante($cpId),
                        'lineas' => array_map(static fn (array $l): array => [
                            'descripcion' => (string) $l['dcp_descripcion'],
                            'cantidad' => (float) $l['dcp_cantidad'],
                            'precio' => round((float) $l['dcp_precio_unitario'], 2),
                            'subtotal' => round((float) $l['dcp_subtotal'], 2),
                        ], $repo->lineasComprobante($cpId)),
                    ]], JSON_UNESCAPED_UNICODE);
                    break;

                case 'detalle_pago':
                    $pagoId = (int) ($_GET['pago_id'] ?? 0);
                    $p = $repo->pago($pagoId);

                    if ($p === null) {
                        http_response_code(404);
                        echo json_encode(['ok' => false, 'msg' => 'El pago no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE);
                        break;
                    }

                    echo json_encode(['ok' => true, 'data' => [
                        'pago_id' => (int) $p['pago_id'],
                        'fecha' => (string) $p['fecha'],
                        'deudor' => (string) $p['deudor'],
                        'doc_deudor' => (string) ($p['per_nro_dociden'] ?? ''),
                        'importe' => round((float) $p['pago_total_pagado'], 2),
                        'forma_pago' => (string) ($p['fp_nombre'] ?? ''),
                        'cajero' => (string) ($p['tra_apellidos_nombres'] ?? ''),
                        'referencia' => (string) ($p['pago_referencia'] ?? ''),
                        'extornado' => $p['pago_estado'] === 'X',
                        'motivo' => (string) ($p['pago_motivo_extorno'] ?? ''),
                        'comprobantes' => array_map(static fn (array $c): array => [
                            'documento' => (string) $c['documento'],
                            'anulado' => $c['cp_estado_sunat'] === 'A',
                        ], $repo->comprobantesDePago($pagoId)),
                        'lineas' => array_map(static fn (array $l): array => [
                            'deu_id' => (int) $l['deu_id'],
                            'concepto' => (string) ($l['conc_nombre'] ?? ''),
                            'descripcion' => (string) ($l['deu_descripcion'] ?? ''),
                            'aplicado' => round((float) $l['dp_monto_pagado'], 2),
                            'saldo' => round((float) $l['deu_saldo'], 2),
                        ], $repo->lineasPago($pagoId)),
                    ]], JSON_UNESCAPED_UNICODE);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (\Throwable $error) {
            error_log('Error en Anulaciones y extornos: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }
}
