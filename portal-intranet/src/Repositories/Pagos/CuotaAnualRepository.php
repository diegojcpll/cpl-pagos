<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Lecturas y escrituras de "Generación de cuotas por año".
 *
 * Es una cuota toda deuda cuyo concepto empieza con 'COL-CUO-' (ordinaria,
 * extraordinaria...), mismo criterio que pagos_modulo/js/pagos.js.
 *
 * DEUDA no tiene una columna de periodo, así que el mes de cada cuota lo
 * resuelve CuotaAnualService::periodoDe() (descripción 'AAAA-MM' o
 * 'mayo 2026' y, si no la tiene, la fecha de generación). Por eso aquí se
 * traen las cuotas "candidatas" de un año y el Service las agrupa por mes:
 * una cuota de mayo registrada a mano en octubre sigue contando en mayo.
 */
final class CuotaAnualRepository extends Repository
{
    private const FILTRO_CUOTA = "cc.conc_codigo LIKE 'COL-CUO-%'";

    /** @return array{conc_id:int,conc_codigo:string,conc_nombre:string}|null */
    public function conceptoCuotaOrdinaria(): ?array
    {
        $fila = $this->consultarUna(
            "SELECT conc_id, conc_codigo, conc_nombre FROM CONCEPTO_COBRO
              WHERE conc_codigo LIKE 'COL-CUO-%' AND conc_estado = 1
              ORDER BY conc_codigo = 'COL-CUO-ORDI' DESC, conc_id ASC LIMIT 1"
        );

        return $fila === null ? null : [
            'conc_id' => (int) $fila['conc_id'],
            'conc_codigo' => (string) $fila['conc_codigo'],
            'conc_nombre' => (string) $fila['conc_nombre'],
        ];
    }

