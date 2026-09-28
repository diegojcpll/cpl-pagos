<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de REDES_SOCIALES. */
final class RedSocialRepository extends Repository
{
    private const SELECT = 'SELECT rs_id, rs_nombre, rs_abreviatura, rs_uso, rs_estado FROM REDES_SOCIALES';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY rs_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE rs_id = ? LIMIT 1', [$id]);
    }

    /**
     * Busca una red social con el mismo nombre (sin distinguir
     * mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT rs_id FROM REDES_SOCIALES WHERE LOWER(TRIM(rs_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND rs_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $abreviatura, string $uso, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO REDES_SOCIALES (rs_nombre, rs_abreviatura, rs_uso, rs_estado) VALUES (?, ?, ?, ?)',
            [$nombre, $abreviatura, $uso, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, string $uso, string $estado): void
    {
        $this->ejecutar(
            'UPDATE REDES_SOCIALES SET rs_nombre = ?, rs_abreviatura = ?, rs_uso = ?, rs_estado = ? WHERE rs_id = ?',
            [$nombre, $abreviatura, $uso, $estado, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE REDES_SOCIALES SET rs_estado = ? WHERE rs_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM REDES_SOCIALES WHERE rs_id = ?', [$id])->rowCount();
    }

    /** CDL_REDES_SOCIALES.rs_id referencia esta tabla. */
    public function contarEnlacesAsociados(int $id): int
    {
        return $this->contarRelaciones('CDL_REDES_SOCIALES', 'rs_id', $id);
    }
}
