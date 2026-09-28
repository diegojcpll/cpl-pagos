<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de CATEGORIA. */
final class CategoriaRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT cat_id, cat_nombre, cat_abreviatura, cat_estado FROM CATEGORIA ORDER BY cat_id ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT cat_id, cat_nombre, cat_abreviatura, cat_estado FROM CATEGORIA WHERE cat_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Busca una categoría con el mismo nombre o abreviatura (sin
     * distinguir mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, string $abreviatura, ?int $excluirId = null): ?array
    {
        $sql = '
            SELECT cat_id, cat_nombre, cat_abreviatura
            FROM CATEGORIA
            WHERE (LOWER(TRIM(cat_nombre)) = LOWER(?) OR UPPER(TRIM(cat_abreviatura)) = UPPER(?))
        ';
        $parametros = [$nombre, $abreviatura];

        if ($excluirId !== null) {
            $sql .= ' AND cat_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $abreviatura, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO CATEGORIA (cat_nombre, cat_abreviatura, cat_estado) VALUES (?, ?, ?)',
            [$nombre, $abreviatura, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $abreviatura): void
    {
        $this->ejecutar(
            'UPDATE CATEGORIA SET cat_nombre = ?, cat_abreviatura = ? WHERE cat_id = ?',
            [$nombre, $abreviatura, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE CATEGORIA SET cat_estado = ? WHERE cat_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM CATEGORIA WHERE cat_id = ?', [$id]);
    }

    /** COLEGIADO.cat_id referencia esta tabla. */
    public function contarColegiadosAsociados(int $id): int
    {
        return $this->contarRelaciones('COLEGIADO', 'cat_id', $id);
    }
}
