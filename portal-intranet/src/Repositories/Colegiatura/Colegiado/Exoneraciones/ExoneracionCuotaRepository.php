<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Exoneraciones;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de EXONERACION_CUOTA (Reglamento, Título VIII, Art. 76 a 79) y a lo que se verifica del colegiado. */
final class ExoneracionCuotaRepository extends BaseRepository
{
    private const COLUMNAS = '
        e.exo_id, e.col_id, e.exo_causal, e.exo_detalle, e.exo_ausencia_desde, e.exo_ausencia_hasta,
        e.exo_solicitante, e.exo_repr_nombre, e.exo_repr_documento, e.exo_medio,
        e.exo_doc_sustento, e.exo_doc_no_adeudo, e.exo_doc_tasa, e.exo_doc_aporte,
        e.exo_tasa_recibo, e.exo_aporte_recibo, e.exo_resolucion_nro, e.exo_resolucion_fecha,
        e.exo_fecha_inicio, e.exo_fecha_publicacion, e.exo_estado, e.exo_motivo_rechazo,
        e.exo_motivo_revocacion, e.exo_fecha_solicitud, e.exo_fecha_otorgamiento, e.exo_fecha_revocacion,
        p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_nro_dociden,
        c.col_nro_registro_cpp, td.tipo_dociden_abreviatura
    ';

