<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Maestro/detalle (colegiado -> sus familiares). Migrado desde api/gestion_colegiado/familiares.php. */
final class FamiliarRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> Colegiados con conteo de familiares. */
    public function listarColegiadosConTotal(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(f.fam_id) AS total_familiares
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN FAMILIAR f ON c.col_id = f.col_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        return $this->consultar('
            SELECT
                f.fam_id, f.col_id, f.fam_apenom, f.tipo_dociden_id, f.fam_nro_dociden,
                f.vf_id, f.fam_telefono, f.fam_celular, f.ubigeo_id, f.fam_email, f.fam_estado,
                vf.vf_nombre,
                td.tipo_dociden_abreviatura,
                u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
            FROM FAMILIAR f
            LEFT JOIN VINCULO_FAMILIAR vf ON vf.vf_id = f.vf_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = f.tipo_dociden_id
            LEFT JOIN UBIGEO u ON u.ubigeo_id = f.ubigeo_id
            WHERE f.col_id = ?
            ORDER BY f.fam_id DESC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarVinculos(): array
    {
        return $this->consultar('SELECT vf_id, vf_nombre FROM VINCULO_FAMILIAR WHERE vf_estado = 1 ORDER BY vf_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarTiposDocumento(): array
    {
        return $this->consultar('SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1 ORDER BY tipo_dociden_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarUbigeos(): array
    {
        return $this->consultar('SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $famId): ?array
    {
        return $this->consultarUna('
            SELECT fam_id, col_id, fam_apenom, tipo_dociden_id, fam_nro_dociden,
                   vf_id, fam_telefono, fam_celular, ubigeo_id, fam_email, fam_estado
            FROM FAMILIAR WHERE fam_id = ? LIMIT 1
        ', [$famId]);
    }

    public function existeColegiado(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]) !== null;
    }

    public function vinculoValido(int $vfId): bool
    {
        return $this->consultarUna('SELECT vf_id FROM VINCULO_FAMILIAR WHERE vf_id = ? AND vf_estado = 1 LIMIT 1', [$vfId]) !== null;
    }

    public function tipoDocumentoValido(string $tipoDocidenId): bool
    {
        return $this->consultarUna('SELECT tipo_dociden_id FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_id = ? AND tipo_dociden_estado = 1 LIMIT 1', [$tipoDocidenId]) !== null;
    }

    public function ubigeoValido(string $ubigeoId): bool
    {
        return $this->consultarUna('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1', [$ubigeoId]) !== null;
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): void
    {
        $this->ejecutar('
            INSERT INTO FAMILIAR (col_id, fam_apenom, tipo_dociden_id, fam_nro_dociden, vf_id, fam_telefono, fam_celular, ubigeo_id, fam_email, fam_estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ', [
            $datos['col_id'], $datos['fam_apenom'], $datos['tipo_dociden_id'], $datos['fam_nro_dociden'],
            $datos['vf_id'], $datos['fam_telefono'], $datos['fam_celular'], $datos['ubigeo_id'], $datos['fam_email'],
        ]);
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(int $famId, array $datos): void
    {
        $this->ejecutar('
            UPDATE FAMILIAR
            SET col_id = ?, fam_apenom = ?, tipo_dociden_id = ?, fam_nro_dociden = ?,
                vf_id = ?, fam_telefono = ?, fam_celular = ?, ubigeo_id = ?, fam_email = ?
            WHERE fam_id = ?
        ', [
            $datos['col_id'], $datos['fam_apenom'], $datos['tipo_dociden_id'], $datos['fam_nro_dociden'],
            $datos['vf_id'], $datos['fam_telefono'], $datos['fam_celular'], $datos['ubigeo_id'], $datos['fam_email'],
            $famId,
        ]);
    }

    public function obtenerEstado(int $famId): ?int
    {
        $fila = $this->consultarUna('SELECT fam_estado FROM FAMILIAR WHERE fam_id = ? LIMIT 1', [$famId]);

        return $fila !== null ? (int) $fila['fam_estado'] : null;
    }

    public function actualizarEstado(int $famId, int $nuevoEstado): void
    {
        $this->ejecutar('UPDATE FAMILIAR SET fam_estado = ? WHERE fam_id = ?', [$nuevoEstado, $famId]);
    }

    /** fam_id no es referenciado por ninguna otra tabla del esquema -- puede eliminarse directamente. */
    public function eliminar(int $famId): void
    {
        $this->ejecutar('DELETE FROM FAMILIAR WHERE fam_id = ?', [$famId]);
    }
}
