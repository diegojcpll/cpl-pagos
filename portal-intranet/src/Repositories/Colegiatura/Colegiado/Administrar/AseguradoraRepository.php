<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de ASEGURADORA. */
final class AseguradoraRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT aseg_id, aseg_nombre, aseg_abreviatura, aseg_estado FROM ASEGURADORA ORDER BY aseg_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT aseg_id, aseg_nombre, aseg_abreviatura, aseg_estado FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Busca una aseguradora con el mismo nombre (sin distinguir
     * mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT aseg_id FROM ASEGURADORA WHERE LOWER(TRIM(aseg_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND aseg_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $abreviatura, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO ASEGURADORA (aseg_nombre, aseg_abreviatura, aseg_estado) VALUES (?, ?, ?)',
            [$nombre, $abreviatura, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, string $estado): void
    {
        $this->ejecutar(
            'UPDATE ASEGURADORA SET aseg_nombre = ?, aseg_abreviatura = ?, aseg_estado = ? WHERE aseg_id = ?',
            [$nombre, $abreviatura, $estado, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE ASEGURADORA SET aseg_estado = ? WHERE aseg_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM ASEGURADORA WHERE aseg_id = ?', [$id]);
    }

    /** COLEGIADO.aseg_id referencia esta tabla. */
    public function contarColegiadosAsociados(int $id): int
    {
        return $this->contarRelaciones('COLEGIADO', 'aseg_id', $id);
    }
}
