<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Renuncias;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de RENUNCIA_ORDEN (Estatuto Art. 24.a y 88.d) y a lo que se informa del colegiado que renuncia. */
final class RenunciaOrdenRepository extends BaseRepository
{
    private const COLUMNAS = '
        r.ren_id, r.col_id, r.ren_motivo, r.ren_medio, r.ren_doc_carta, r.ren_carne_devuelto,
        r.ren_resolucion_nro, r.ren_resolucion_fecha, r.ren_estado, r.ren_motivo_rechazo,
        r.ren_fecha_solicitud, r.ren_fecha_retiro,
        p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_nro_dociden,
        c.col_nro_registro_cpp, td.tipo_dociden_abreviatura
    ';

    private const DESDE = '
        FROM renuncia_orden r
        INNER JOIN COLEGIADO c ON c.col_id = r.col_id
        INNER JOIN PERSONA p ON p.per_id = c.per_id
        LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ' . self::COLUMNAS . self::DESDE . ' ORDER BY r.ren_id DESC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ' . self::COLUMNAS . self::DESDE . ' WHERE r.ren_id = ? LIMIT 1', [$id]);
    }

    /** @param array<string,mixed> $d */
    public function crear(array $d): int
    {
        $this->ejecutar('
            INSERT INTO renuncia_orden (
                col_id, ren_motivo, ren_medio, ren_doc_carta, ren_carne_devuelto, ren_resolucion_nro,
                ren_resolucion_fecha, ren_estado, ren_fecha_solicitud, usu_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, \'Solicitada\', ?, ?)
        ', [
            $d['col_id'], $d['ren_motivo'], $d['ren_medio'], $d['ren_doc_carta'], $d['ren_carne_devuelto'],
            $d['ren_resolucion_nro'], $d['ren_resolucion_fecha'], $d['ren_fecha_solicitud'], $d['usu_id'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public function actualizar(int $id, array $d): void
    {
        $this->ejecutar('
            UPDATE renuncia_orden SET
                col_id = ?, ren_motivo = ?, ren_medio = ?, ren_doc_carta = ?, ren_carne_devuelto = ?,
                ren_resolucion_nro = ?, ren_resolucion_fecha = ?
            WHERE ren_id = ?
        ', [
            $d['col_id'], $d['ren_motivo'], $d['ren_medio'], $d['ren_doc_carta'], $d['ren_carne_devuelto'],
            $d['ren_resolucion_nro'], $d['ren_resolucion_fecha'], $id,
        ]);
    }

    public function aceptar(int $id, string $fecha, ?int $estadoAnterior): void
    {
        $this->ejecutar(
            'UPDATE renuncia_orden SET ren_estado = \'Aceptada\', ren_fecha_retiro = ?, ren_estado_anterior = ? WHERE ren_id = ?',
            [$fecha, $estadoAnterior, $id]
        );
    }

    public function rechazar(int $id, string $motivo): void
    {
        $this->ejecutar('UPDATE renuncia_orden SET ren_estado = \'Rechazada\', ren_motivo_rechazo = ? WHERE ren_id = ?', [$motivo, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM renuncia_orden WHERE ren_id = ?', [$id]);
    }

    // ------------------------------------------------------------------ colegiado

    /** @return array<string,mixed>|null */
    public function buscarColegiado(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT c.col_id, c.cat_id, c.esthab_id, eh.esthab_abreviatura, eh.esthab_nombre
            FROM COLEGIADO c
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /**
     * Colegiados que pueden renunciar: se excluyen los honorarios (no tienen registro, Art. 15) y quienes ya
     * no figuran (trasladados, retirados o expulsados).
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
            WHERE COALESCE(c.cat_id, 0) <> 3
              AND (eh.esthab_abreviatura IS NULL OR eh.esthab_abreviatura NOT IN (\'TRL\', \'RET\', \'EXP\'))
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ');
    }

    public function existeRenunciaEnCurso(int $colId, int $excluirId = 0): bool
    {
        return $this->consultarUna(
            'SELECT ren_id FROM renuncia_orden WHERE col_id = ? AND ren_estado = \'Solicitada\' AND ren_id <> ? LIMIT 1',
            [$colId, $excluirId]
        ) !== null;
    }

    public function idEstadoHabilitacionPorAbreviatura(string $abreviatura): ?int
    {
        $fila = $this->consultarUna('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = ? LIMIT 1', [$abreviatura]);

        return $fila !== null ? (int) $fila['esthab_id'] : null;
    }

    public function actualizarEstadoColegiado(int $colId, int $esthabId): void
    {
        \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::cambiar($this->getConnection(), $colId, $esthabId, 'Renuncia aceptada');
    }

    // ------------------------------------------------------------------ información previa a aceptar

    /** Deudas con saldo pendiente (se informa; la renuncia no se condiciona a ello). */
    public function contarDeudasPendientes(int $colId): int
    {
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total FROM DEUDA d INNER JOIN COLEGIADO c ON c.per_id = d.per_id WHERE c.col_id = ? AND d.deu_saldo > 0',
            [$colId]
        );

        return (int) ($fila['total'] ?? 0);
    }

    public function contarSancionesVigentes(int $colId): int
    {
        $fila = $this->consultarUna('SELECT COUNT(*) AS total FROM SANCION WHERE col_id = ? AND sanc_estado = 1', [$colId]);

        return (int) ($fila['total'] ?? 0);
    }

    /** Cargos que el colegiado ocupa hoy en un Consejo Directivo (el cargo se vaca aparte, Estatuto Art. 90 y 92). */
    public function contarCargosDirectivosVigentes(int $colId): int
    {
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total
               FROM consejo_directivo cd
               INNER JOIN periodo pe ON pe.perio_id = cd.perio_id
              WHERE cd.col_id = ? AND CURDATE() BETWEEN pe.perio_fecha_inicio AND pe.perio_fecha_final',
            [$colId]
        );

        return (int) ($fila['total'] ?? 0);
    }
}
