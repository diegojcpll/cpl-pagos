<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\PagoReporteRepository;
use PortalIntranet\Support\View;

/**
 * Reporte de solo lectura: deudas/pagos de conceptos de colegiatura
 * (CONCEPTO_COBRO.conc_codigo LIKE 'COL-%'). Migrado desde
 * portal-intranet/pagos/reportes_pagos_colegiado.php. Sigue el patrón
 * declarativo de views/layout/admin_reporte.php.
 */
class ReportesPagosColegiadoController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('reportes_pagos_colegiado', 'view');

        $pageTitle = 'Reportes';
        $currentSection = 'Pagos';
        $currentSubsection = 'reportes_pagos_colegiado';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $pdo = \DB::connect();
        $repositorio = new PagoReporteRepository($pdo);

        $totalGenerado = $repositorio->totalGeneradoColegiado();
        $totalSaldo = $repositorio->totalSaldoColegiado();
        $totalPagado = $totalGenerado - $totalSaldo;

        $porConcepto = [];
        foreach ($repositorio->deudasPorConceptoColegiado() as $fila) {
            $porConcepto[] = [e($fila['conc_nombre'] ?? 'Sin concepto'), (int) $fila['total'], $this->formatearMonto($fila['monto'])];
        }

        $ultimosPagos = [];
        foreach ($repositorio->ultimosPagosColegiado() as $fila) {
            $ultimosPagos[] = $this->filaUltimoPago($fila);
        }

        $recaudadoPorConcepto = [];
        foreach ($repositorio->recaudadoPorConceptoColegiado() as $f) {
            $recaudadoPorConcepto[] = [e($f['conc_nombre'] ?? 'Sin concepto'), (int) $f['cantidad'], $this->formatearMonto($f['total'])];
        }

        $porFormaPago = [];
        foreach ($repositorio->ingresosPorFormaPago() as $f) {
            $porFormaPago[] = [e($f['fp_nombre'] ?? 'Sin especificar'), (int) $f['cantidad'], $this->formatearMonto($f['total'])];
        }

        $morosidad = [];
        foreach ($repositorio->morosidad() as $f) {
            $morosidad[] = [e($this->nombrePersona($f)), (int) $f['dias'] . ' días', $this->formatearMonto($f['deu_saldo'])];
        }

        $padron = [];
        foreach ($repositorio->padronPorEstadoHabilitacion() as $f) {
            $padron[] = [e($f['esthab_nombre'] ?? 'Sin estado'), (int) $f['cantidad']];
        }

        $comprobantes = [];
        foreach ($repositorio->comprobantesRecientes() as $f) {
            $ts = !empty($f['cp_fecha_emision']) ? strtotime((string) $f['cp_fecha_emision']) : false;
            $comprobantes[] = [
                e($f['cp_serie'] . '-' . str_pad((string) $f['cp_numero_correlativo'], 8, '0', STR_PAD_LEFT)),
                e($f['tcp_nombre'] ?? '-'),
                $ts !== false ? date('d/m/Y', $ts) : '-',
                e($this->nombrePersona($f)),
                $this->formatearMonto($f['cp_total']),
                $f['cp_estado_sunat'] === 'A'
                    ? '<span class="status-badge status-badge--inactive">Anulado</span>'
                    : '<span class="status-badge status-badge--active">Vigente</span>',
            ];
        }

        $devengado = $repositorio->devengadoPorMes();
        $recaudado = $repositorio->recaudadoPorMes();
        $meses = array_unique(array_merge(array_keys($devengado), array_keys($recaudado)));
        rsort($meses); // el mes más reciente primero
        $devengadoRecaudado = [];
        foreach ($meses as $mes) {
            $dev = $devengado[$mes] ?? 0.0;
            $rec = $recaudado[$mes] ?? 0.0;
            $devengadoRecaudado[] = [e($mes), $this->formatearMonto($dev), $this->formatearMonto($rec), $this->formatearMonto($dev - $rec)];
        }

        $bitacora = [];
        foreach ((new BitacoraRepository($pdo))->listarRecientes(20) as $r) {
            $ts = !empty($r['bit_fecha']) ? strtotime((string) $r['bit_fecha']) : false;
            $bitacora[] = [
                $ts !== false ? date('d/m/Y H:i', $ts) : '-',
                e($r['usu_nombre_usuario'] ?? 'Sistema'),
                e($r['bit_accion']),
                e($r['bit_descripcion'] ?? ''),
            ];
        }

        $config = [
            'breadcrumbArea' => 'Pagos',
            'breadcrumbGroup' => 'Colegiado',
            'breadcrumbLabel' => 'Reportes',
            'titulo' => 'Reportes de Pagos del colegiado',
            'subtitulo' => 'Deudas, Pagos, comprobantes, morosidad y habilitación de colegiados.',

            'stats' => [
                ['icon' => 'fa-solid fa-file-invoice-dollar', 'label' => 'Total generado', 'num' => $this->formatearMonto($totalGenerado), 'variant' => 'gray'],
                ['icon' => 'fa-solid fa-check', 'label' => 'Total pagado', 'num' => $this->formatearMonto($totalPagado), 'variant' => 'green'],
                ['icon' => 'fa-solid fa-triangle-exclamation', 'label' => 'Saldo pendiente', 'num' => $this->formatearMonto($totalSaldo), 'variant' => 'yellow'],
            ],

            'secciones' => [
                [
                    'titulo' => 'Deudas por concepto',
                    'icono' => 'fa-solid fa-file-invoice-dollar',
                    'headers' => ['Concepto', 'Cantidad', 'Monto generado'],
                    'dinero' => [2],
                    'filas' => $porConcepto,
                ],
                [
                    'titulo' => 'Ingresos por concepto (recaudado)',
                    'icono' => 'fa-solid fa-chart-pie',
                    'headers' => ['Concepto', 'Pagos aplicados', 'Total recaudado'],
                    'dinero' => [2],
                    'filas' => $recaudadoPorConcepto,
                ],
                [
                    'titulo' => 'Últimos Pagos',
                    'icono' => 'fa-solid fa-money-check-dollar',
                    'headers' => ['Fecha', 'Colegiado / Persona', 'Monto pagado', 'Forma de pago'],
                    'dinero' => [2],
                    'filas' => $ultimosPagos,
                ],
                [
                    'titulo' => 'Ingresos por forma de pago',
                    'icono' => 'fa-solid fa-credit-card',
                    'headers' => ['Forma de pago', 'Cantidad', 'Total'],
                    'dinero' => [2],
                    'filas' => $porFormaPago,
                ],
                [
                    'titulo' => 'Morosidad (deudas más antiguas)',
                    'icono' => 'fa-solid fa-hourglass-half',
                    'headers' => ['Persona', 'Días vencida', 'Saldo'],
                    'dinero' => [2],
                    'filas' => $morosidad,
                    'vacioTexto' => 'No hay deudas vencidas.',
                ],
                [
                    'titulo' => 'Padrón por estado de habilitación',
                    'icono' => 'fa-solid fa-address-book',
                    'headers' => ['Estado', 'Cantidad'],
                    'filas' => $padron,
                ],
                [
                    'titulo' => 'Comprobantes emitidos (registro de ventas)',
                    'icono' => 'fa-solid fa-book',
                    'headers' => ['N.°', 'Tipo', 'Fecha', 'Cliente', 'Total', 'Estado'],
                    'dinero' => [4],
                    'filas' => $comprobantes,
                ],
                [
                    'titulo' => 'Devengado contra recaudado (últimos 6 meses)',
                    'icono' => 'fa-solid fa-chart-column',
                    'headers' => ['Mes', 'Devengado', 'Recaudado', 'Brecha'],
                    'dinero' => [1, 2, 3],
                    'filas' => $devengadoRecaudado,
                ],
                [
                    'titulo' => 'Bitácora reciente',
                    'icono' => 'fa-solid fa-clock-rotate-left',
                    'headers' => ['Fecha', 'Usuario', 'Acción', 'Detalle'],
                    'filas' => $bitacora,
                ],
            ],
        ];

        $vista = VIEWS_PATH . '/pagos/colegiado/reportes_pagos_colegiado.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /** @param array<string,mixed> $f razón social, o apellidos y nombres */
    private function nombrePersona(array $f): string
    {
        $razon = trim((string) ($f['per_razon_social'] ?? ''));
        if ($razon !== '') {
            return $razon;
        }

        $nombre = trim(trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '')) . ', ' . ($f['per_nombres'] ?? ''), ', ');

        return $nombre !== '' ? $nombre : 'Sin nombre';
    }

    private function formatearMonto(float|string|null $valor): string
    {
        return 'S/ ' . number_format((float) $valor, 2);
    }

    /** @param array<string,mixed> $fila @return array{0:string,1:string,2:string,3:string} */
    private function filaUltimoPago(array $fila): array
    {
        $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));
        $nombre = $razonSocial !== ''
            ? $razonSocial
            : trim(trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? '')) . ', ' . ($fila['per_nombres'] ?? ''), ', ');

        $timestamp = !empty($fila['pago_fecha']) ? strtotime((string) $fila['pago_fecha']) : false;

        return [
            $timestamp !== false ? date('d/m/Y', $timestamp) : '-',
            '<strong>' . e($nombre !== '' ? $nombre : 'Sin nombre') . '</strong>',
            $this->formatearMonto($fila['dp_monto_pagado']),
            e($fila['fp_nombre'] ?? '-'),
        ];
    }
}
