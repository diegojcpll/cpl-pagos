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
             WHERE cc.conc_codigo LIKE 'COL-%'
             ORDER BY p.pago_fecha DESC
             LIMIT 15"
        );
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
             LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id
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
             WHERE cc.conc_codigo = ?
             ORDER BY p.pago_fecha DESC
             LIMIT 15",
            [self::CODIGO_EVENTOS]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}
