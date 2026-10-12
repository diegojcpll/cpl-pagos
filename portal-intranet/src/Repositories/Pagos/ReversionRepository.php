<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Lecturas de "Anulaciones y extornos": comprobantes vigentes, pagos
 * activos y el historial de lo ya revertido. Las escrituras (anular /
 * extornar) siguen en ComprobanteService y GestionPagosColegiadoService,
 * vía api/colegiado_pago.php.
 *
 * COMPROBANTE_DE_PAGO.cp_estado_sunat: 'E' emitido (vigente), 'A' anulado
 * -- el motivo de la anulación queda en cp_observacion.
 * PAGO.pago_estado: 'A' activo, 'X' extornado -- motivo en pago_motivo_extorno.
 */
final class ReversionRepository extends Repository
{
    /** Nombre del receptor/deudor: apellidos y nombres o, si no tiene, la razón social. */
    private const NOMBRE_PERSONA = "COALESCE(
        NULLIF(TRIM(CONCAT_WS(', ', NULLIF(TRIM(CONCAT_WS(' ', p.per_ape_paterno, p.per_ape_materno)), ''), NULLIF(TRIM(p.per_nombres), ''))), ''),
        NULLIF(TRIM(p.per_razon_social), ''),
        CONCAT('Persona #', p.per_id))";

    /** @return array<int,array<string,mixed>> */
    public function comprobantes(string $estado): array
    {
        return $this->consultar(
            'SELECT c.cp_id, c.per_id, c.tcp_id, t.tcp_nombre, c.cp_serie, c.cp_numero_correlativo,
                    DATE(c.cp_fecha_emision) AS fecha, c.cp_total, c.cp_observacion,
                    ' . self::NOMBRE_PERSONA . ' AS receptor, p.per_nro_dociden
               FROM COMPROBANTE_DE_PAGO c
               LEFT JOIN TIPO_COMPROBANTE_DE_PAGO t ON t.tcp_id = c.tcp_id
               LEFT JOIN PERSONA p ON p.per_id = c.per_id
              WHERE c.cp_estado_sunat = ?
              ORDER BY c.cp_fecha_emision DESC, c.cp_id DESC',
            [$estado]
        );
    }

    /**
     * Pagos por estado ('A' activos / 'X' extornados), con el comprobante
     * vigente que los cubre (si hay): un pago con comprobante vigente no
     * se puede extornar hasta anularlo.
     *
     * @return array<int,array<string,mixed>>
     */
    public function pagos(string $estado): array
    {
        return $this->consultar(
            "SELECT pg.pago_id, pg.per_id, DATE(pg.pago_fecha) AS fecha, pg.pago_total_pagado,
                    pg.fp_codigo, fp.fp_nombre, pg.pago_referencia, pg.pago_motivo_extorno,
                    " . self::NOMBRE_PERSONA . " AS deudor, p.per_nro_dociden,
                    (SELECT CONCAT(c.cp_serie, '-', LPAD(c.cp_numero_correlativo, 8, '0'))
                       FROM PAGO_COMPROBANTE pc
                       JOIN COMPROBANTE_DE_PAGO c ON c.cp_id = pc.cp_id
                      WHERE pc.pago_id = pg.pago_id AND c.cp_estado_sunat = 'E'
                      ORDER BY c.cp_id DESC LIMIT 1) AS comprobante_vigente
               FROM PAGO pg
               LEFT JOIN PERSONA p ON p.per_id = pg.per_id
               LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
              WHERE pg.pago_estado = ?
              ORDER BY pg.pago_fecha DESC, pg.pago_id DESC",
            [$estado]
        );
    }

    /** @return array<string,mixed>|null */
    public function comprobante(int $cpId): ?array
    {
        return $this->consultarUna(
            'SELECT c.cp_id, c.cp_serie, c.cp_numero_correlativo, DATE(c.cp_fecha_emision) AS fecha,
                    DATE_FORMAT(c.cp_hora_emision, \'%H:%i\') AS hora, t.tcp_nombre,
                    c.cp_total_gravado, c.cp_total_inafecto, c.cp_igv, c.cp_total, c.cp_son,
                    c.cp_observacion, c.cp_estado_sunat,
                    ' . self::NOMBRE_PERSONA . ' AS receptor, p.per_nro_dociden
               FROM COMPROBANTE_DE_PAGO c
               LEFT JOIN TIPO_COMPROBANTE_DE_PAGO t ON t.tcp_id = c.tcp_id
               LEFT JOIN PERSONA p ON p.per_id = c.per_id
              WHERE c.cp_id = ? LIMIT 1',
            [$cpId]
        );
    }

    /** @return array<int,array<string,mixed>> líneas del comprobante */
    public function lineasComprobante(int $cpId): array
    {
        return $this->consultar(
            'SELECT dcp_descripcion, dcp_cantidad, dcp_precio_unitario, dcp_afecto_igv, dcp_subtotal
               FROM DETALLE_COMPROBANTE_DE_PAGO WHERE cp_id = ? ORDER BY dcp_id',
            [$cpId]
        );
    }

    /** @return int[] pagos que cubre el comprobante */
    public function pagosDeComprobante(int $cpId): array
    {
        $filas = $this->consultar('SELECT pago_id FROM PAGO_COMPROBANTE WHERE cp_id = ? ORDER BY pago_id', [$cpId]);

        return array_map(static fn (array $f): int => (int) $f['pago_id'], $filas);
    }

    /** @return array<string,mixed>|null */
    public function pago(int $pagoId): ?array
    {
        return $this->consultarUna(
            'SELECT pg.pago_id, DATE(pg.pago_fecha) AS fecha, pg.pago_total_pagado, pg.pago_estado,
                    pg.pago_referencia, pg.pago_motivo_extorno, fp.fp_nombre, tr.tra_apellidos_nombres,
                    ' . self::NOMBRE_PERSONA . ' AS deudor, p.per_nro_dociden
               FROM PAGO pg
               LEFT JOIN PERSONA p ON p.per_id = pg.per_id
               LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
               LEFT JOIN TRABAJADOR tr ON tr.tra_id = pg.tra_id
              WHERE pg.pago_id = ? LIMIT 1',
            [$pagoId]
        );
    }

    /** @return array<int,array<string,mixed>> deudas que cubrió el pago */
    public function lineasPago(int $pagoId): array
    {
        return $this->consultar(
            'SELECT dp.deu_id, dp.dp_monto_pagado, d.deu_descripcion, d.deu_saldo, cc.conc_nombre
               FROM DETALLE_PAGO dp
               JOIN DEUDA d ON d.deu_id = dp.deu_id
               LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE dp.pago_id = ? ORDER BY dp.dp_id',
            [$pagoId]
        );
    }

    /** @return array<int,array<string,mixed>> comprobantes (vigentes o anulados) que cubren el pago */
    public function comprobantesDePago(int $pagoId): array
    {
        return $this->consultar(
            "SELECT c.cp_id, CONCAT(c.cp_serie, '-', LPAD(c.cp_numero_correlativo, 8, '0')) AS documento, c.cp_estado_sunat
               FROM PAGO_COMPROBANTE pc JOIN COMPROBANTE_DE_PAGO c ON c.cp_id = pc.cp_id
              WHERE pc.pago_id = ? ORDER BY c.cp_id",
            [$pagoId]
        );
    }
}
