<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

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

        $repositorio = new PagoReporteRepository(\DB::connect());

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

        $config = [
            'breadcrumbArea' => 'Pagos',
            'breadcrumbGroup' => 'colegiado',
            'breadcrumbLabel' => 'Reportes',
            'titulo' => 'Reportes de Pagos del colegiado',
            'subtitulo' => 'Deudas y Pagos generados por conceptos de colegiatura.',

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
                    'titulo' => 'Últimos Pagos',
                    'icono' => 'fa-solid fa-money-check-dollar',
                    'headers' => ['Fecha', 'colegiado / Persona', 'Monto pagado', 'Forma de pago'],
                    'dinero' => [2],
                    'filas' => $ultimosPagos,
                ],
            ],
        ];

        $vista = VIEWS_PATH . '/pagos/colegiado/reportes_pagos_colegiado.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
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
