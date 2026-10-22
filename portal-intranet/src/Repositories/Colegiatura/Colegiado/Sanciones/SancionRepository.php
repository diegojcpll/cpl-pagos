<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Sanciones;

use PortalIntranet\Repositories\BaseRepository;

/** SANCION (Título VI "Faltas y Sanciones", Art. 86-94 del ESTATUTO-2024). Migrado desde api/gestion_colegiado/sanciones.php. */
final class SancionRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> Colegiados con conteo de sanciones y su habilitación actual. */
    public function listarColegiadosConTotal(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp, c.cat_id,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                eh.esthab_nombre,
                COUNT(s.sanc_id) AS total_sanciones,
                SUM(CASE WHEN s.sanc_estado = 1 THEN 1 ELSE 0 END) AS sanciones_vigentes
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            LEFT JOIN SANCION s ON c.col_id = s.col_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, c.cat_id, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, eh.esthab_nombre
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        return $this->consultar('
            SELECT sanc_id, col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion,
                   sanc_fecha_inicio, sanc_fecha_hecho, sanc_fecha_fin, sanc_estado
            FROM SANCION
            WHERE col_id = ?
            ORDER BY sanc_fecha_inicio DESC, sanc_id DESC
        ', [$colId]);
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $sancId): ?array
    {
        return $this->consultarUna('
            SELECT sanc_id, col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion,
                   sanc_fecha_inicio, sanc_fecha_hecho, sanc_fecha_fin, sanc_estado
            FROM SANCION WHERE sanc_id = ? LIMIT 1
        ', [$sancId]);
    }

    /** Suspensiones ya impuestas al colegiado (reincidencia del Art. 88.b), sin contar $excluirSancId. */
    public function contarSuspensionesPrevias(int $colId, int $excluirSancId = 0): int
    {
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total FROM SANCION WHERE col_id = ? AND sanc_tipo = ? AND sanc_id <> ?',
            [$colId, 'Suspensión', $excluirSancId]
        );

        return (int) ($fila['total'] ?? 0);
    }

    public function existeColegiado(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]) !== null;
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): void
    {
        $this->ejecutar('
            INSERT INTO SANCION (col_id, sanc_tipo, sanc_motivo, sanc_organo, sanc_resolucion, sanc_fecha_inicio, sanc_fecha_hecho, sanc_fecha_fin, sanc_estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
        ', [$datos['col_id'], $datos['sanc_tipo'], $datos['sanc_motivo'], $datos['sanc_organo'], $datos['sanc_resolucion'], $datos['sanc_fecha_inicio'], $datos['sanc_fecha_hecho'], $datos['sanc_fecha_fin']]);
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(int $sancId, array $datos): void
    {
        $this->ejecutar('
            UPDATE SANCION
            SET col_id = ?, sanc_tipo = ?, sanc_motivo = ?, sanc_organo = ?,
                sanc_resolucion = ?, sanc_fecha_inicio = ?, sanc_fecha_hecho = ?, sanc_fecha_fin = ?
            WHERE sanc_id = ?
        ', [$datos['col_id'], $datos['sanc_tipo'], $datos['sanc_motivo'], $datos['sanc_organo'], $datos['sanc_resolucion'], $datos['sanc_fecha_inicio'], $datos['sanc_fecha_hecho'], $datos['sanc_fecha_fin'], $sancId]);
    }

    public function actualizarEstado(int $sancId, int $nuevoEstado): void
    {
        $this->ejecutar('UPDATE SANCION SET sanc_estado = ? WHERE sanc_id = ?', [$nuevoEstado, $sancId]);
    }

    /** sanc_id no es referenciado por ninguna otra tabla (verificado contra INFORMATION_SCHEMA). */
    public function eliminar(int $sancId): void
    {
        $this->ejecutar('DELETE FROM SANCION WHERE sanc_id = ?', [$sancId]);
    }

    /** @return array<int,string> Tipos de sanción vigentes (sanc_estado=1) de este colegiado. */
    public function tiposVigentesPorColegiado(int $colId): array
    {
        return $this->ejecutar('SELECT sanc_tipo FROM SANCION WHERE col_id = ? AND sanc_estado = 1', [$colId])->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function idEstadoHabilitacionPorAbreviatura(string $abreviatura): ?int
    {
        $fila = $this->consultarUna('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = ? LIMIT 1', [$abreviatura]);

        return $fila !== null ? (int) $fila['esthab_id'] : null;
    }

    public function obtenerEsthabActual(int $colId): ?int
    {
        $fila = $this->consultarUna('SELECT esthab_id FROM COLEGIADO WHERE col_id = ?', [$colId]);

        return $fila !== null && $fila['esthab_id'] !== null ? (int) $fila['esthab_id'] : null;
    }

    /** Honorario (cat. 3): distinción honorífica sin habilitación ni derechos (Estatuto Art. 15 y 54). */
    public function esHonorario(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? AND cat_id = 3 LIMIT 1', [$colId]) !== null;
    }

    public function actualizarEsthab(int $colId, ?int $esthabId): void
    {
        \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::cambiar($this->getConnection(), $colId, $esthabId, 'Sanciones', 'por la situación de sus sanciones');
    }
}
