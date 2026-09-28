<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de ESTADO_HABILITACION. */
final class EstadoHabilitacionRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT esthab_id, esthab_nombre, esthab_abreviatura, esthab_estado FROM ESTADO_HABILITACION ORDER BY esthab_id ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT esthab_id, esthab_nombre, esthab_abreviatura, esthab_estado FROM ESTADO_HABILITACION WHERE esthab_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Busca un estado de habilitación con el mismo nombre o abreviatura
     * (sin distinguir mayúsculas/minúsculas), excluyendo $excluirId al
     * editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, string $abreviatura, ?int $excluirId = null): ?array
    {
        $sql = '
            SELECT esthab_id, esthab_nombre, esthab_abreviatura
            FROM ESTADO_HABILITACION
            WHERE (LOWER(TRIM(esthab_nombre)) = LOWER(?) OR UPPER(TRIM(esthab_abreviatura)) = UPPER(?))
        ';
        $parametros = [$nombre, $abreviatura];

        if ($excluirId !== null) {
            $sql .= ' AND esthab_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, string $abreviatura, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO ESTADO_HABILITACION (esthab_nombre, esthab_abreviatura, esthab_estado) VALUES (?, ?, ?)',
            [$nombre, $abreviatura, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, string $abreviatura): void
    {
        $this->ejecutar(
            'UPDATE ESTADO_HABILITACION SET esthab_nombre = ?, esthab_abreviatura = ? WHERE esthab_id = ?',
            [$nombre, $abreviatura, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE ESTADO_HABILITACION SET esthab_estado = ? WHERE esthab_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM ESTADO_HABILITACION WHERE esthab_id = ?', [$id]);
    }

    /** COLEGIADO.esthab_id referencia esta tabla. */
    public function contarColegiadosAsociados(int $id): int
    {
        return $this->contarRelaciones('COLEGIADO', 'esthab_id', $id);
    }
}
