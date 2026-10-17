<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Repositories\BaseRepository;

/** Lectura de checklist de requisitos por colegiado. Migrado desde api/gestion_colegiado/ver_requisitos.php. */
final class VerRequisitosRepository extends BaseRepository
{
    public function contarRequisitosActivos(): int
    {
        return (int) ($this->consultarUna('SELECT COUNT(*) AS total FROM REQUISITO WHERE req_estado = 1')['total'] ?? 0);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiadosConAvance(): array
    {
        return $this->consultar('
            SELECT
                c.col_id,
                c.col_nro_registro_cpp,
                p.per_ape_paterno,
                p.per_ape_materno,
                p.per_nombres,
                SUM(CASE WHEN rc.rc_estado = 1 AND (r.req_cat_id IS NULL OR r.req_cat_id = c.cat_id) THEN 1 ELSE 0 END) AS cumplidos,
                (SELECT COUNT(*) FROM REQUISITO r2
                  WHERE r2.req_estado = 1 AND (r2.req_cat_id IS NULL OR r2.req_cat_id = c.cat_id)) AS total_aplicables
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN REQUISITO_COLEGIADO rc ON rc.col_id = c.col_id
            LEFT JOIN REQUISITO r ON r.req_id = rc.req_id
            WHERE COALESCE(c.cat_id, 0) <> 3
            GROUP BY c.col_id, c.cat_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarColegiadoPorId(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /**
     * Requisitos visibles para un colegiado: activos del catálogo, más
     * cualquiera ya desactivado que este colegiado tuviera marcado antes.
     * @return array<int,array<string,mixed>>
     */
    public function listarChecklistPorColegiado(int $colId): array
    {
        // Honorarios (cat. 3, Estatuto Art. 15): no presentan expediente, no hay checklist.
        if ($this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? AND cat_id = 3 LIMIT 1', [$colId]) !== null) {
            return [];
        }

        return $this->consultar('
            SELECT
                r.req_id, r.req_nombre_app, r.req_nombre_web, r.req_abreviatura, r.req_estado,
                COALESCE(rc.rc_estado, 0) AS rc_estado
            FROM REQUISITO r
            LEFT JOIN REQUISITO_COLEGIADO rc ON rc.req_id = r.req_id AND rc.col_id = ?
            WHERE (r.req_estado = 1 AND (r.req_cat_id IS NULL
                      OR r.req_cat_id = (SELECT c0.cat_id FROM COLEGIADO c0 WHERE c0.col_id = ?)))
               OR rc.rc_id IS NOT NULL
            ORDER BY r.req_nombre_app ASC
        ', [$colId, $colId]);
    }
}
