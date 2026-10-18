<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Eventos;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de CURSO_EVENTO. Migrado desde api/curso_evento.php.
 *
 * Nota de alcance: la tabla en vivo tiene dos columnas que no vienen en
 * el esquema de referencia -- "ambiente_id" y "ce_conc_id" -- se dejan
 * fuera de este Repository por completo, igual que hacía el archivo
 * original.
 */
final class CursoEventoRepository extends BaseRepository
{
    private const SELECT = '
        SELECT
            ce.ce_id, ce.tce_id, ce.ce_nombre, ce.ce_descripcion,
            ce.ce_fecha_inicio, ce.ce_fecha_fin,
            ce.ce_costo_colegiado, ce.ce_costo_externo,
            ce.ce_horas, ce.ce_creditos, ce.ce_estado,
            COALESCE(tce.tce_nombre, \'\') AS tce_nombre,
            (SELECT COUNT(*) FROM INSCRIPCION ins WHERE ins.ce_id = ce.ce_id AND ins.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)) AS inscritos
        FROM CURSO_EVENTO ce
        LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        // Primero lo próximo o en curso (el más cercano arriba) y luego lo pasado, del último registrado al más antiguo.
        return $this->consultar(self::SELECT . ' ORDER BY (CASE WHEN COALESCE(ce.ce_fecha_fin, ce.ce_fecha_inicio) >= NOW() THEN 0 ELSE 1 END) ASC,
                      (CASE WHEN COALESCE(ce.ce_fecha_fin, ce.ce_fecha_inicio) >= NOW() THEN ce.ce_fecha_inicio END) ASC,
                      ce.ce_id DESC');
    }

    /** @return array<int,array<string,mixed>> Tipos disponibles para el <select> del formulario. */
    public function listarTipos(): array
    {
        return $this->consultar('SELECT tce_id, tce_nombre FROM TIPO_CURSO_EVENTO ORDER BY tce_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE ce.ce_id = ? LIMIT 1', [$id]);
    }

    public function crear(
        ?int $tceId,
        string $nombre,
        string $descripcion,
        ?string $fechaInicio,
        ?string $fechaFin,
        ?float $costoColegiado,
        ?float $costoExterno,
        ?int $horas,
        ?int $creditos,
        string $estado
    ): int {
        $this->ejecutar('
            INSERT INTO CURSO_EVENTO
                (tce_id, ce_nombre, ce_descripcion, ce_fecha_inicio, ce_fecha_fin,
                 ce_costo_colegiado, ce_costo_externo, ce_horas, ce_creditos, ce_estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado]);

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(
        int $id,
        ?int $tceId,
        string $nombre,
        string $descripcion,
        ?string $fechaInicio,
        ?string $fechaFin,
        ?float $costoColegiado,
        ?float $costoExterno,
        ?int $horas,
        ?int $creditos,
        string $estado
    ): void {
        $this->ejecutar('
            UPDATE CURSO_EVENTO SET
                tce_id = ?, ce_nombre = ?, ce_descripcion = ?,
                ce_fecha_inicio = ?, ce_fecha_fin = ?,
                ce_costo_colegiado = ?, ce_costo_externo = ?,
                ce_horas = ?, ce_creditos = ?, ce_estado = ?
            WHERE ce_id = ?
        ', [$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado, $id]);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE CURSO_EVENTO SET ce_estado = ? WHERE ce_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM CURSO_EVENTO WHERE ce_id = ?', [$id])->rowCount();
    }

    /**
     * INSCRIPCION.ce_id referencia esta tabla -- no aplica lo mismo a
     * CURSO_EVENTO_ARCHIVO, que tiene ON DELETE CASCADE en el esquema.
     */
    public function contarInscripcionesAsociadas(int $id): int
    {
        return $this->contarRelaciones('INSCRIPCION', 'ce_id', $id);
    }
}
