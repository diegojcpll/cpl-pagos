<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * El "expediente" es TRAMITE_COLEGIATURA (no existe ninguna tabla EXPEDIENTE
 * aparte); las etapas procesales viven en tramite_colegiatura_etapa.
 * Migrado desde api/gestion_colegiado/trazabilidad_expedientes.php.
 */
final class TrazabilidadExpedienteRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listarExpedientes(): array
    {
        return $this->consultar("
            SELECT
                tc.tc_id AS id,
                TRIM(CONCAT(tc.per_ape_paterno, ' ', tc.per_ape_materno, ', ', tc.per_nombres)) AS postulante,
                CONCAT('CPL-', COALESCE(YEAR(t.tra_fecha_creacion), YEAR(CURRENT_DATE)), '-', LPAD(tc.tc_id, 4, '0')) AS nro_expediente,
                DATE_FORMAT(t.tra_fecha_creacion, '%d/%m/%Y') AS fecha_ingreso_format,
                COALESCE(t.tra_estado, 'Pendiente') AS estado,
                CASE WHEN t.tra_fecha_creacion IS NOT NULL THEN DATEDIFF(CURRENT_DATE, t.tra_fecha_creacion) ELSE NULL END AS dias_tramite
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN tramite t ON t.tra_id = tc.tra_id
            ORDER BY t.tra_fecha_creacion DESC, tc.tc_id DESC
        ");
    }

    /** @return array<int,array<string,mixed>> Historial cronológico inverso de etapas procesales. */
    public function listarTrazabilidad(int $tcId): array
    {
        return $this->consultar("
            SELECT
                tce_etapa AS etapa,
                DATE_FORMAT(tce_fecha_hora, '%d/%m/%Y %H:%i') AS fecha_hora,
                tce_responsable AS responsable,
                tce_accion AS accion_realizado,
                tce_estado_etapa AS estado_etapa,
                COALESCE(tce_documento, '') AS documento,
                COALESCE(tce_archivo_url, '') AS archivo_url
            FROM tramite_colegiatura_etapa
            WHERE tc_id = ?
            ORDER BY tce_fecha_hora DESC, tce_id DESC
        ", [$tcId]);
    }

    public function existeExpediente(int $tcId): bool
    {
        return $this->consultarUna('SELECT tc_id FROM TRAMITE_COLEGIATURA WHERE tc_id = ?', [$tcId]) !== null;
    }

    /** @param array<string,mixed> $datos */
    public function crearEtapa(array $datos): void
    {
        $this->ejecutar('
            INSERT INTO tramite_colegiatura_etapa
                (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_documento, tce_archivo_url, tce_fecha_hora, usu_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [
            $datos['tc_id'], $datos['tce_etapa'], $datos['tce_estado_etapa'], $datos['tce_responsable'],
            $datos['tce_accion'], $datos['tce_documento'], $datos['tce_archivo_url'], $datos['tce_fecha_hora'],
            $datos['usu_id'],
        ]);
    }
}
