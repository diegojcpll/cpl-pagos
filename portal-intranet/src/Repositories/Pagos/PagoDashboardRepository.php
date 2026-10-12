<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Métricas y gráficos del dashboard de Pagos. Migrado desde
 * portal-intranet/pagos/dashboard.php. Cada consulta es independiente
 * (no hay transacción): un fallo aislado no debe tumbar el resto del
 * dashboard, por eso el Service envuelve cada llamada en su propio
 * try/catch con 0/[] de respaldo, igual que el original.
 */
final class PagoDashboardRepository extends Repository
{
    public function totalRecaudado(): float
    {
        return (float) $this->conexion()->query("SELECT COALESCE(SUM(pago_total_pagado), 0) FROM PAGO WHERE pago_estado = 'A'")->fetchColumn();
    }

    public function totalPendiente(): float
    {
        return (float) $this->conexion()->query('SELECT COALESCE(SUM(deu_saldo), 0) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();
    }

    public function deudoresActivos(): int
    {
        return (int) $this->conexion()->query('SELECT COUNT(DISTINCT per_id) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();
    }

    public function pagosEsteMes(): int
    {
        return (int) $this->conexion()->query(
            "SELECT COUNT(*) FROM PAGO WHERE pago_estado = 'A' AND DATE_FORMAT(pago_fecha, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')"
        )->fetchColumn();
    }

    /** @return array<string,float> [aaaa-mm => total] de los últimos 6 meses */
    public function recaudacionPorMes(): array
    {
        $filas = $this->consultar(
            "SELECT DATE_FORMAT(pago_fecha, '%Y-%m') AS ym, COALESCE(SUM(pago_total_pagado), 0) AS total
             FROM PAGO
             WHERE pago_estado = 'A' AND pago_fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
             GROUP BY ym"
        );

        return array_column($filas, 'total', 'ym');
    }

    /** @return array<int,array{conc_nombre:string,total:float}> top 8 conceptos */
    public function recaudadoPorConcepto(): array
    {
        return $this->consultar(
            'SELECT cc.conc_nombre, COALESCE(SUM(dp.dp_monto_pagado), 0) AS total
             FROM DETALLE_PAGO dp
             INNER JOIN PAGO pg ON pg.pago_id = dp.pago_id AND pg.pago_estado = \'A\'
             INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
             INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             GROUP BY cc.conc_id, cc.conc_nombre
             ORDER BY total DESC
             LIMIT 8'
        );
    }

    /** @return array<int,array{forma:string,total:int}> */
    public function formasPagoMasUsadas(): array
    {
        return $this->consultar(
            'SELECT COALESCE(fp.fp_nombre, p.fp_codigo) AS forma, COUNT(*) AS total
             FROM PAGO p
             LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
             WHERE p.pago_estado = \'A\'
             GROUP BY forma
             ORDER BY total DESC'
        );
    }

    /** @return array<int,array<string,mixed>> últimos 6 (por DETALLE_PAGO) */
    public function ultimosPagos(): array
    {
        return $this->consultar(
            'SELECT
                p.pago_fecha, dp.dp_monto_pagado, cc.conc_nombre, fp.fp_nombre,
                per.per_nombres, per.per_ape_paterno, per.per_ape_materno, per.per_razon_social
             FROM DETALLE_PAGO dp
             INNER JOIN PAGO p ON p.pago_id = dp.pago_id
             INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
             LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = p.fp_codigo
             LEFT JOIN PERSONA per ON per.per_id = p.per_id
             WHERE p.pago_estado = \'A\'
             ORDER BY p.pago_fecha DESC, p.pago_id DESC
             LIMIT 6'
        );
    }

    /** @return array<int,array<string,mixed>> top 5 deudas con mayor saldo */
    public function deudasConMayorSaldo(): array
    {
        return $this->consultar(
            'SELECT
                d.deu_saldo, d.deu_fecha_vencimiento, cc.conc_nombre,
                per.per_nombres, per.per_ape_paterno, per.per_ape_materno, per.per_razon_social
             FROM DEUDA d
             LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
             LEFT JOIN PERSONA per ON per.per_id = d.per_id
             WHERE d.deu_saldo > 0
             ORDER BY d.deu_saldo DESC
             LIMIT 5'
        );
    }
}
