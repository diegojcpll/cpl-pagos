<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Datos para los 2 reportes de solo lectura de Pagos (Pagos > colegiado
 * > Reportes, Pagos > eventos > Reportes). Migrado desde
 * portal-intranet/pagos/reportes_pagos_colegiado.php +
 * reportes_pagos_eventos.php.
 *
 * "Colegiado" filtra por CONCEPTO_COBRO.conc_codigo LIKE 'COL-%'
 * (varios conceptos de colegiatura); "eventos" filtra por el código
 * fijo 'ING-CUR-EVEN' (mismo concepto que usa
 * GestionPagosEventosService al generar la deuda de una inscripción).
 */
final class PagoReporteRepository extends Repository
{
    private const CODIGO_EVENTOS = 'ING-CUR-EVEN';

    // ── Colegiado ──────────────────────────────────────────────────

    public function totalGeneradoColegiado(): float
    {
        return (float) $this->conexion()->query(
            "SELECT COALESCE(SUM(d.deu_monto_original), 0)
             FROM DEUDA d
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE cc.conc_codigo LIKE 'COL-%'"
        )->fetchColumn();
    }

    public function totalSaldoColegiado(): float
    {
        return (float) $this->conexion()->query(
            "SELECT COALESCE(SUM(d.deu_saldo), 0)
             FROM DEUDA d
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE cc.conc_codigo LIKE 'COL-%'"
        )->fetchColumn();
    }

    /** @return array<int,array{conc_nombre:string,total:int,monto:float}> */
    public function deudasPorConceptoColegiado(): array
    {
        return $this->consultar(
            "SELECT cc.conc_nombre, COUNT(*) AS total, COALESCE(SUM(d.deu_monto_original), 0) AS monto
             FROM DEUDA d
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE cc.conc_codigo LIKE 'COL-%'
             GROUP BY cc.conc_nombre
             ORDER BY monto DESC"
        );
    }

    /** @return array<int,array<string,mixed>> últimos 15 (por DETALLE_PAGO) */
    public function ultimosPagosColegiado(): array
    {
        return $this->consultar(
            "SELECT p.pago_fecha, per.per_ape_paterno, per.per_ape_materno, per.per_nombres, per.per_razon_social,
                    dp.dp_monto_pagado, fp.fp_nombre
             FROM DETALLE_PAGO dp
             INNER JOIN PAGO p ON p.pago_id = dp.pago_id
             INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             LEFT JOIN PERSONA per ON per.per_id = p.per_id
             LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
             WHERE cc.conc_codigo LIKE 'COL-%' AND p.pago_estado = 'A'
             ORDER BY p.pago_fecha DESC
             LIMIT 15"
        );
    }

    /** @return array<int,array{conc_nombre:string,cantidad:int,total:float}> */
    public function recaudadoPorConceptoColegiado(): array
    {
        return $this->consultar(
            "SELECT cc.conc_nombre, COUNT(*) AS cantidad, COALESCE(SUM(dp.dp_monto_pagado), 0) AS total
             FROM DETALLE_PAGO dp
             JOIN PAGO pg ON pg.pago_id = dp.pago_id
             JOIN DEUDA d ON d.deu_id = dp.deu_id
             JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE pg.pago_estado = 'A' AND cc.conc_codigo LIKE 'COL-%'
             GROUP BY cc.conc_nombre
             ORDER BY total DESC"
        );
    }

    /** @return array<int,array{fp_nombre:?string,cantidad:int,total:float}> */
    public function ingresosPorFormaPago(): array
    {
        return $this->consultar(
            "SELECT fp.fp_nombre, COUNT(*) AS cantidad, COALESCE(SUM(pg.pago_total_pagado), 0) AS total
             FROM PAGO pg
             LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
             WHERE pg.pago_estado = 'A'
             GROUP BY fp.fp_nombre
             ORDER BY total DESC"
        );
    }

    /** @return array<int,array<string,mixed>> las 20 deudas vencidas más antiguas */
    public function morosidad(): array
    {
        return $this->consultar(
            "SELECT p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                    d.deu_saldo, DATEDIFF(CURDATE(), d.deu_fecha_vencimiento) AS dias
             FROM DEUDA d
             JOIN PERSONA p ON p.per_id = d.per_id
             WHERE d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE()
             ORDER BY dias DESC
             LIMIT 20"
        );
    }

