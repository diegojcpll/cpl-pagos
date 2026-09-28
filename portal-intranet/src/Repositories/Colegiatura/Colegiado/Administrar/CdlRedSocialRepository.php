<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de CDL_REDES_SOCIALES -- enlaces reales del colegio hacia
 * cada red social del catálogo (FK cdl_id -> CDL_DATOS_GENERALES, FK rs_id
 * -> REDES_SOCIALES). Nadie referencia cdlrs_id como FK, así que eliminar
 * no necesita bloqueo por relaciones (a diferencia de RedSocialRepository,
 * que sí bloquea el borrado del catálogo si esta tabla lo referencia).
 */
final class CdlRedSocialRepository extends Repository
{
    private const SELECT = '
        SELECT
            cr.cdlrs_id, cr.cdl_id, cr.rs_id, cr.cdlrs_enlace, cr.cdlrs_estado,
            COALESCE(c.cdl_nombre, \'\') AS cdl_nombre,
            COALESCE(r.rs_nombre, \'\') AS rs_nombre
        FROM CDL_REDES_SOCIALES cr
        LEFT JOIN CDL_DATOS_GENERALES c ON c.cdl_id = cr.cdl_id
        LEFT JOIN REDES_SOCIALES r ON r.rs_id = cr.rs_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY c.cdl_nombre ASC, r.rs_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE cr.cdlrs_id = ? LIMIT 1', [$id]);
    }

    /** @return array<int,array<string,mixed>> Colegios disponibles para el <select> del formulario. */
    public function listarCdls(): array
    {
        return $this->consultar('SELECT cdl_id, cdl_nombre FROM CDL_DATOS_GENERALES ORDER BY cdl_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> Redes sociales disponibles para el <select> del formulario. */
    public function listarRedes(): array
    {
        return $this->consultar('SELECT rs_id, rs_nombre FROM REDES_SOCIALES ORDER BY rs_nombre ASC');
    }

    /**
     * Busca un enlace ya registrado para ese mismo colegio + red social,
     * excluyendo $excluirId al editar -- evita duplicar el mismo enlace
     * (un colegio no tiene dos Facebook).
     *
     * @return array<string,mixed>|null
     */
    public function buscarDuplicado(int $cdlId, int $rsId, ?int $excluirId = null): ?array
    {
        $sql = 'SELECT cdlrs_id FROM CDL_REDES_SOCIALES WHERE cdl_id = ? AND rs_id = ?';
        $parametros = [$cdlId, $rsId];

        if ($excluirId !== null) {
            $sql .= ' AND cdlrs_id <> ?';
            $parametros[] = $excluirId;
        }

        return $this->consultarUna($sql . ' LIMIT 1', $parametros);
    }

    public function crear(int $cdlId, int $rsId, string $enlace, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO CDL_REDES_SOCIALES (cdl_id, rs_id, cdlrs_enlace, cdlrs_estado) VALUES (?, ?, ?, ?)',
            [$cdlId, $rsId, $enlace, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, int $cdlId, int $rsId, string $enlace, string $estado): void
    {
        $this->ejecutar(
            'UPDATE CDL_REDES_SOCIALES SET cdl_id = ?, rs_id = ?, cdlrs_enlace = ?, cdlrs_estado = ? WHERE cdlrs_id = ?',
            [$cdlId, $rsId, $enlace, $estado, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE CDL_REDES_SOCIALES SET cdlrs_estado = ? WHERE cdlrs_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ?', [$id])->rowCount();
    }
}
