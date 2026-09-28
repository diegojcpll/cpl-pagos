<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Migrado desde api/gestion_colegiado/centros_estudio.php. */
final class CentroEstudioRepository extends BaseRepository
{
    private const SELECT_CENTRO = 'ceu_id, ceu_tipo, ceu_nombre, ceu_dep_prov, ceu_tipo_gestion, ceu_estado';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ' . self::SELECT_CENTRO . ' FROM CENTRO_EST_UNIV ORDER BY ceu_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ' . self::SELECT_CENTRO . ' FROM CENTRO_EST_UNIV WHERE ceu_id = ? LIMIT 1', [$id]);
    }

    public function existeDuplicado(string $nombre, string $depProv, ?int $excluirId): bool
    {
        $sql = 'SELECT ceu_id FROM CENTRO_EST_UNIV WHERE LOWER(TRIM(ceu_nombre)) = LOWER(?) AND LOWER(TRIM(ceu_dep_prov)) = LOWER(?)';
        $params = [$nombre, $depProv];

        if ($excluirId !== null) {
            $sql .= ' AND ceu_id <> ?';
            $params[] = $excluirId;
        }

        return $this->consultarUna($sql, $params) !== null;
    }

    public function crear(string $tipo, string $nombre, string $depProv, string $gestion): void
    {
        $this->ejecutar('INSERT INTO CENTRO_EST_UNIV (ceu_tipo, ceu_nombre, ceu_dep_prov, ceu_tipo_gestion, ceu_estado) VALUES (?, ?, ?, ?, 1)', [$tipo, $nombre, $depProv, $gestion]);
    }

    public function actualizar(int $id, string $tipo, string $nombre, string $depProv, string $gestion): void
    {
        $this->ejecutar('UPDATE CENTRO_EST_UNIV SET ceu_tipo = ?, ceu_nombre = ?, ceu_dep_prov = ?, ceu_tipo_gestion = ? WHERE ceu_id = ?', [$tipo, $nombre, $depProv, $gestion, $id]);
    }

    public function obtenerEstado(int $id): ?string
    {
        $fila = $this->consultarUna('SELECT ceu_estado FROM CENTRO_EST_UNIV WHERE ceu_id = ? LIMIT 1', [$id]);

        return $fila !== null ? (string) $fila['ceu_estado'] : null;
    }

    public function actualizarEstado(int $id, int $nuevoEstado): void
    {
        $this->ejecutar('UPDATE CENTRO_EST_UNIV SET ceu_estado = ? WHERE ceu_id = ?', [$nuevoEstado, $id]);
    }

    /** FORMACION_PROFESIONAL.ceu_id referencia esta tabla. */
    public function contarFormacionesAsociadas(int $id): int
    {
        return $this->contarRelaciones('FORMACION_PROFESIONAL', 'ceu_id', $id);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM CENTRO_EST_UNIV WHERE ceu_id = ?', [$id])->rowCount();
    }
}
