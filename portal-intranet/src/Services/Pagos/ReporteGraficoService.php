<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\ReporteGraficoRepository;
use PortalIntranet\Shared\ValidationException;

/**
 * Reportes gráficos de Pagos (8 pantallas, ver
 * views/pagos/reportes_graficos.php). Solo lectura: arma los
 * catálogos de los filtros y las filas de cada reporte en el formato que
 * espera public/assets/js/pagos/reportes_graficos.js.
 */
final class ReporteGraficoService
{
    public const REPORTES = [1, 2, 3, 4, 5, 6, 7, 8, 9];

    public function __construct(
        private readonly ReporteGraficoRepository $reportes,
        private readonly MoraService $mora,
    ) {
    }

    /** @return array<string,mixed> */
    public function catalogos(): array
    {
        $hoy = date('Y-m-d');
        $anioActual = (int) date('Y');
        $config = $this->mora->config();

        return [
            'hoy' => $hoy,
            'anio_inicio' => min($anioActual, $this->reportes->anioInicio() ?? $anioActual),
            'anio_fin_eventos' => max($anioActual, $this->reportes->anioFinEventos() ?? $anioActual),
            'cajeros' => array_map(static fn (array $f): array => ['id' => (string) $f['tra_id'], 'nombre' => trim((string) $f['tra_apellidos_nombres'])], $this->reportes->cajeros()),
            'formas' => array_map(static fn (array $f): array => ['id' => (string) $f['fp_codigo'], 'nombre' => trim((string) $f['fp_nombre'])], $this->reportes->formasPago()),
            'conceptos' => array_map(static fn (array $f): array => ['id' => (string) $f['conc_id'], 'nombre' => trim((string) $f['conc_nombre'])], $this->reportes->conceptos()),
            'tipos_comprobante' => array_map(static fn (array $f): array => ['id' => (string) $f['tcp_id'], 'nombre' => trim((string) $f['tcp_nombre'])], $this->reportes->tiposComprobante()),
            'estados_habilitacion' => array_map(static fn (array $f): array => ['id' => (string) $f['esthab_id'], 'nombre' => trim((string) $f['esthab_nombre'])], $this->reportes->estadosHabilitacion()),
            'mora' => [
                'tolerancia_inhabilitacion' => (float) $config['tolerancia_inhabilitacion'],
                'limite_suspension' => (float) $config['limite_suspension'],
            ],
        ];
    }

    /** @return array<int,mixed> */
    public function datos(int $reporte, int $anio, string $corte): array
    {
        if (!in_array($reporte, self::REPORTES, true)) {
            throw new ValidationException(['reporte' => 'Reporte no válido.']);
        }

        if ($anio < 2000 || $anio > 2100) {
            $anio = (int) date('Y');
        }

        return match ($reporte) {
            1, 2 => $this->lineasPago($anio),
            3 => $this->devengado($anio),
            4 => $this->morosidad($corte),
            5 => $this->habilitacion(),
            6 => $this->comprobantes($anio),
            7 => $this->cierres($anio),
            8 => $this->eventos($anio),
            9 => $this->morasMultas(),
        };
    }

    /** @return array<int,array<int,mixed>> [pago_id, fecha, tra_id, fp_codigo, conc_id, monto] */
    private function lineasPago(int $anio): array
    {
        return array_map(static fn (array $f): array => [
            (int) $f['pago_id'],
            (string) $f['fecha'],
            $f['tra_id'] !== null ? (string) $f['tra_id'] : '',
            (string) $f['fp_codigo'],
            (string) $f['conc_id'],
            round((float) $f['monto'], 2),
        ], $this->reportes->lineasPago($anio));
    }

    /** @return array<int,array<int,mixed>> [fecha, generado, cobrado] */
    private function devengado(int $anio): array
    {
        return array_map(static fn (array $f): array => [
            (string) $f['fecha'],
            round((float) $f['generado'], 2),
            round((float) $f['cobrado'], 2),
        ], $this->reportes->devengadoPorDia($anio));
    }

    /** @return array<int,array<string,mixed>> */
    private function morosidad(string $corte): array
    {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $corte);
        if ($fecha === false || $fecha->format('Y-m-d') !== $corte) {
            $corte = date('Y-m-d');
        }

        $config = $this->mora->config();

