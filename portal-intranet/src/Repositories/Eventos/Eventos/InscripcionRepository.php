<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Eventos;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de INSCRIPCION. Migrado desde api/inscripcion.php. */
final class InscripcionRepository extends BaseRepository
{
    private const SELECT = '
        SELECT
            ins.ins_id, ins.per_id, ins.ce_id, ins.ins_costo, ins.ins_fecha, ins.ins_estado,
            p.per_nombres, p.per_ape_paterno, p.per_ape_materno,
            COALESCE(ce.ce_nombre, \'\') AS ce_nombre
        FROM INSCRIPCION ins
        LEFT JOIN PERSONA p ON p.per_id = ins.per_id
        LEFT JOIN CURSO_EVENTO ce ON ce.ce_id = ins.ce_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY ins.ins_id DESC');
    }

    /** @return array<int,array<string,mixed>> Personas disponibles para el <select> del formulario. */
    public function listarPersonas(): array
    {
        return $this->consultar('
            SELECT per_id, per_nombres, per_ape_paterno, per_ape_materno
            FROM PERSONA
            ORDER BY per_ape_paterno ASC, per_ape_materno ASC, per_nombres ASC
        ');
    }

    /** @return array<int,array<string,mixed>> Cursos/eventos disponibles para el <select> del formulario. */
    public function listarCursos(): array
    {
        return $this->consultar('SELECT ce_id, ce_nombre FROM CURSO_EVENTO ORDER BY ce_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ins_id FROM INSCRIPCION WHERE ins_id = ? LIMIT 1', [$id]);
    }

    public function crear(int $perId, int $ceId, float $costo, string $fecha, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO INSCRIPCION (per_id, ce_id, ins_costo, ins_fecha, ins_estado) VALUES (?, ?, ?, ?, ?)',
            [$perId, $ceId, $costo, $fecha, $estado]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, int $perId, int $ceId, float $costo, string $fecha, string $estado): void
    {
        $this->ejecutar(
            'UPDATE INSCRIPCION SET per_id = ?, ce_id = ?, ins_costo = ?, ins_fecha = ?, ins_estado = ? WHERE ins_id = ?',
            [$perId, $ceId, $costo, $fecha, $estado, $id]
        );
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM INSCRIPCION WHERE ins_id = ?', [$id])->rowCount();
    }
}
