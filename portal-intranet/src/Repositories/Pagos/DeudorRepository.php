<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Vista combinada de "deudores": colegiados + personas externas
 * (PERSONA.per_tipo_persona = 'E') que ya tienen alguna DEUDA o PAGO,
 * usada por "Registrar deuda" y "Registrar pago" (a diferencia de
 * ColegiadoPagoRepository, que solo lista colegiados).
 *
 * Un externo "candidato" (sin deuda/pago todavía) también se incluye
 * si está activo, para poder generarle su primera deuda.
 */
final class DeudorRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listarConResumenDeuda(): array
    {
        return $this->consultar("
            SELECT
                p.per_id, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                p.per_nro_dociden, td.tipo_dociden_abreviatura,
                c.col_id, c.col_nro_registro_cpp, cat.cat_nombre,
                CASE WHEN c.col_id IS NOT NULL THEN 'COL' ELSE 'EXT' END AS tipo,
                COUNT(DISTINCT CASE WHEN d.deu_saldo > 0 THEN d.deu_id END) AS deudas_pendientes,
                COALESCE(SUM(CASE WHEN d.deu_saldo > 0 THEN d.deu_saldo END), 0) AS saldo_pendiente,
                COUNT(DISTINCT CASE WHEN d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE() THEN d.deu_id END) AS deudas_vencidas
            FROM PERSONA p
            LEFT JOIN COLEGIADO c ON c.per_id = p.per_id AND c.col_id = (
                SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = p.per_id
            )
            LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
            -- Una cuota de un mes futuro (pagada o por pagar por adelantado) no es deuda todavía: la deuda llega hasta el mes vigente
            LEFT JOIN DEUDA d ON d.per_id = p.per_id AND (d.deu_fecha_generacion IS NULL OR d.deu_fecha_generacion <= NOW())
            WHERE p.per_estado = 1
              AND (
                    c.col_id IS NOT NULL
                 OR EXISTS (SELECT 1 FROM DEUDA d2 WHERE d2.per_id = p.per_id)
                 OR EXISTS (SELECT 1 FROM PAGO g2 WHERE g2.per_id = p.per_id)
              )
            GROUP BY p.per_id, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                     p.per_nro_dociden, td.tipo_dociden_abreviatura, c.col_id, c.col_nro_registro_cpp, cat.cat_nombre
            ORDER BY saldo_pendiente DESC, p.per_ape_paterno ASC
        ");
    }

    /** Para los KPI de "Resumen de pagos": cuántos colegiados están habilitados / con deuda. */
    public function conteoColegiadosPorHabilitacion(): array
    {
        return $this->consultar('
            SELECT eh.esthab_nombre AS estado, COUNT(*) AS cantidad
              FROM COLEGIADO c
              LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
             GROUP BY eh.esthab_nombre
        ');
    }
}
