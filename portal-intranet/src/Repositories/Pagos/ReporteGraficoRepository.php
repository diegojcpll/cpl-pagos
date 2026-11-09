<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Consultas de solo lectura de los 8 reportes gráficos de Pagos
 * (views/pagos/reportes_graficos.php). Cada método devuelve las
 * filas "crudas" de un año (o de una fecha de corte); la agrupación por
 * día / semana / mes y los filtros de pantalla los hace
 * public/assets/js/pagos/reportes_graficos.js, igual que en la vista previa aprobada.
 */
final class ReporteGraficoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function cajeros(): array
    {
        return $this->consultar('SELECT tra_id, tra_apellidos_nombres FROM TRABAJADOR ORDER BY tra_apellidos_nombres ASC');
    }

    /**
     * Formas de pago activas o con pagos registrados, de la más usada a la
     * menos usada (así "Efectivo" suele quedar primero en tablas y gráficos).
     *
     * @return array<int,array<string,mixed>>
     */
    public function formasPago(): array
    {
        return $this->consultar("
            SELECT fp.fp_codigo, fp.fp_nombre
              FROM FORMA_DE_PAGO fp
              LEFT JOIN PAGO p ON p.fp_codigo = fp.fp_codigo AND p.pago_estado = 'A'
             GROUP BY fp.fp_codigo, fp.fp_nombre, fp.fp_estado
            HAVING fp.fp_estado = 1 OR COUNT(p.pago_id) > 0
             ORDER BY COUNT(p.pago_id) DESC, fp.fp_nombre ASC
        ");
    }

    /** @return array<int,array<string,mixed>> */
    public function conceptos(): array
    {
        return $this->consultar('SELECT conc_id, conc_nombre FROM CONCEPTO_COBRO ORDER BY conc_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function tiposComprobante(): array
    {
        return $this->consultar('SELECT tcp_id, tcp_nombre FROM TIPO_COMPROBANTE_DE_PAGO WHERE tcp_estado = 1 ORDER BY tcp_id ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function estadosHabilitacion(): array
    {
        return $this->consultar('SELECT esthab_id, esthab_nombre FROM ESTADO_HABILITACION ORDER BY esthab_id ASC');
    }

    /** Primer año con movimientos (pagos, deudas o eventos). */
    public function anioInicio(): ?int
    {
        $fila = $this->consultarUna('
            SELECT MIN(anio) AS anio FROM (
                SELECT MIN(YEAR(pago_fecha)) AS anio FROM PAGO
                UNION ALL SELECT MIN(YEAR(COALESCE(deu_fecha_vencimiento, deu_fecha_generacion))) FROM DEUDA
                UNION ALL SELECT MIN(YEAR(ce_fecha_inicio)) FROM CURSO_EVENTO
            ) t
        ');

        return isset($fila['anio']) ? (int) $fila['anio'] : null;
    }

    /** Último año con eventos programados (los eventos pueden ser futuros). */
    public function anioFinEventos(): ?int
    {
        $fila = $this->consultarUna('SELECT MAX(YEAR(ce_fecha_inicio)) AS anio FROM CURSO_EVENTO');

        return isset($fila['anio']) ? (int) $fila['anio'] : null;
    }

    /**
     * Líneas de pago activas (una por deuda pagada) de un año.
     * Base de los reportes 1 (Recaudación de caja) y 2 (Ingresos por concepto).
     *
     * @return array<int,array<string,mixed>>
     */
    public function lineasPago(int $anio): array
    {
        return $this->consultar(
            "SELECT p.pago_id, DATE(p.pago_fecha) AS fecha, p.tra_id, p.fp_codigo, d.conc_id, dp.dp_monto_pagado AS monto
               FROM PAGO p
               INNER JOIN DETALLE_PAGO dp ON dp.pago_id = p.pago_id
               INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
              WHERE p.pago_estado = 'A' AND p.pago_fecha >= ? AND p.pago_fecha < ?
              ORDER BY p.pago_fecha ASC, p.pago_id ASC",
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }

    /**
     * Lo generado (devengado) y lo ya cobrado de esas mismas deudas, por
     * fecha de vencimiento (o de generación si no tiene vencimiento).
     * Reporte 3 (Devengado vs cobro).
     *
     * @return array<int,array<string,mixed>>
     */
    public function devengadoPorDia(int $anio): array
    {
        return $this->consultar(
            'SELECT DATE(COALESCE(deu_fecha_vencimiento, deu_fecha_generacion)) AS fecha,
                    SUM(deu_monto_original) AS generado,
                    SUM(deu_monto_original - deu_saldo) AS cobrado
               FROM DEUDA
              WHERE COALESCE(deu_fecha_vencimiento, deu_fecha_generacion) >= ?
                AND COALESCE(deu_fecha_vencimiento, deu_fecha_generacion) < ?
              GROUP BY DATE(COALESCE(deu_fecha_vencimiento, deu_fecha_generacion))
              ORDER BY fecha ASC',
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }

    /**
     * Colegiados con deuda vencida a una fecha de corte (saldo actual de
     * cada deuda cuyo vencimiento es anterior al corte). Reporte 4.
     *
     * @return array<int,array<string,mixed>>
     */
    public function morosos(string $corte): array
    {
        return $this->consultar(
            'SELECT c.col_id, c.col_nro_registro_cpp,
                    p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                    cat.cat_nombre,
                    MIN(DATE(d.deu_fecha_vencimiento)) AS debe_desde,
                    -- Reglamento Art. 69: el nivel de mora se mide solo con las cuotas ordinarias
                    SUM(cc.conc_codigo = \'COL-CUO-ORDI\') AS cuotas_vencidas,
                    SUM(d.deu_saldo) AS saldo_vencido
               FROM COLEGIADO c
               INNER JOIN PERSONA p ON p.per_id = c.per_id
               LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
               INNER JOIN DEUDA d ON d.per_id = c.per_id
               LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE d.deu_saldo > 0
                AND d.deu_fecha_vencimiento < ?
                AND c.col_id = (SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = c.per_id)
              GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, cat.cat_nombre
              ORDER BY debe_desde ASC, p.per_ape_paterno ASC',
            [$corte]
        );
    }

    /**
     * Comprobantes emitidos en un año, con la forma de pago y el cajero
     * del pago que los originó (si hay varios, el primero). Reporte 6.
     *
     * @return array<int,array<string,mixed>>
     */
    public function comprobantes(int $anio): array
    {
        return $this->consultar(
            'SELECT cp.cp_id, DATE(cp.cp_fecha_emision) AS fecha, cp.tcp_id, cp.cp_igv, cp.cp_total, cp.cp_estado_sunat,
                    pg.tra_id, pg.fp_codigo
               FROM COMPROBANTE_DE_PAGO cp
               LEFT JOIN PAGO pg ON pg.pago_id = (SELECT MIN(pc.pago_id) FROM PAGO_COMPROBANTE pc WHERE pc.cp_id = cp.cp_id)
              WHERE cp.cp_fecha_emision >= ? AND cp.cp_fecha_emision < ?
              ORDER BY cp.cp_fecha_emision ASC, cp.cp_id ASC',
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }

    /**
     * Cierres de caja de un año. Reporte 7.
     *
     * @return array<int,array<string,mixed>>
     */
    public function cierres(int $anio): array
    {
        return $this->consultar(
            'SELECT cc.cc_id, DATE(cc.cc_fecha) AS fecha, cc.tra_id, tr.tra_apellidos_nombres,
                    cc.cc_total_sistema, cc.cc_total_declarado, cc.cc_diferencia
               FROM CIERRE_CAJA cc
               LEFT JOIN TRABAJADOR tr ON tr.tra_id = cc.tra_id
              WHERE cc.cc_fecha >= ? AND cc.cc_fecha < ?
              ORDER BY cc.cc_fecha ASC, cc.cc_id ASC',
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }

    /**
     * Montos por forma de pago de los cierres de un año (para filtrar el
     * reporte 7 por forma de pago).
     *
     * @return array<int,array<string,mixed>>
     */
    public function cierresDetalle(int $anio): array
    {
        return $this->consultar(
            'SELECT ccd.cc_id, ccd.fp_codigo, ccd.ccd_monto_sistema, ccd.ccd_monto_declarado
               FROM CIERRE_CAJA_DETALLE ccd
               INNER JOIN CIERRE_CAJA cc ON cc.cc_id = ccd.cc_id
              WHERE cc.cc_fecha >= ? AND cc.cc_fecha < ?',
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }

    /**
     * Eventos que se realizan en un año con lo generado, lo pagado y la
     * cantidad de inscritos. Si una inscripción todavía no tiene su deuda
     * generada, se toma su costo (ins_costo) como pendiente. Reporte 8.
     *
     * @return array<int,array<string,mixed>>
     */
    public function eventos(int $anio): array
    {
        return $this->consultar(
            'SELECT ce.ce_id, ce.ce_nombre, DATE(ce.ce_fecha_inicio) AS fecha,
                    COUNT(i.ins_id) AS inscritos,
                    SUM(CASE WHEN i.ins_id IS NOT NULL AND COALESCE(d.deu_saldo, i.ins_costo) <= 0 THEN 1 ELSE 0 END) AS pagados,
                    COALESCE(SUM(COALESCE(d.deu_monto_original, i.ins_costo)), 0) AS generado,
                    COALESCE(SUM(COALESCE(d.deu_monto_original - d.deu_saldo, 0)), 0) AS recaudado
               FROM CURSO_EVENTO ce
               LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id
               LEFT JOIN DEUDA d ON d.ins_id = i.ins_id
              WHERE ce.ce_fecha_inicio >= ? AND ce.ce_fecha_inicio < ?
              GROUP BY ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio
              ORDER BY ce.ce_fecha_inicio DESC',
            [$anio . '-01-01', ($anio + 1) . '-01-01']
        );
    }
}
