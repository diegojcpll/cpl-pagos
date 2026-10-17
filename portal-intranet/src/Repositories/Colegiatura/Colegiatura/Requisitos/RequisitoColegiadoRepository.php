<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Shared\Repository;
use Throwable;

/**
 * Acceso a datos del cruce colegiado <-> requisito (tabla
 * REQUISITO_COLEGIADO), usado por la pantalla "Establecer requisitos".
 * REQUISITO ya tiene su propia Repository (catálogo); esta es la del
 * cruce por colegiado.
 */
final class RequisitoColegiadoRepository extends Repository
{
    public function contarRequisitosActivos(): int
    {
        $fila = $this->consultarUna('SELECT COUNT(*) AS total FROM REQUISITO WHERE req_estado = 1');

        return (int) ($fila['total'] ?? 0);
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
                SUM(CASE WHEN rc.rc_estado = 1 AND r.req_id IS NOT NULL
                          AND (r.req_cat_id IS NULL OR r.req_cat_id = c.cat_id) THEN 1 ELSE 0 END) AS cumplidos,
                (SELECT COUNT(*) FROM REQUISITO r2
                  WHERE r2.req_estado = 1 AND (r2.req_cat_id IS NULL OR r2.req_cat_id = c.cat_id)) AS total_aplicables
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN REQUISITO_COLEGIADO rc ON rc.col_id = c.col_id
            LEFT JOIN REQUISITO r ON r.req_id = rc.req_id AND r.req_estado = 1
            WHERE COALESCE(c.cat_id, 0) <> 3
            GROUP BY c.col_id, c.cat_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** Honorario (cat. 3): distinción honorífica, no presenta expediente de incorporación (Estatuto Art. 15). */
    public function esHonorario(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? AND cat_id = 3 LIMIT 1', [$colId]) !== null;
    }

    public function colegiadoExiste(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]) !== null;
    }

    public function requisitoExiste(int $reqId): bool
    {
        return $this->consultarUna('SELECT req_id FROM REQUISITO WHERE req_id = ? LIMIT 1', [$reqId]) !== null;
    }

    /**
     * Requisitos activos del catálogo, más cualquier requisito ya
     * desactivado que este colegiado tuviera marcado antes (visibilidad
     * histórica, mismo criterio que 'catalogos' en informaciones_laborales.php).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarPorColegiado(int $colId): array
    {
        if ($this->esHonorario($colId)) {
            return [];
        }

        return $this->consultar('
            SELECT
                r.req_id, r.req_nombre_app, r.req_nombre_web, r.req_abreviatura, r.req_estado,
                rc.rc_id, COALESCE(rc.rc_estado, 0) AS rc_estado
            FROM REQUISITO r
            LEFT JOIN REQUISITO_COLEGIADO rc ON rc.req_id = r.req_id AND rc.col_id = ?
            WHERE (r.req_estado = 1 AND (r.req_cat_id IS NULL
                      OR r.req_cat_id = (SELECT c0.cat_id FROM COLEGIADO c0 WHERE c0.col_id = ?)))
               OR rc.rc_id IS NOT NULL
            ORDER BY r.req_nombre_app ASC
        ', [$colId, $colId]);
    }

    /** @return array<string,mixed>|null */
    public function buscarCruce(int $colId, int $reqId): ?array
    {
        return $this->consultarUna(
            'SELECT rc_id FROM REQUISITO_COLEGIADO WHERE col_id = ? AND req_id = ? LIMIT 1',
            [$colId, $reqId]
        );
    }

    public function actualizarEstado(int $rcId, int $estado): void
    {
        $this->ejecutar('UPDATE REQUISITO_COLEGIADO SET rc_estado = ? WHERE rc_id = ?', [$estado, $rcId]);
    }

    public function insertar(int $colId, int $reqId, int $estado): void
    {
        $this->ejecutar(
            'INSERT INTO REQUISITO_COLEGIADO (col_id, req_id, rc_estado) VALUES (?, ?, ?)',
            [$colId, $reqId, $estado]
        );
    }

    /**
     * Marca cumplidos, en una sola transacción, todos los requisitos
     * ACTIVOS del catálogo para el colegiado (crea la fila de los que
     * nunca se habían marcado y actualiza los pendientes). Devuelve
     * cuántas filas se tocaron en total.
     */
    public function marcarTodosCumplidos(int $colId): int
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $nuevos = $this->ejecutar(
                'INSERT INTO REQUISITO_COLEGIADO (col_id, req_id, rc_estado)
                 SELECT ?, r.req_id, 1
                 FROM REQUISITO r
                 WHERE r.req_estado = 1
                   AND (r.req_cat_id IS NULL OR r.req_cat_id = (SELECT c0.cat_id FROM COLEGIADO c0 WHERE c0.col_id = ?))
                   AND NOT EXISTS (SELECT 1 FROM REQUISITO_COLEGIADO rc WHERE rc.col_id = ? AND rc.req_id = r.req_id)',
                [$colId, $colId, $colId]
            );
            $marcados = $nuevos->rowCount();

            $pendientes = $this->ejecutar(
                'UPDATE REQUISITO_COLEGIADO rc
                 INNER JOIN REQUISITO r ON r.req_id = rc.req_id
                 SET rc.rc_estado = 1
                 WHERE rc.col_id = ? AND r.req_estado = 1 AND rc.rc_estado <> 1
                   AND (r.req_cat_id IS NULL OR r.req_cat_id = (SELECT c0.cat_id FROM COLEGIADO c0 WHERE c0.col_id = ?))',
                [$colId, $colId]
            );
            $marcados += $pendientes->rowCount();

            $pdo->commit();

            return $marcados;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
