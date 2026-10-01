<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\MiembrosVitalicios;

use PortalIntranet\Repositories\BaseRepository;

/** Solicitudes de condición de Miembro Vitalicio (Art. 17 del Estatuto). Migrado desde api/gestion_colegiado/miembros_vitalicios.php. */
final class MiembroVitalicioRepository extends BaseRepository
{
    /** ID de la categoría "Vitalicio" -- se resuelve por nombre en vez de asumir un id fijo. */
    public function idCategoriaVitalicio(): ?int
    {
        $fila = $this->consultarUna("SELECT cat_id FROM CATEGORIA WHERE LOWER(cat_nombre) = 'vitalicio' LIMIT 1");

        return $fila !== null ? (int) $fila['cat_id'] : null;
    }

    /**
     * Solo colegiados que YA son Vitalicio, o que cumplen el requisito de
     * edad (Art. 17: 70 años) pero todavía no tienen la categoría.
     * @return array<int,array<string,mixed>>
     */
    public function listarElegibles(?int $catVitalicioId): array
    {
        $condiciones = ['TIMESTAMPDIFF(YEAR, p.per_fecha_nacimiento, CURDATE()) >= 70'];
        $params = [];

        if ($catVitalicioId !== null) {
            $condiciones[] = 'col.cat_id = ?';
            $params[] = $catVitalicioId;
        }

        $sql = '
            SELECT
                col.col_id, col.per_id, col.col_nro_registro_cpp, col.col_fecha_registro,
                col.cat_id, cat.cat_nombre, col.col_fecha_vitalicio, col.col_resolucion_vitalicio,
                col.col_documento_ruta, col.col_documento_nombre, col.col_estado_solicitud_vitalicio,
                col.col_observacion_vitalicio, col.col_aprobado_por,
                p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                p.per_email, p.per_telefono, p.per_celular, p.per_fecha_nacimiento,
                COALESCE(deuda_cuota.saldo, 0) AS deuda_cuota_ordinaria
            FROM COLEGIADO col
            LEFT JOIN PERSONA p ON p.per_id = col.per_id
            LEFT JOIN CATEGORIA cat ON cat.cat_id = col.cat_id
            LEFT JOIN (
                SELECT d.per_id, SUM(d.deu_saldo) AS saldo
                FROM DEUDA d
                INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
                WHERE cc.conc_codigo = \'COL-CUO-ORDI\'
                GROUP BY d.per_id
            ) deuda_cuota ON deuda_cuota.per_id = p.per_id
            WHERE (' . implode(' OR ', $condiciones) . ')
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ';

        return $this->consultar($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public function buscarColegiadoPorId(int $colId): ?array
    {
        return $this->consultarUna('SELECT col_id, per_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]);
    }

    public function saldoDeudaCuotaOrdinaria(int $perId): float
    {
        return (float) ($this->consultarUna("
            SELECT COALESCE(SUM(d.deu_saldo), 0) AS saldo
            FROM DEUDA d
            INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
            WHERE cc.conc_codigo = 'COL-CUO-ORDI' AND d.per_id = ?
        ", [$perId])['saldo'] ?? 0);
    }

    public function actualizarFechaNacimiento(int $perId, string $fecha): void
    {
        $this->ejecutar('UPDATE PERSONA SET per_fecha_nacimiento = ? WHERE per_id = ?', [$fecha, $perId]);
    }

    /** @param array<string,mixed> $datos */
    public function actualizarSolicitud(int $colId, array $datos, ?int $catVitalicioId): void
    {
        $sql = '
            UPDATE COLEGIADO
            SET
                col_documento_ruta = ?,
                col_documento_nombre = ?,
                col_estado_solicitud_vitalicio = ?,
                col_observacion_vitalicio = ?,
                col_resolucion_vitalicio = ?,
                col_aprobado_por = ?,
                col_fecha_vitalicio = ?
        ';
        $params = [
            $datos['col_documento_ruta'], $datos['col_documento_nombre'], $datos['decision'],
            $datos['observacion'], $datos['documento_aprobacion'], $datos['aprobado_por'], $datos['fecha_resolucion'],
        ];

        if ($datos['decision'] === 'aprobado') {
            $sql .= ', cat_id = ?';
            $params[] = $catVitalicioId;
        }

        $sql .= ' WHERE col_id = ?';
        $params[] = $colId;

        $this->ejecutar($sql, $params);
    }

    /**
     * @param array<int,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public function listarParaExportar(string $whereSql, array $params): array
    {
        $sql = '
            SELECT
                p.per_nro_dociden, p.per_nombres, p.per_ape_paterno, p.per_ape_materno,
                cat.cat_nombre, p.per_fecha_nacimiento, p.per_email, p.per_celular,
                col.col_estado_solicitud_vitalicio, col.col_aprobado_por,
                col.col_fecha_vitalicio, col.col_resolucion_vitalicio
            FROM COLEGIADO col
            LEFT JOIN PERSONA p ON p.per_id = col.per_id
            LEFT JOIN CATEGORIA cat ON cat.cat_id = col.cat_id
            WHERE ' . $whereSql . '
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ';

        return $this->consultar($sql, $params);
    }
}