    /** @return array<int,array{esthab_nombre:?string,cantidad:int}> */
    public function padronPorEstadoHabilitacion(): array
    {
        return $this->consultar(
            'SELECT eh.esthab_nombre, COUNT(*) AS cantidad
             FROM COLEGIADO c
             LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
             WHERE c.col_id = (SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = c.per_id)
             GROUP BY eh.esthab_nombre
             ORDER BY cantidad DESC'
        );
    }

    /** @return array<int,array<string,mixed>> los 20 últimos comprobantes */
    public function comprobantesRecientes(): array
    {
        return $this->consultar(
            'SELECT c.cp_serie, c.cp_numero_correlativo, c.cp_fecha_emision, t.tcp_nombre, c.cp_total, c.cp_estado_sunat,
                    p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social
             FROM COMPROBANTE_DE_PAGO c
             LEFT JOIN TIPO_COMPROBANTE_DE_PAGO t ON t.tcp_id = c.tcp_id
             LEFT JOIN PERSONA p ON p.per_id = c.per_id
             ORDER BY c.cp_fecha_emision DESC
             LIMIT 20'
        );
    }

    /** @return array<string,float> [aaaa-mm => devengado] de los últimos 6 meses */
    public function devengadoPorMes(): array
    {
        $filas = $this->consultar(
            "SELECT DATE_FORMAT(deu_fecha_generacion, '%Y-%m') AS mes, COALESCE(SUM(deu_monto_original), 0) AS total
             FROM DEUDA
             WHERE deu_fecha_generacion >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes"
        );

        return array_map('floatval', array_column($filas, 'total', 'mes'));
    }

    /** @return array<string,float> [aaaa-mm => recaudado] de los últimos 6 meses */
    public function recaudadoPorMes(): array
    {
        $filas = $this->consultar(
            "SELECT DATE_FORMAT(pago_fecha, '%Y-%m') AS mes, COALESCE(SUM(pago_total_pagado), 0) AS total
             FROM PAGO
             WHERE pago_estado = 'A' AND pago_fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mes"
        );

        return array_map('floatval', array_column($filas, 'total', 'mes'));
    }

    // ── Eventos ────────────────────────────────────────────────────

    public function totalGeneradoEventos(): float
    {
        return (float) $this->ejecutar(
            'SELECT COALESCE(SUM(d.deu_monto_original), 0)
             FROM DEUDA d
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE cc.conc_codigo = ?',
            [self::CODIGO_EVENTOS]
        )->fetchColumn();
    }

    public function totalSaldoEventos(): float
    {
        return (float) $this->ejecutar(
            'SELECT COALESCE(SUM(d.deu_saldo), 0)
             FROM DEUDA d
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             WHERE cc.conc_codigo = ?',
            [self::CODIGO_EVENTOS]
        )->fetchColumn();
    }

    /** @return array<int,array{ce_nombre:string,inscritos:int,total:float}> top 15 */
    public function ingresosPorEvento(): array
    {
        return $this->consultar(
            'SELECT ce.ce_nombre, COUNT(i.ins_id) AS inscritos, COALESCE(SUM(i.ins_costo), 0) AS total
             FROM CURSO_EVENTO ce
             LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
             GROUP BY ce.ce_id, ce.ce_nombre
             HAVING inscritos > 0
             ORDER BY total DESC
             LIMIT 15'
        );
    }

    /** @return array<int,array<string,mixed>> últimos 15 (por DETALLE_PAGO) */
    public function ultimosPagosEventos(): array
    {
        return $this->ejecutar(
            "SELECT p.pago_fecha, per.per_ape_paterno, per.per_ape_materno, per.per_nombres, per.per_razon_social,
                    dp.dp_monto_pagado, fp.fp_nombre
             FROM DETALLE_PAGO dp
             INNER JOIN PAGO p ON p.pago_id = dp.pago_id
             INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             LEFT JOIN PERSONA per ON per.per_id = p.per_id
             LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
             WHERE cc.conc_codigo = ? AND p.pago_estado = 'A'
             ORDER BY p.pago_fecha DESC
             LIMIT 15",
            [self::CODIGO_EVENTOS]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}
