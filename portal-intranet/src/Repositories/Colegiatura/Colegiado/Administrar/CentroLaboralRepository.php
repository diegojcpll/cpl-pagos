<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de CENTRO_LABORAL (con su UBIGEO). */
final class CentroLaboralRepository extends Repository
{
    private const SELECT = '
        SELECT cl.cl_id, cl.cl_nombre, cl.cl_ruc, cl.ubigeo_id, cl.cl_estado,
               u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
        FROM CENTRO_LABORAL cl
        LEFT JOIN UBIGEO u ON u.ubigeo_id = cl.ubigeo_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY cl.cl_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE cl.cl_id = ? LIMIT 1', [$id]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarUbigeos(): array
    {
        return $this->consultar(
            'SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC'
        );
    }

    public function existeUbigeo(string $ubigeoId): bool
    {
        return $this->consultarUna('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1', [$ubigeoId]) !== null;
    }

    /**
     * Busca un centro laboral con el mismo nombre (sin distinguir
     * mayúsculas/minúsculas), excluyendo $excluirId al editar.
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(string $nombre, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT cl_id FROM CENTRO_LABORAL WHERE LOWER(TRIM(cl_nombre)) = LOWER(?)';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND cl_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(string $nombre, ?string $ruc, ?string $ubigeoId, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO CENTRO_LABORAL (cl_nombre, cl_ruc, ubigeo_id, cl_estado) VALUES (?, ?, ?, ?)',
            [$nombre, $ruc, $ubigeoId, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $ruc, ?string $ubigeoId, string $estado): void
    {
        $this->ejecutar(
            'UPDATE CENTRO_LABORAL SET cl_nombre = ?, cl_ruc = ?, ubigeo_id = ?, cl_estado = ? WHERE cl_id = ?',
            [$nombre, $ruc, $ubigeoId, $estado, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE CENTRO_LABORAL SET cl_estado = ? WHERE cl_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM CENTRO_LABORAL WHERE cl_id = ?', [$id]);
    }

    /** INFORMACION_LABORAL.cl_id referencia esta tabla. */
    public function contarInformacionLaboralAsociada(int $id): int
    {
        return $this->contarRelaciones('INFORMACION_LABORAL', 'cl_id', $id);
    }
}
