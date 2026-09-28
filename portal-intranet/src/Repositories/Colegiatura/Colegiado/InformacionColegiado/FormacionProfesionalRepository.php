<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Maestro/detalle (colegiado -> sus formaciones). Migrado desde api/gestion_colegiado/formaciones_profesionales.php. */
final class FormacionProfesionalRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> Colegiados con conteo de formaciones. */
    public function listarColegiadosConTotal(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(fp.fp_id) AS total_formaciones
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN FORMACION_PROFESIONAL fp ON c.col_id = fp.col_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        return $this->consultar('
            SELECT
                fp.fp_id, fp.col_id, fp.ceu_id, fp.ga_id,
                fp.fp_fecha_reg_titulo, fp.fp_especialidad,
                ceu.ceu_nombre, ga.ga_nombre
            FROM FORMACION_PROFESIONAL fp
            LEFT JOIN CENTRO_EST_UNIV ceu ON fp.ceu_id = ceu.ceu_id
            LEFT JOIN GRADO_ACADEMICO ga ON fp.ga_id = ga.ga_id
            WHERE fp.col_id = ?
            ORDER BY fp.fp_id DESC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCentros(): array
    {
        return $this->consultar('SELECT ceu_id, ceu_nombre FROM CENTRO_EST_UNIV WHERE ceu_estado = 1 ORDER BY ceu_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarGrados(): array
    {
        return $this->consultar('SELECT ga_id, ga_nombre FROM GRADO_ACADEMICO WHERE ga_estado = 1 ORDER BY ga_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $fpId): ?array
    {
        return $this->consultarUna('
            SELECT
                fp.fp_id, fp.col_id, fp.ceu_id, fp.ga_id,
                fp.fp_especialidad, fp.fp_fecha_reg_titulo,
                ceu.ceu_nombre, ga.ga_nombre
            FROM FORMACION_PROFESIONAL fp
            LEFT JOIN CENTRO_EST_UNIV ceu ON fp.ceu_id = ceu.ceu_id
            LEFT JOIN GRADO_ACADEMICO ga ON fp.ga_id = ga.ga_id
            WHERE fp.fp_id = ? LIMIT 1
        ', [$fpId]);
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): void
    {
        $this->ejecutar('
            INSERT INTO FORMACION_PROFESIONAL (col_id, ceu_id, ga_id, fp_especialidad, fp_fecha_reg_titulo)
            VALUES (?, ?, ?, ?, ?)
        ', [$datos['col_id'], $datos['ceu_id'], $datos['ga_id'], $datos['fp_especialidad'], $datos['fp_fecha_reg_titulo']]);
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(int $fpId, array $datos): void
    {
        $this->ejecutar('
            UPDATE FORMACION_PROFESIONAL
            SET ceu_id = ?, ga_id = ?, fp_especialidad = ?, fp_fecha_reg_titulo = ?
            WHERE fp_id = ?
        ', [$datos['ceu_id'], $datos['ga_id'], $datos['fp_especialidad'], $datos['fp_fecha_reg_titulo'], $fpId]);
    }

    /** fp_id no es referenciado por ninguna otra tabla (verificado contra information_schema). */
    public function eliminar(int $fpId): int
    {
        return $this->ejecutar('DELETE FROM FORMACION_PROFESIONAL WHERE fp_id = ?', [$fpId])->rowCount();
    }
}