        return array_map(static function (array $f) use ($config): array {
            $cuotas = (int) $f['cuotas_vencidas'];

            return [
                'num' => trim((string) ($f['col_nro_registro_cpp'] ?? '')) !== '' ? trim((string) $f['col_nro_registro_cpp']) : (string) $f['col_id'],
                'nombre' => trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''), ' ,'),
                'categoria' => trim((string) ($f['cat_nombre'] ?? '')),
                'desde' => (string) $f['debe_desde'],
                'cuotas' => $cuotas,
                'saldo' => round((float) $f['saldo_vencido'], 2),
                'nivel' => $cuotas >= $config['limite_suspension'] ? 'Suspensión' : ($cuotas >= $config['tolerancia_inhabilitacion'] ? 'Inhabilitación' : 'Leve'),
            ];
        }, $this->reportes->morosos($corte));
    }

    /**
     * Reutiliza el mismo cálculo de "Recalcular habilitación"
     * (MoraService::listarMorosidad) para que ambas pantallas coincidan.
     *
     * @return array<int,array<string,mixed>>
     */
    private function habilitacion(): array
    {
        return array_map(static function (array $f): array {
            // Licencia, Expulsado o con sanción vigente: lo decide otro módulo, la mora no aplica
            $noAplica = !$f['desactualizado'] && $f['esthab_id'] !== $f['estado_correcto_id'];

            return [
                'num' => $f['num_colegiatura'],
                'nombre' => $f['nombre'],
                'estado_id' => (string) $f['esthab_id'],
                'estado' => $f['esthab_nombre'],
                'correcto' => $noAplica ? 'No aplica' : $f['estado_correcto'],
                'cuotas' => $f['cuotas_vencidas'],
                'desactualizado' => $f['desactualizado'],
            ];
        }, $this->mora->listarMorosidad());
    }

    /**
     * Moras y multas: la lista de MoraService::listarMorosidad() que mostraba la pantalla «Moras y multas»,
     * solo con quienes tienen cuotas vencidas o una multa por mora pendiente.
     *
     * @return array<int,array<string,mixed>>
     */
    private function morasMultas(): array
    {
        $monto = (float) $this->mora->config()['monto_multa'];
        $filas = array_filter(
            $this->mora->listarMorosidad(),
            static fn (array $f): bool => $f['cuotas_vencidas'] > 0 || $f['multa_pendiente']
        );

        return array_values(array_map(static fn (array $f): array => [
            'num' => $f['num_colegiatura'],
            'nombre' => $f['nombre'],
            'cuotas' => $f['cuotas_vencidas'],
            'saldo' => round((float) $f['saldo_vencido'], 2),
            'nivel' => $f['nivel'],
            'estado' => $f['esthab_nombre'],
            'multa_pendiente' => $f['multa_pendiente'],
            'multa_monto' => $monto,
            'multas_generadas' => (int) $f['multas_generadas'],
        ], $filas));
    }

    /** @return array<int,array<int,mixed>> [fecha, tcp_id, tra_id, fp_codigo, igv, total, anulado] */
    private function comprobantes(int $anio): array
    {
        return array_map(static fn (array $f): array => [
            (string) $f['fecha'],
            (string) $f['tcp_id'],
            $f['tra_id'] !== null ? (string) $f['tra_id'] : '',
            $f['fp_codigo'] !== null ? (string) $f['fp_codigo'] : '',
            round((float) $f['cp_igv'], 2),
            round((float) $f['cp_total'], 2),
            (string) $f['cp_estado_sunat'] === 'A',
        ], $this->reportes->comprobantes($anio));
    }

    /** @return array<int,array<string,mixed>> */
    private function cierres(int $anio): array
    {
        $porForma = [];
        foreach ($this->reportes->cierresDetalle($anio) as $d) {
            $porForma[(int) $d['cc_id']][(string) $d['fp_codigo']] = [round((float) $d['ccd_monto_sistema'], 2), round((float) $d['ccd_monto_declarado'], 2)];
        }

        return array_map(static fn (array $f): array => [
            'fecha' => (string) $f['fecha'],
            'cajero_id' => $f['tra_id'] !== null ? (string) $f['tra_id'] : '',
            'cajero' => trim((string) ($f['tra_apellidos_nombres'] ?? '')),
            'sistema' => round((float) $f['cc_total_sistema'], 2),
            'declarado' => round((float) $f['cc_total_declarado'], 2),
            'formas' => (object) ($porForma[(int) $f['cc_id']] ?? []),
        ], $this->reportes->cierres($anio));
    }

    /** @return array<int,array<string,mixed>> */
    private function eventos(int $anio): array
    {
        return array_map(static fn (array $f): array => [
            'nombre' => trim((string) $f['ce_nombre']),
            'fecha' => (string) $f['fecha'],
            'inscritos' => (int) $f['inscritos'],
            'pagados' => (int) $f['pagados'],
            'generado' => round((float) $f['generado'], 2),
            'recaudado' => round((float) $f['recaudado'], 2),
        ], $this->reportes->eventos($anio));
    }
}
