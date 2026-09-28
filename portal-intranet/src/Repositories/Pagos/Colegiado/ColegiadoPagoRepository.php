<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Colegiado;

use PortalIntranet\Shared\Repository;

/**
 * Vista de solo lectura de COLEGIADO para "Gestionar Pagos del
 * colegiado" -- DEUDA y PAGO cuelgan de PERSONA.per_id, no de
 * COLEGIADO.col_id directamente, así que aquí solo se resuelve
 * COLEGIADO -> PERSONA y se agrega el resumen de deuda.
 */
final class ColegiadoPagoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listarConResumenDeuda(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp, c.per_id,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(DISTINCT CASE WHEN d.deu_saldo > 0 THEN d.deu_id END) AS deudas_pendientes,
                COALESCE(SUM(CASE WHEN d.deu_saldo > 0 THEN d.deu_saldo END), 0) AS saldo_pendiente
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN DEUDA d ON d.per_id = c.per_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, c.per_id, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }
}
