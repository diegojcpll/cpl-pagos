<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use Throwable;

/**
 * Generación de cuotas por año (idempotente), llevada desde el prototipo
 * pagos_modulo/js/pagos.js (VISTAS['tx-cuotas'] + guardarCuotas()).
 *
 * - Generar: crea la cuota ordinaria del mes a cada colegiado que cotiza
 *   y aún no la tiene. Nunca duplica: lo que ya existe se omite.
 * - Eliminar: quita las cuotas de un mes solo si ninguna tiene pagos ni
 *   comprobante.
 * Generar y eliminar van en una sola transacción: se guarda todo o nada.
 */
final class CuotaAnualService
{
    private const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /** Años permitidos respecto al actual: 10 atrás (cuotas atrasadas) y hasta 50 adelante. */
    private const ANIOS_ATRAS = 10;
    private const ANIOS_ADELANTE = 50;

    private const MONTO_POR_DEFECTO = 15.0;

    public function __construct(
        private readonly CuotaAnualRepository $cuotas,
        private readonly BitacoraRepository $bitacora,
    ) {
    }

    /** @return array<string,mixed> */
    public function resumen(int $anio): array
    {
        $this->validarAnio($anio);

        $concepto = $this->concepto();
        $cotizan = $this->cuotas->personasQueCotizan();
        $porMes = $this->cuotasPorMes($anio);
        $colegiatura = $this->cuotas->cuotasColegiatura($anio);

        $meses = [];
        foreach ($this->periodosDelAnio($anio) as $periodo) {
            $cuotas = $porMes[$periodo] ?? [];
            $cotizanEnElMes = $this->cuotas->personasQueCotizan($periodo);
            $yaTienen = $this->personasConCuota($cuotas, $concepto['conc_id']);
            $faltan = 0;
            foreach ($cotizanEnElMes as $perId) {
                if (!isset($yaTienen[$perId])) {
                    $faltan++;
                }
            }

            $montos = array_map(static fn (array $c): float => (float) $c['deu_monto_original'], $cuotas);
            $monto = array_sum($montos);
            $saldo = array_sum(array_map(static fn (array $c): float => (float) $c['deu_saldo'], $cuotas));

            $meses[] = [
                'periodo' => $periodo,
                'nombre' => $this->nombreMes($periodo),
                'n' => count($cuotas),
                'monto' => round($monto, 2),
                'cobrado' => round($monto - $saldo, 2),
                'deben' => count(array_filter($cuotas, static fn (array $c): bool => (float) $c['deu_saldo'] > 0.004)),
                'minimo' => $montos ? round(min($montos), 2) : 0.0,
                'maximo' => $montos ? round(max($montos), 2) : 0.0,
                'con_pagos' => $this->tienePagos($cuotas),
                'faltan' => $faltan,
                'vencimiento' => $this->vencimiento($periodo, $colegiatura),
                'con_tarifa' => isset($colegiatura[$periodo]),
            ];
        }

        $hoy = (int) date('Y');
        $anios = array_unique(array_merge($this->cuotas->aniosConCuotas(), [$hoy - 1, $hoy, $hoy + 1, $anio]));
        rsort($anios);
        $generados = $this->periodosGenerados();

        return [
            // Meses con cuotas en cualquier año y los que quedaron saltados entre ellos
            'periodos_generados' => $generados,
            'huecos' => self::huecos($generados),
            'hoy' => date('Y-m-d'),
            'anio' => $anio,
            'anios' => array_values($anios),
            'limites' => ['min' => $hoy - self::ANIOS_ATRAS, 'libre' => $hoy + 10, 'max' => $hoy + self::ANIOS_ADELANTE],
            'concepto' => $concepto,
            'colegiados_cotizan' => count($cotizan),
            'monto_sugerido' => $this->montoSugerido($anio, $colegiatura),
            'estatuto' => $this->reglaDeLaCuota($anio, $concepto),
            'meses' => $meses,
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function detalle(string $periodo): array
    {
        $this->validarPeriodo($periodo);

        $porConcepto = [];
        foreach ($this->cuotasPorMes((int) substr($periodo, 0, 4))[$periodo] ?? [] as $c) {
            $codigo = (string) $c['conc_codigo'];
            $porConcepto[$codigo] ??= ['conc_codigo' => $codigo, 'conc_nombre' => (string) $c['conc_nombre'], 'n' => 0, 'monto' => 0.0, 'saldo' => 0.0, 'deben' => 0];
            $porConcepto[$codigo]['n']++;
            $porConcepto[$codigo]['monto'] += (float) $c['deu_monto_original'];
            $porConcepto[$codigo]['saldo'] += (float) $c['deu_saldo'];
            if ((float) $c['deu_saldo'] > 0.004) {
                $porConcepto[$codigo]['deben']++;
            }
        }
        ksort($porConcepto);

        return array_values(array_map(static fn (array $f): array => [
            'conc_codigo' => $f['conc_codigo'],
            'conc_nombre' => $f['conc_nombre'],
            'n' => $f['n'],
            'monto' => round($f['monto'], 2),
            'cobrado' => round($f['monto'] - $f['saldo'], 2),
            'por_cobrar' => round($f['saldo'], 2),
            'deben' => $f['deben'],
        ], $porConcepto));
    }

    /**
     * @param string[] $generar  meses 'AAAA-MM' a generar (o completar)
     * @param string[] $eliminar meses 'AAAA-MM' cuyas cuotas se quitan
     * @return array{creadas:int,eliminadas:int,omitidas:int,monto:float}
     */
    public function guardar(int $anio, float $monto, array $generar, array $eliminar, ?int $usuId): array
    {
        $this->validarAnio($anio);
        $generar = $this->normalizarPeriodos($generar, $anio);
        $eliminar = $this->normalizarPeriodos($eliminar, $anio);

        if (array_intersect($generar, $eliminar)) {
            throw new ValidationException(['periodos' => 'Un mismo mes no se puede generar y eliminar a la vez.']);
        }
        if (!$generar && !$eliminar) {
            throw new ValidationException(['periodos' => 'No hay cambios que guardar: marca al menos un mes.']);
        }

        $monto = round($monto, 2);
        if ($generar && ($monto <= 0 || $monto > 100000)) {
            throw new ValidationException(['monto' => 'Indica un valor de cuota mayor que cero.']);
        }

        $concepto = $this->concepto();

        // Reglamento Art. 40: la cotización mensual no puede exceder la inflación anual respecto del año anterior.
        if ($generar) {
            $regla = $this->reglaDeLaCuota($anio, $concepto);
            if ($regla['tope'] !== null && $monto > $regla['tope'] + 0.004) {
                throw new ValidationException(['monto' => 'La cuota no puede exceder la inflación anual de ' . rtrim(rtrim(number_format((float) $regla['inflacion'], 3, '.', ''), '0'), '.')
                    . ' % sobre la del año anterior (S/ ' . number_format((float) $regla['monto_anterior'], 2) . '): máximo S/ ' . number_format($regla['tope'], 2) . ' (Reglamento Art. 40).']);
            }
        }

        $pdo = $this->cuotas->conexion();

        // Evita que dos personas generen el mismo año a la vez y dupliquen cuotas
        $lock = $pdo->query("SELECT GET_LOCK('cpl_generacion_cuotas', 15)")->fetchColumn();
        if ((string) $lock !== '1') {
            throw new ValidationException(['periodos' => 'Otra persona está generando cuotas en este momento. Intenta de nuevo en unos segundos.']);
        }

        try {
            $pdo->beginTransaction();

            // Se lee dentro del bloqueo: refleja lo que hay justo ahora en la base
            $porMes = $this->cuotasPorMes($anio);

            // Las cuotas van en orden: después de guardar no puede quedar un mes sin cuotas
            // entre dos meses que sí las tienen (ni al generar ni al eliminar)
            $resultado = array_values(array_diff(array_unique(array_merge($this->periodosGenerados(), $generar)), $eliminar));
            $huecos = self::huecos($resultado);
            if ($huecos) {
                $lista = implode(', ', array_map(fn (string $p): string => $this->nombreMes($p), array_slice($huecos, 0, 6)))
                    . (count($huecos) > 6 ? ' y ' . (count($huecos) - 6) . ' más' : '');
                throw new ValidationException(['periodos' => $eliminar && !$generar
                    ? 'No se puede dejar un mes vacío entre meses con cuotas: quedaría sin cuotas ' . $lista . '. Elimina solo desde el último mes generado.'
                    : 'No se pueden saltar meses: primero hay que generar ' . $lista . '. Márcalos también para generarlos en orden.']);
            }

            $eliminadas = 0;
            foreach ($eliminar as $periodo) {
                $cuotas = $porMes[$periodo] ?? [];
                if ($this->tienePagos($cuotas)) {
                    throw new ValidationException(['periodos' => $this->nombreMes($periodo) . ' ya tiene pagos registrados: sus cuotas no se pueden eliminar.']);
                }
                $ids = array_map(static fn (array $c): int => (int) $c['deu_id'], $cuotas);
                $n = $this->cuotas->eliminarCuotas($ids);
                if ($n !== count($ids)) {
                    // Alguien registró un pago entre la lectura y el borrado: no se borra nada
                    throw new ValidationException(['periodos' => $this->nombreMes($periodo) . ' acaba de recibir un pago: sus cuotas no se pueden eliminar.']);
                }
                $eliminadas += $n;
                if ($n > 0) {
                    $this->bitacora->registrar($usuId, 'colegiado_pago', 'eliminar_cuotas', 'Eliminadas ' . $n . ' cuotas de ' . $this->nombreMes($periodo) . ' (sin pagos)');
                }
            }

            $creadas = 0;
            $omitidas = 0;
            if ($generar) {
                $colegiatura = $this->cuotas->cuotasColegiatura($anio);

                foreach ($generar as $periodo) {
                    $cotizan = $this->cuotas->personasQueCotizan($periodo);
                    $yaTienen = $this->personasConCuota($porMes[$periodo] ?? [], $concepto['conc_id']);
                    $nuevas = [];
                    foreach ($cotizan as $perId) {
                        if (isset($yaTienen[$perId])) {
                            $omitidas++;
                        } else {
                            $nuevas[] = $perId;
                        }
                    }
                    if (!$nuevas) {
                        continue;
                    }

                    $creadas += $this->cuotas->crearCuotas(
                        $nuevas,
                        $concepto['conc_id'],
                        $concepto['conc_nombre'] . ' ' . $periodo,
                        $monto,
                        $periodo . '-01 00:00:00',
                        $this->vencimiento($periodo, $colegiatura) . ' 00:00:00'
                    );
                    $this->bitacora->registrar($usuId, 'colegiado_pago', 'generar_cuotas', 'Generación ' . $this->nombreMes($periodo) . ': ' . count($nuevas) . ' cuotas de S/ ' . number_format($monto, 2));
                }
            }

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('cpl_generacion_cuotas')");
        }

        return ['creadas' => $creadas, 'eliminadas' => $eliminadas, 'omitidas' => $omitidas, 'monto' => round($creadas * $monto, 2)];
    }

    /**
     * Lo que el Estatuto exige de la cuota mensual del año (Reglamento Art. 40): no exceder la inflación anual sobre la del año
     * anterior y ser ratificada por la Asamblea. Los valores salen de «Parámetros económicos».
     *
     * @param array<string,mixed> $concepto
     * @return array{inflacion:?float,monto_anterior:?float,tope:?float,ratificada:bool,acta:?string}
     */
    private function reglaDeLaCuota(int $anio, array $concepto): array
    {
        $inflacion = null;
        $ratificada = false;
        $acta = null;

        try {
            $stmt = $this->cuotas->conexion()->prepare('SELECT pe_inflacion, pe_cuota_ratificada, pe_ratificacion_acta FROM parametro_economico WHERE pe_anio = ?');
            $stmt->execute([$anio]);
            $fila = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($fila !== false) {
                $inflacion = $fila['pe_inflacion'] !== null ? (float) $fila['pe_inflacion'] : null;
                $ratificada = (int) $fila['pe_cuota_ratificada'] === 1;
                $acta = $fila['pe_ratificacion_acta'];
            }
        } catch (Throwable) {
            // La tabla aún no existe: sin tope ni ratificación que exigir.
        }

        // Monto del año anterior: el mayor valor de la cuota ordinaria generada ese año.
        $anterior = null;
        foreach ($this->cuotasPorMes($anio - 1) as $cuotas) {
            foreach ($cuotas as $c) {
                if ((int) ($c['conc_id'] ?? $concepto['conc_id']) === (int) $concepto['conc_id']) {
                    $anterior = max($anterior ?? 0.0, (float) $c['deu_monto_original']);
                }
            }
        }

        return [
            'inflacion' => $inflacion,
            'monto_anterior' => $anterior !== null ? round($anterior, 2) : null,
            'tope' => $inflacion !== null && $anterior !== null && $anterior > 0 ? round($anterior * (1 + $inflacion / 100), 2) : null,
            'ratificada' => $ratificada,
            'acta' => $acta,
        ];
    }

    /**
     * Cuotas del año agrupadas por su mes real.
     *
     * @return array<string,array<int,array<string,mixed>>> 'AAAA-MM' => cuotas
     */
    private function cuotasPorMes(int $anio): array
    {
        $porMes = [];
        foreach ($this->cuotas->cuotasCandidatas($anio) as $cuota) {
            $periodo = self::periodoDe((string) ($cuota['deu_descripcion'] ?? ''), (string) ($cuota['deu_fecha_generacion'] ?? ''));
            if ($periodo !== null && str_starts_with($periodo, $anio . '-')) {
                $porMes[$periodo][] = $cuota;
            }
        }

        return $porMes;
    }

    /**
     * Mes al que pertenece una cuota. DEUDA no guarda el periodo, así que:
     *   1. 'AAAA-MM' en la descripción  ("Cuota ordinaria 2026-05")
     *   2. mes y año escritos            ("Cuota ordinaria - mayo 2026")
     *   3. si no, el mes de la fecha de generación.
     * Así una cuota de mayo registrada a mano en octubre sigue contando en mayo.
     */
    public static function periodoDe(string $descripcion, string $fechaGeneracion): ?string
    {
        if (preg_match('/\b(\d{4})-(0[1-9]|1[0-2])\b/', $descripcion, $m)) {
            return $m[1] . '-' . $m[2];
        }

        $meses = ['enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
            'agosto' => 8, 'setiembre' => 9, 'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12];
        if (preg_match('/\b(' . implode('|', array_keys($meses)) . ')\b\D{0,5}(\d{4})\b/u', mb_strtolower($descripcion, 'UTF-8'), $m)) {
            return sprintf('%04d-%02d', (int) $m[2], $meses[$m[1]]);
        }

        return preg_match('/^(\d{4})-(\d{2})/', $fechaGeneracion, $m) ? $m[1] . '-' . $m[2] : null;
    }

    /** @return string[] meses ('AAAA-MM') que tienen al menos una cuota, de cualquier año, ordenados */
    private function periodosGenerados(): array
    {
        $periodos = [];
        foreach ($this->cuotas->datosPeriodoDeTodasLasCuotas() as $c) {
            $periodo = self::periodoDe((string) ($c['deu_descripcion'] ?? ''), (string) ($c['deu_fecha_generacion'] ?? ''));
            if ($periodo !== null) {
                $periodos[$periodo] = true;
            }
        }
        $periodos = array_keys($periodos);
        sort($periodos);

        return $periodos;
    }

    /**
     * Meses vacíos que quedan entre el primer y el último mes con cuotas.
     *
     * @param string[] $periodos
     * @return string[]
     */
    public static function huecos(array $periodos): array
    {
        if (count($periodos) < 2) {
            return [];
        }
        sort($periodos);
        $hay = array_flip($periodos);
        $ultimo = end($periodos);
        $huecos = [];
        for ($mes = new \DateTimeImmutable(reset($periodos) . '-01'); $mes->format('Y-m') < $ultimo; $mes = $mes->modify('+1 month')) {
            if (!isset($hay[$mes->format('Y-m')])) {
                $huecos[] = $mes->format('Y-m');
            }
        }

        return $huecos;
    }

    /** @return array<int,true> per_id que ya tienen la cuota de ese concepto */
    private function personasConCuota(array $cuotas, int $concId): array
    {
        $personas = [];
        foreach ($cuotas as $c) {
            if ((int) $c['conc_id'] === $concId) {
                $personas[(int) $c['per_id']] = true;
            }
        }

        return $personas;
    }

    private function tienePagos(array $cuotas): bool
    {
        foreach ($cuotas as $c) {
            if ((int) $c['con_pagos'] === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return array{conc_id:int,conc_codigo:string,conc_nombre:string} */
    private function concepto(): array
    {
        $concepto = $this->cuotas->conceptoCuotaOrdinaria();
        if ($concepto === null) {
            throw new RegistroNoEncontradoException('No hay un concepto de cuota activo (COL-CUO-ORDI). Actívalo en Concepto de cobro.');
        }

        return $concepto;
    }

    /** Vencimiento del mes: el de CUOTA_COLEGIATURA o, si no hay, el último día del mes. */
    private function vencimiento(string $periodo, array $colegiatura): string
    {
        $venc = $colegiatura[$periodo]['vencimiento'] ?? '';

        return $venc !== '' ? $venc : date('Y-m-t', strtotime($periodo . '-01'));
    }

    private function montoSugerido(int $anio, array $colegiatura): float
    {
        $primero = $colegiatura[$anio . '-01']['monto'] ?? null;
        if ($primero === null && $colegiatura) {
            $primero = reset($colegiatura)['monto'];
        }

        return round($primero ?? $this->cuotas->ultimoMontoColegiatura() ?? self::MONTO_POR_DEFECTO, 2);
    }

    /** @return string[] */
    private function periodosDelAnio(int $anio): array
    {
        $periodos = [];
        for ($m = 1; $m <= 12; $m++) {
            $periodos[] = sprintf('%04d-%02d', $anio, $m);
        }

        return $periodos;
    }

    /** @return string[] */
    private function normalizarPeriodos(array $periodos, int $anio): array
    {
        $validos = $this->periodosDelAnio($anio);
        $salida = [];
        foreach ($periodos as $periodo) {
            $periodo = (string) $periodo;
            if (!in_array($periodo, $validos, true)) {
                throw new ValidationException(['periodos' => 'El mes ' . $periodo . ' no pertenece al año ' . $anio . '.']);
            }
            $salida[$periodo] = $periodo;
        }

        return array_values($salida);
    }

    private function validarAnio(int $anio): void
    {
        $hoy = (int) date('Y');
        if ($anio < $hoy - self::ANIOS_ATRAS || $anio > $hoy + self::ANIOS_ADELANTE) {
            throw new ValidationException(['anio' => 'El año debe estar entre ' . ($hoy - self::ANIOS_ATRAS) . ' y ' . ($hoy + self::ANIOS_ADELANTE) . '.']);
        }
    }

    private function validarPeriodo(string $periodo): void
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            throw new ValidationException(['periodo' => 'Periodo no válido.']);
        }
    }

    private function nombreMes(string $periodo): string
    {
        return self::MESES[(int) substr($periodo, 5, 2) - 1] . ' ' . substr($periodo, 0, 4);
    }
}