    /**
     * per_id de los colegiados que cotizan: persona activa, sin Honorarios (3) ni Vitalicios (4), ni trasladados, retirados o
     * expulsados. Una persona con dos filas en COLEGIADO cuenta una vez.
     *
     * $periodo ('AAAA-MM') es el mes de la cuota: una exoneración cuenta si rige desde el primer día de ese mes (sin periodo,
     * desde hoy). Es la misma regla con la que LiberarCuotas quita las cuotas ya generadas de quien deja de cotizar.
     *
     * @return int[]
     */
    public function personasQueCotizan(?string $periodo = null): array
    {
        $desde = $periodo !== null && preg_match('/^\d{4}-\d{2}$/', $periodo) ? $periodo . '-01' : date('Y-m-d');

        $base = 'SELECT c.per_id FROM COLEGIADO c
               INNER JOIN PERSONA p ON p.per_id = c.per_id
              WHERE p.per_estado = 1
                AND c.cat_id NOT IN (3, 4)
                AND COALESCE(c.esthab_id, 0) NOT IN (SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura IN (\'TRL\', \'RET\', \'EXP\'))
                AND c.col_id = (SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = c.per_id)
                AND (c.col_fecha_registro IS NULL OR c.col_fecha_registro < DATE_ADD(LAST_DAY(?), INTERVAL 1 DAY))';
        // La última condición: nadie cotiza un mes anterior al de su incorporación («Generar desde» un mes pasado)

        try {
            // Reglamento Art. 76 a 79: quien tiene una exoneración otorgada y ya iniciada (sin revocar) no cotiza.
            $filas = $this->consultar(
                $base . " AND NOT EXISTS (
                    SELECT 1 FROM exoneracion_cuota e
                     WHERE e.col_id = c.col_id AND e.exo_estado = 'Otorgada' AND e.exo_fecha_inicio <= ?)",
                [$desde, $desde]
            );
        } catch (\Throwable $error) {
            // Si la tabla de exoneraciones aún no existe (migración sin ejecutar), se genera como siempre.
            $filas = $this->consultar($base, [$desde]);
        }

        return array_map(static fn (array $f): int => (int) $f['per_id'], $filas);
    }

    /**
     * Cuotas ordinarias de una persona sin ningún pago ni comprobante (candidatas a quitarse cuando deja de cotizar).
     *
     * @return array<int,array<string,mixed>>
     */
    public function cuotasOrdinariasSinPagar(int $perId): array
    {
        return $this->consultar(
            "SELECT d.deu_id, d.deu_descripcion, d.deu_fecha_generacion
               FROM DEUDA d INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE d.per_id = ? AND cc.conc_codigo = 'COL-CUO-ORDI' AND d.deu_saldo = d.deu_monto_original
                AND NOT EXISTS (SELECT 1 FROM DETALLE_PAGO dp WHERE dp.deu_id = d.deu_id)
                AND NOT EXISTS (SELECT 1 FROM DETALLE_COMPROBANTE_DE_PAGO dc WHERE dc.deu_id = d.deu_id)",
            [$perId]
        );
    }

    /**
     * Todas las cuotas ordinarias de una persona (con o sin pagos), para saber qué meses ya tiene
     * (pagados por adelantado, por ejemplo) antes de crear otra.
     *
     * @return array<int,array<string,mixed>>
     */
    public function cuotasOrdinariasDePersona(int $perId): array
    {
        return $this->consultar(
            "SELECT d.deu_id, d.deu_descripcion, d.deu_fecha_generacion, d.deu_monto_original, d.deu_saldo
               FROM DEUDA d INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE d.per_id = ? AND " . self::FILTRO_CUOTA,
            [$perId]
        );
    }

    /** @return int[] años que ya tienen alguna cuota (por fecha de generación) */
    public function aniosConCuotas(): array
    {
        $filas = $this->consultar(
            'SELECT DISTINCT YEAR(d.deu_fecha_generacion) AS anio
               FROM DEUDA d INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE ' . self::FILTRO_CUOTA . ' AND d.deu_fecha_generacion IS NOT NULL'
        );

        return array_map(static fn (array $f): int => (int) $f['anio'], $filas);
    }

    /**
     * Cuotas que pueden pertenecer al año: generadas en ese año o cuya
     * descripción menciona el año. El Service decide el mes exacto de cada una.
     *
     * @return array<int,array<string,mixed>>
     */
    public function cuotasCandidatas(int $anio): array
    {
        return $this->consultar(
            "SELECT d.deu_id, d.per_id, d.conc_id, cc.conc_codigo, cc.conc_nombre, d.deu_descripcion,
                    d.deu_monto_original, d.deu_saldo, d.deu_fecha_generacion,
                    (EXISTS (SELECT 1 FROM DETALLE_PAGO dp WHERE dp.deu_id = d.deu_id)
                     OR EXISTS (SELECT 1 FROM DETALLE_COMPROBANTE_DE_PAGO dc WHERE dc.deu_id = d.deu_id)) AS con_pagos
               FROM DEUDA d INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE " . self::FILTRO_CUOTA . '
                AND ((d.deu_fecha_generacion >= ? AND d.deu_fecha_generacion < ?) OR d.deu_descripcion LIKE ?)',
            [$anio . '-01-01', ($anio + 1) . '-01-01', '%' . $anio . '%']
        );
    }

    /**
     * Descripción y fecha de TODAS las cuotas (de cualquier año), para saber
     * qué meses ya tienen cuotas y validar que no queden meses saltados.
     *
     * @return array<int,array{deu_descripcion:?string,deu_fecha_generacion:?string}>
     */
    public function datosPeriodoDeTodasLasCuotas(): array
    {
        return $this->consultar(
            'SELECT d.deu_descripcion, d.deu_fecha_generacion
               FROM DEUDA d INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE ' . self::FILTRO_CUOTA
        );
    }

    /** @return array<string,array{monto:float,vencimiento:string}> CUOTA_COLEGIATURA del año */
    public function cuotasColegiatura(int $anio): array
    {
        $filas = $this->consultar(
            'SELECT cc_periodo, cc_monto, DATE(cc_fecha_vencimiento) AS venc
               FROM CUOTA_COLEGIATURA WHERE cc_periodo LIKE ?',
            [$anio . '-%']
        );

        $porMes = [];
        foreach ($filas as $f) {
            $porMes[(string) $f['cc_periodo']] = ['monto' => (float) $f['cc_monto'], 'vencimiento' => (string) ($f['venc'] ?? '')];
        }

        return $porMes;
    }

    /** Último valor de cuota registrado en CUOTA_COLEGIATURA (para proponerlo en años sin tarifa). */
    public function ultimoMontoColegiatura(): ?float
    {
        $fila = $this->consultarUna('SELECT cc_monto FROM CUOTA_COLEGIATURA WHERE cc_monto > 0 ORDER BY cc_periodo DESC LIMIT 1');

        return $fila === null ? null : (float) $fila['cc_monto'];
    }

    /**
     * Borra las deudas indicadas solo si siguen sin pagos ni comprobante
     * (doble seguro: el Service ya lo verificó antes).
     *
     * @param int[] $deuIds
     */
    public function eliminarCuotas(array $deuIds): int
    {
        if (!$deuIds) {
            return 0;
        }

        $marcas = implode(',', array_fill(0, count($deuIds), '?'));

        return $this->ejecutar(
            "DELETE FROM DEUDA
              WHERE deu_id IN ($marcas)
                AND NOT EXISTS (SELECT 1 FROM DETALLE_PAGO dp WHERE dp.deu_id = DEUDA.deu_id)
                AND NOT EXISTS (SELECT 1 FROM DETALLE_COMPROBANTE_DE_PAGO dc WHERE dc.deu_id = DEUDA.deu_id)",
            array_map('intval', $deuIds)
        )->rowCount();
    }

    /** @param int[] $perIds */
    public function crearCuotas(array $perIds, int $concId, string $descripcion, float $monto, string $fechaGeneracion, string $fechaVencimiento): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO DEUDA (per_id, conc_id, ins_id, deu_descripcion, deu_monto_original, deu_saldo,
                                deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor)
             VALUES (?, ?, NULL, ?, ?, ?, ?, ?, 1)'
        );

        foreach ($perIds as $perId) {
            $stmt->execute([$perId, $concId, $descripcion, $monto, $monto, $fechaGeneracion, $fechaVencimiento]);
        }

        return count($perIds);
    }
}
