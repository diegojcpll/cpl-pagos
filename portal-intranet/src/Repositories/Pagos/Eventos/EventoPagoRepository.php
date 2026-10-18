<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Eventos;

use PortalIntranet\Shared\Repository;

/**
 * Vista de solo lectura de CURSO_EVENTO + INSCRIPCION para "Gestionar
 * Pagos de eventos". El costo de cada inscripción ya viene fijado en
 * INSCRIPCION.ins_costo (capturado de CURSO_EVENTO al inscribirse), pero
 * eso solo se vuelve cobrable cuando se genera su DEUDA (contra el
 * concepto ING-CUR-EVEN, enlazada por DEUDA.ins_id -- ver
 * extra_sql/adicional15_deuda_inscripcion.sql). Antes de generarla una
 * inscripción no tiene ninguna fila en DEUDA todavía.
 */
final class EventoPagoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listarEventosConResumenPago(): array
    {
        return $this->consultar('
            SELECT
                ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio,
                COUNT(i.ins_id) AS total_inscritos,
                SUM(CASE WHEN i.ins_id IS NOT NULL AND (d.deu_id IS NULL OR d.deu_saldo > 0) THEN 1 ELSE 0 END) AS pendientes_pago
            FROM CURSO_EVENTO ce
            LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
            LEFT JOIN DEUDA d ON d.ins_id = i.ins_id
            GROUP BY ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio
            ORDER BY ce.ce_fecha_inicio DESC
        ');
    }

    /**
     * d.deu_id/d.deu_saldo vienen NULL cuando la inscripción todavía no
     * tiene su deuda generada (estado "Sin deuda generada" en el DTO).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarInscripcionesPorEvento(int $ceId): array
    {
        return $this->consultar('
            SELECT
                i.ins_id, i.per_id, i.ce_id, i.ins_costo, i.ins_fecha,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                d.deu_id, d.deu_saldo
            FROM INSCRIPCION i
            INNER JOIN PERSONA p ON p.per_id = i.per_id
            LEFT JOIN DEUDA d ON d.ins_id = i.ins_id
            WHERE i.ce_id = ? AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
            ORDER BY (d.deu_id IS NULL) DESC, (d.deu_saldo > 0) DESC, p.per_ape_paterno ASC
        ', [$ceId]);
    }

    /**
     * Trae la inscripción junto con el nombre de su evento (para armar
     * la descripción de la deuda) y su deuda actual, si ya existe.
     *
     * @return array<string,mixed>|null
     */
    public function buscarInscripcion(int $insId): ?array
    {
        return $this->consultarUna(
            'SELECT i.ins_id, i.per_id, i.ce_id, i.ins_costo, ce.ce_nombre, d.deu_id, d.deu_saldo
             FROM INSCRIPCION i
             INNER JOIN CURSO_EVENTO ce ON ce.ce_id = i.ce_id
             LEFT JOIN DEUDA d ON d.ins_id = i.ins_id
             WHERE i.ins_id = ? LIMIT 1',
            [$insId]
        );
    }

    /**
     * pagos aplicados a deudas de inscripción de este evento (join
     * DETALLE_PAGO -> DEUDA -> INSCRIPCION para filtrar por ce_id). Una
     * fila por cada deuda que cubrió un pago, igual que
     * PagoRepository::listarPorPersona.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarPagosPorEvento(int $ceId): array
    {
        return $this->consultar('
            SELECT
                pg.pago_id, pg.pago_fecha, pg.pago_total_pagado, dp.dp_monto_pagado,
                fp.fp_nombre, tr.tra_apellidos_nombres,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social
            FROM DETALLE_PAGO dp
            INNER JOIN DEUDA d ON d.deu_id = dp.deu_id
            INNER JOIN INSCRIPCION i ON i.ins_id = d.ins_id
            INNER JOIN PAGO pg ON pg.pago_id = dp.pago_id
            LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
            LEFT JOIN TRABAJADOR tr ON tr.tra_id = pg.tra_id
            LEFT JOIN PERSONA p ON p.per_id = pg.per_id
            WHERE i.ce_id = ? AND pg.pago_estado = \'A\'
            ORDER BY pg.pago_fecha DESC, pg.pago_id DESC
        ', [$ceId]);
    }
}
