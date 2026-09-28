<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Maestro/detalle (colegiado -> su información laboral). Migrado desde api/gestion_colegiado/informaciones_laborales.php. */
final class InformacionLaboralRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> Colegiados con conteo de información laboral. */
    public function listarColegiadosConTotal(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(il.il_id) AS total_informacion_laboral
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN INFORMACION_LABORAL il ON c.col_id = il.col_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        return $this->consultar('
            SELECT
                il.il_id, il.col_id, il.cl_id, cl.cl_nombre,
                il.il_ruc, il.il_fecha_inicio, il.il_fecha_fin, il.il_cargo,
                il.ubigeo_id, il.il_telefono, il.il_correo_corporativo, il.il_centro_laboral_actual,
                u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
            FROM INFORMACION_LABORAL il
            LEFT JOIN UBIGEO u ON u.ubigeo_id = il.ubigeo_id
            LEFT JOIN CENTRO_LABORAL cl ON cl.cl_id = il.cl_id
            WHERE il.col_id = ?
            ORDER BY il.il_id DESC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarUbigeos(): array
    {
        return $this->consultar('SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC');
    }

    /** Sin filtrar por estado: un registro existente puede apuntar a un centro ya desactivado. @return array<int,array<string,mixed>> */
    public function listarCentrosLaborales(): array
    {
        return $this->consultar('SELECT cl_id, cl_nombre, cl_ruc FROM CENTRO_LABORAL ORDER BY cl_nombre ASC');
    }

    public function existeColegiado(int $colId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]) !== null;
    }

    public function existeCentroLaboral(int $clId): bool
    {
        return $this->consultarUna('SELECT cl_id FROM CENTRO_LABORAL WHERE cl_id = ? LIMIT 1', [$clId]) !== null;
    }

    public function existeUbigeo(string $ubigeoId): bool
    {
        return $this->consultarUna('SELECT ubigeo_id FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1', [$ubigeoId]) !== null;
    }

    public function existeRegistro(int $ilId): bool
    {
        return $this->consultarUna('SELECT il_id FROM INFORMACION_LABORAL WHERE il_id = ? LIMIT 1', [$ilId]) !== null;
    }

    /** @return array<string,mixed>|null */
    public function buscarConCentroLaboral(int $ilId): ?array
    {
        return $this->consultarUna('
            SELECT il.il_id, cl.cl_nombre
            FROM INFORMACION_LABORAL il
            LEFT JOIN CENTRO_LABORAL cl ON cl.cl_id = il.cl_id
            WHERE il.il_id = ?
            LIMIT 1
        ', [$ilId]);
    }

    public function desmarcarActualDelColegiado(int $colId, ?int $exceptoIlId = null): void
    {
        if ($exceptoIlId !== null) {
            $this->ejecutar('UPDATE INFORMACION_LABORAL SET il_centro_laboral_actual = 0 WHERE col_id = ? AND il_id <> ?', [$colId, $exceptoIlId]);

            return;
        }

        $this->ejecutar('UPDATE INFORMACION_LABORAL SET il_centro_laboral_actual = 0 WHERE col_id = ?', [$colId]);
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): int
    {
        $this->ejecutar('
            INSERT INTO INFORMACION_LABORAL (
                col_id, cl_id, il_ruc, il_fecha_inicio, il_fecha_fin, il_cargo,
                ubigeo_id, il_telefono, il_correo_corporativo, il_centro_laboral_actual
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [
            $datos['col_id'], $datos['cl_id'], $datos['ruc'], $datos['fecha_inicio'], $datos['fecha_fin'],
            $datos['cargo'], $datos['ubigeo_id'], $datos['telefono'], $datos['correo'], $datos['es_actual'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(int $ilId, array $datos): void
    {
        $this->ejecutar('
            UPDATE INFORMACION_LABORAL
            SET col_id = ?, cl_id = ?, il_ruc = ?, il_fecha_inicio = ?, il_fecha_fin = ?, il_cargo = ?,
                ubigeo_id = ?, il_telefono = ?, il_correo_corporativo = ?, il_centro_laboral_actual = ?
            WHERE il_id = ?
        ', [
            $datos['col_id'], $datos['cl_id'], $datos['ruc'], $datos['fecha_inicio'], $datos['fecha_fin'],
            $datos['cargo'], $datos['ubigeo_id'], $datos['telefono'], $datos['correo'], $datos['es_actual'],
            $ilId,
        ]);
    }

    public function eliminar(int $ilId): int
    {
        return $this->ejecutar('DELETE FROM INFORMACION_LABORAL WHERE il_id = ?', [$ilId])->rowCount();
    }
}
