<?php
/**
 * PROPOSITO: Informe económico del Director de Economía (Estatuto Art. 44.d y 105: balances semestrales y balance general anual;
 * Art. 99, 100 y Reglamento 41, 51, 57: reparto entre el Consejo Nacional y el Departamental; Art. 104: informe al Consejo Nacional
 * de los derechos de incorporación y las cotizaciones mensuales). Es de solo lectura y cubre un año, un semestre o un mes.
 * El sistema no registra egresos: el informe es de ingresos y cuentas por cobrar.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\Colegiado\InformeEconomicoRepository;
use PortalIntranet\Validators\ValidationException;

final class InformeEconomicoService
{
    private const PERIODOS = [
        'anio' => 'Año completo', 's1' => '1.er semestre', 's2' => '2.º semestre',
        // Un mes (m01 a m12): la cabecera del archivo promete año, semestre o mes
        'm01' => 'Enero', 'm02' => 'Febrero', 'm03' => 'Marzo', 'm04' => 'Abril', 'm05' => 'Mayo', 'm06' => 'Junio',
        'm07' => 'Julio', 'm08' => 'Agosto', 'm09' => 'Setiembre', 'm10' => 'Octubre', 'm11' => 'Noviembre', 'm12' => 'Diciembre',
    ];

    public function __construct(private readonly InformeEconomicoRepository $repositorio)
    {
    }

    /** @return array<string,mixed> */
    public function informe(int $anio, string $periodo): array
    {
        if ($anio < 2000 || $anio > 2100) {
            throw new ValidationException('El año no es válido.');
        }

        if (!isset(self::PERIODOS[$periodo])) {
            throw new ValidationException('El período no es válido.');
        }

        [$desde, $hasta, $etiqueta] = $this->rango($anio, $periodo);

        $recaudado = $this->repositorio->recaudadoPorConcepto($desde, $hasta);
        $generado = $this->repositorio->generadoPorConcepto($desde, $hasta);

        // Ingresos por concepto: generado, recaudado y por cobrar
        $conceptos = [];
        foreach ($generado as $g) {
            $conceptos[(int) $g['conc_id']] = [
                'codigo' => (string) $g['conc_codigo'], 'nombre' => (string) $g['conc_nombre'],
                'generado' => (float) $g['generado'], 'recaudado' => 0.0, 'porCobrar' => (float) $g['por_cobrar'],
            ];
        }
        foreach ($recaudado as $r) {
            $id = (int) $r['conc_id'];
            $conceptos[$id] ??= ['codigo' => (string) $r['conc_codigo'], 'nombre' => (string) $r['conc_nombre'], 'generado' => 0.0, 'recaudado' => 0.0, 'porCobrar' => 0.0];
            $conceptos[$id]['recaudado'] = (float) $r['recaudado'];
        }
        usort($conceptos, static fn (array $a, array $b): int => $b['recaudado'] <=> $a['recaudado']);

        $totales = ['generado' => 0.0, 'recaudado' => 0.0, 'porCobrar' => 0.0];
        foreach ($conceptos as $c) {
            foreach ($totales as $k => $v) {
                $totales[$k] = $v + $c[$k];
            }
        }

        // Reparto entre el Consejo Nacional y el Departamental
        $reparto = [];
        $totalNacional = 0.0;
        $totalDepartamental = 0.0;
        foreach ($recaudado as $r) {
            $pct = $r['rg_pct_nacional'] !== null ? (float) $r['rg_pct_nacional'] : null;
            $monto = (float) $r['recaudado'];
            $nacional = $pct !== null ? round($monto * $pct / 100, 2) : 0.0;
            $departamental = round($monto - $nacional, 2);
            $totalNacional += $nacional;
            $totalDepartamental += $departamental;

            if ($pct !== null) {
                $reparto[] = [
                    'concepto' => (string) $r['conc_nombre'], 'recaudado' => $monto, 'pctNacional' => $pct,
                    'nacional' => $nacional, 'departamental' => $departamental, 'base' => (string) ($r['rg_base'] ?? ''),
                ];
            }
        }
        $totalRepartido = array_sum(array_column($reparto, 'recaudado'));
        $totalNacionalRepartido = array_sum(array_column($reparto, 'nacional'));

        // Art. 104: incorporaciones y cotizaciones mensuales
        $art104 = ['incorporaciones' => ['cantidad' => 0, 'monto' => 0.0], 'cotizaciones' => ['cantidad' => 0, 'monto' => 0.0]];
        foreach ($recaudado as $r) {
            $clave = match ((string) $r['conc_codigo']) {
                'COL-DER-INSC' => 'incorporaciones',
                'COL-CUO-ORDI' => 'cotizaciones',
                default => null,
            };
            if ($clave !== null) {
                $art104[$clave] = ['cantidad' => (int) $r['deudas'], 'monto' => (float) $r['recaudado']];
            }
        }

        return [
            'anio' => $anio,
            'periodo' => $periodo,
            'etiqueta' => $etiqueta,
            'desde' => substr($desde, 0, 10),
            'hasta' => date('Y-m-d', strtotime($hasta . ' -1 day')),
            'conceptos' => array_values($conceptos),
            'totales' => $totales,
            'reparto' => $reparto,
            'repartoTotales' => ['recaudado' => $totalRepartido, 'nacional' => $totalNacionalRepartido, 'departamental' => round($totalRepartido - $totalNacionalRepartido, 2)],
            'art104' => $art104,
            'colegiados' => array_map(static fn (array $f): array => ['estado' => (string) $f['estado'], 'total' => (int) $f['total']], $this->repositorio->colegiadosPorEstado()),
            'periodos' => self::PERIODOS,
        ];
    }

    /** @return array{0:string,1:string,2:string} desde (incluido), hasta (excluido) y etiqueta */
    private function rango(int $anio, string $periodo): array
    {
        if (preg_match('/^m(0[1-9]|1[0-2])$/', $periodo, $m)) {
            $inicio = new \DateTimeImmutable("{$anio}-{$m[1]}-01");

            return [$inicio->format('Y-m-d 00:00:00'), $inicio->modify('+1 month')->format('Y-m-d 00:00:00'), self::PERIODOS[$periodo] . " {$anio}"];
        }

        return match ($periodo) {
            's1' => ["{$anio}-01-01 00:00:00", "{$anio}-07-01 00:00:00", "1.er semestre {$anio}"],
            's2' => ["{$anio}-07-01 00:00:00", ($anio + 1) . '-01-01 00:00:00', "2.º semestre {$anio}"],
            default => ["{$anio}-01-01 00:00:00", ($anio + 1) . '-01-01 00:00:00', "Año {$anio}"],
        };
    }
}
