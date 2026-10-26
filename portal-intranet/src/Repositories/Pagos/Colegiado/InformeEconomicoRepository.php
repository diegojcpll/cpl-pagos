<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Colegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Consultas de solo lectura del Informe económico (ingresos por concepto, reparto entre Consejos y datos del Art. 104). */
final class InformeEconomicoRepository extends BaseRepository
{
    /**
     * Lo recaudado en el período (pagos vigentes aplicados a deudas) por concepto, con la regla de reparto del concepto.
     *
     * @return array<int,array<string,mixed>>
     */
    public function recaudadoPorConcepto(string $desde, string $hasta): array
    {
        return $this->consultar(
            "SELECT c.conc_id, c.conc_codigo, c.conc_nombre,
                    COALESCE(SUM(dp.dp_monto_pagado), 0) AS recaudado,
                    COUNT(DISTINCT d.deu_id) AS deudas,
                    r.rg_pct_nacional, r.rg_base
               FROM DETALLE_PAGO dp
               INNER JOIN PAGO p ON p.pago_id = dp.pago_id
               INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
               INNER JOIN CONCEPTO_COBRO c ON c.conc_id = d.conc_id
               LEFT JOIN concepto_regla r ON r.conc_id = c.conc_id
              WHERE p.pago_estado = 'A' AND p.pago_fecha >= ? AND p.pago_fecha < ?
              GROUP BY c.conc_id, c.conc_codigo, c.conc_nombre, r.rg_pct_nacional, r.rg_base
              ORDER BY recaudado DESC",
            [$desde, $hasta]
        );
    }

    /**
     * Lo generado (deudas) en el período por concepto, con su saldo actual.
     *
     * @return array<int,array<string,mixed>>
     */
    public function generadoPorConcepto(string $desde, string $hasta): array
    {
        return $this->consultar(
            'SELECT c.conc_id, c.conc_codigo, c.conc_nombre,
                    COUNT(*) AS deudas,
                    COALESCE(SUM(d.deu_monto_original), 0) AS generado,
                    COALESCE(SUM(d.deu_saldo), 0) AS por_cobrar
               FROM DEUDA d
               INNER JOIN CONCEPTO_COBRO c ON c.conc_id = d.conc_id
              WHERE d.deu_fecha_generacion >= ? AND d.deu_fecha_generacion < ?
              GROUP BY c.conc_id, c.conc_codigo, c.conc_nombre',
            [$desde, $hasta]
        );
    }

    /** @return array<int,array<string,mixed>> colegiados por estado de habilitación (registro que se informa al Consejo Nacional) */
    public function colegiadosPorEstado(): array
    {
        return $this->consultar(
            // Se cuentan personas activas, no filas: un colegiado con dos registros contaba doble
            'SELECT COALESCE(eh.esthab_nombre, \'Sin estado\') AS estado, COUNT(DISTINCT c.per_id) AS total
               FROM COLEGIADO c
               JOIN PERSONA p ON p.per_id = c.per_id AND p.per_estado = 1
               LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
              GROUP BY estado
              ORDER BY total DESC'
        );
    }
}
