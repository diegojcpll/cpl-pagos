<?php

declare(strict_types=1);

namespace App\Pagos\Repositories;

use App\Shared\Repository;

/**
 * Vista de solo lectura de CURSO_EVENTO + INSCRIPCION para "Gestionar
 * pagos de eventos". El costo de cada inscripción ya viene fijado en
 * INSCRIPCION.ins_costo (capturado de CURSO_EVENTO al inscribirse), y
 * si está pagada se sabe por INSCRIPCION.pago_id (ver
 * extra_sql/adicional14_pago_inscripcion.sql).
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
                SUM(CASE WHEN i.pago_id IS NULL THEN 1 ELSE 0 END) AS pendientes_pago
            FROM CURSO_EVENTO ce
            LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id
            GROUP BY ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio
            ORDER BY ce.ce_fecha_inicio DESC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarInscripcionesPorEvento(int $ceId): array
    {
        return $this->consultar('
            SELECT
                i.ins_id, i.per_id, i.ce_id, i.ins_costo, i.ins_fecha, i.pago_id,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                pg.pago_fecha, fp.fp_nombre
            FROM INSCRIPCION i
            INNER JOIN PERSONA p ON p.per_id = i.per_id
            LEFT JOIN PAGO pg ON pg.pago_id = i.pago_id
            LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
            WHERE i.ce_id = ?
            ORDER BY i.pago_id IS NULL DESC, p.per_ape_paterno ASC
        ', [$ceId]);
    }

    /** @return array<string,mixed>|null */
    public function buscarInscripcion(int $insId): ?array
    {
        return $this->consultarUna(
            'SELECT ins_id, per_id, ce_id, ins_costo, pago_id FROM INSCRIPCION WHERE ins_id = ? LIMIT 1',
            [$insId]
        );
    }

    public function marcarComoPagada(int $insId, int $pagoId): void
    {
        $this->ejecutar('UPDATE INSCRIPCION SET pago_id = ? WHERE ins_id = ?', [$pagoId, $insId]);
    }
}