    private const DESDE = '
        FROM exoneracion_cuota e
        INNER JOIN COLEGIADO c ON c.col_id = e.col_id
        INNER JOIN PERSONA p ON p.per_id = c.per_id
        LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ' . self::COLUMNAS . self::DESDE . ' ORDER BY e.exo_id DESC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ' . self::COLUMNAS . self::DESDE . ' WHERE e.exo_id = ? LIMIT 1', [$id]);
    }

    /** @param array<string,mixed> $d */
    public function crear(array $d): int
    {
        $this->ejecutar('
            INSERT INTO exoneracion_cuota (
                col_id, exo_causal, exo_detalle, exo_ausencia_desde, exo_ausencia_hasta, exo_solicitante,
                exo_repr_nombre, exo_repr_documento, exo_medio, exo_doc_sustento, exo_doc_no_adeudo, exo_doc_tasa,
                exo_doc_aporte, exo_tasa_recibo, exo_aporte_recibo, exo_resolucion_nro, exo_resolucion_fecha,
                exo_fecha_inicio, exo_estado, exo_fecha_solicitud, usu_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'Solicitada\', ?, ?)
        ', [
            $d['col_id'], $d['exo_causal'], $d['exo_detalle'], $d['exo_ausencia_desde'], $d['exo_ausencia_hasta'],
            $d['exo_solicitante'], $d['exo_repr_nombre'], $d['exo_repr_documento'], $d['exo_medio'],
            $d['exo_doc_sustento'], $d['exo_doc_no_adeudo'], $d['exo_doc_tasa'], $d['exo_doc_aporte'],
            $d['exo_tasa_recibo'], $d['exo_aporte_recibo'], $d['exo_resolucion_nro'], $d['exo_resolucion_fecha'],
            $d['exo_fecha_inicio'], $d['exo_fecha_solicitud'], $d['usu_id'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public function actualizar(int $id, array $d): void
    {
        $this->ejecutar('
            UPDATE exoneracion_cuota SET
                col_id = ?, exo_causal = ?, exo_detalle = ?, exo_ausencia_desde = ?, exo_ausencia_hasta = ?,
                exo_solicitante = ?, exo_repr_nombre = ?, exo_repr_documento = ?, exo_medio = ?,
                exo_doc_sustento = ?, exo_doc_no_adeudo = ?, exo_doc_tasa = ?, exo_doc_aporte = ?,
                exo_tasa_recibo = ?, exo_aporte_recibo = ?, exo_resolucion_nro = ?, exo_resolucion_fecha = ?,
                exo_fecha_inicio = ?
            WHERE exo_id = ?
        ', [
            $d['col_id'], $d['exo_causal'], $d['exo_detalle'], $d['exo_ausencia_desde'], $d['exo_ausencia_hasta'],
            $d['exo_solicitante'], $d['exo_repr_nombre'], $d['exo_repr_documento'], $d['exo_medio'],
            $d['exo_doc_sustento'], $d['exo_doc_no_adeudo'], $d['exo_doc_tasa'], $d['exo_doc_aporte'],
            $d['exo_tasa_recibo'], $d['exo_aporte_recibo'], $d['exo_resolucion_nro'], $d['exo_resolucion_fecha'],
            $d['exo_fecha_inicio'], $id,
        ]);
    }

    public function otorgar(int $id, string $fecha): void
    {
        $this->ejecutar('UPDATE exoneracion_cuota SET exo_estado = \'Otorgada\', exo_fecha_otorgamiento = ? WHERE exo_id = ?', [$fecha, $id]);
    }

    public function rechazar(int $id, string $motivo): void
    {
        $this->ejecutar('UPDATE exoneracion_cuota SET exo_estado = \'Rechazada\', exo_motivo_rechazo = ? WHERE exo_id = ?', [$motivo, $id]);
    }

    public function revocar(int $id, string $motivo, string $fecha): void
    {
        $this->ejecutar(
            'UPDATE exoneracion_cuota SET exo_estado = \'Revocada\', exo_motivo_revocacion = ?, exo_fecha_revocacion = ? WHERE exo_id = ?',
            [$motivo, $fecha, $id]
        );
    }

    public function registrarPublicacion(int $id, string $fecha): void
    {
        $this->ejecutar('UPDATE exoneracion_cuota SET exo_fecha_publicacion = ? WHERE exo_id = ?', [$fecha, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM exoneracion_cuota WHERE exo_id = ?', [$id]);
    }

    // ------------------------------------------------------------------ colegiado

    /** @return array<string,mixed>|null */
    public function buscarColegiado(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT c.col_id, c.cat_id, c.col_nro_registro_cpp, eh.esthab_abreviatura, eh.esthab_nombre
            FROM COLEGIADO c
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /**
     * Colegiados que pueden pedir exoneración: se excluyen los honorarios (no cotizan, Art. 15), los vitalicios
     * (ya exonerados de la cuota mensual, Art. 17 y 44) y los trasladados.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarColegiadosElegibles(): array
    {
        return $this->consultar('
            SELECT c.col_id, c.col_nro_registro_cpp, p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE COALESCE(c.cat_id, 0) NOT IN (3, 4)
              AND (eh.esthab_abreviatura IS NULL OR eh.esthab_abreviatura NOT IN (\'TRL\', \'RET\'))
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ');
    }

    /** Solicitud en curso u otorgada del colegiado, distinta de $excluirId. */
    public function existeExoneracionActiva(int $colId, int $excluirId = 0): bool
    {
        return $this->consultarUna(
            'SELECT exo_id FROM exoneracion_cuota WHERE col_id = ? AND exo_estado IN (\'Solicitada\', \'Otorgada\') AND exo_id <> ? LIMIT 1',
            [$colId, $excluirId]
        ) !== null;
    }

    /**
     * Deudas exigibles con saldo pendiente (Art. 78.b: constancia de no adeudos): de cualquier concepto, ya vencidas o sin fecha
     * de vencimiento. La cuota del mes corriente que aún no vence, o una ya generada para un mes futuro, no es un adeudo.
     */
    public function contarDeudasPendientes(int $colId): int
    {
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total
               FROM DEUDA d
               INNER JOIN COLEGIADO c ON c.per_id = d.per_id
              WHERE c.col_id = ? AND d.deu_saldo > 0
                AND (d.deu_fecha_vencimiento IS NULL OR d.deu_fecha_vencimiento < CURDATE())',
            [$colId]
        );

        return (int) ($fila['total'] ?? 0);
    }
}
