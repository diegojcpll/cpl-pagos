<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Catálogo de regiones naturales (REGION_NATURAL: costa/sierra/selva),
 * usado por UBIGEO.regnat_id ("asignar región" en ubigeo.php). Migrado
 * desde api/regiones.php.
 */
final class RegionRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT regnat_id, regnat_nombre, regnat_abreviatura FROM REGION_NATURAL ORDER BY regnat_nombre ASC');
    }

    public function existePorNombre(string $nombre, ?int $excluirId = null): bool
    {
        if ($excluirId !== null) {
            $fila = $this->consultarUna(
                'SELECT regnat_id FROM REGION_NATURAL WHERE regnat_id <> ? AND LOWER(TRIM(regnat_nombre)) = LOWER(?) LIMIT 1',
                [$excluirId, $nombre]
            );
        } else {
            $fila = $this->consultarUna(
                'SELECT regnat_id FROM REGION_NATURAL WHERE LOWER(TRIM(regnat_nombre)) = LOWER(?) LIMIT 1',
                [$nombre]
            );
        }

        return $fila !== null;
    }

    public function existe(int $id): bool
    {
        return $this->consultarUna('SELECT regnat_id FROM REGION_NATURAL WHERE regnat_id = ? LIMIT 1', [$id]) !== null;
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        return $this->consultarUna('SELECT regnat_id, regnat_nombre, regnat_abreviatura FROM REGION_NATURAL WHERE regnat_id = ?', [$id]);
    }

    public function crear(string $nombre, ?string $abreviatura): int
    {
        $this->ejecutar('INSERT INTO REGION_NATURAL (regnat_nombre, regnat_abreviatura) VALUES (?, ?)', [$nombre, $abreviatura]);

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $abreviatura): void
    {
        $this->ejecutar('UPDATE REGION_NATURAL SET regnat_nombre = ?, regnat_abreviatura = ? WHERE regnat_id = ?', [$nombre, $abreviatura, $id]);
    }

    /** Ubigeos asignados a esta región -- no se elimina en cascada. */
    public function contarUbigeosAsignados(int $id): int
    {
        return $this->contarRelaciones('UBIGEO', 'regnat_id', $id);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM REGION_NATURAL WHERE regnat_id = ?', [$id])->rowCount();
    }
}
