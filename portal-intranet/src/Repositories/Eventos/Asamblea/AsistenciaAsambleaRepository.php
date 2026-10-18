<?php
/**
 * PROPOSITO: Único lugar con SQL de asistencia_asamblea (padrón) y de la
 * generación de multas (DEUDA) al cerrar una asamblea.
 */
declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Asamblea;

use PDO;
use PortalIntranet\Repositories\BaseRepository;

final class AsistenciaAsambleaRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> asambleas para el selector */
    public function asambleasParaSelector(array $tipos = ['O', 'E']): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT a.asam_id, a.asam_titulo, a.asam_numero, a.asam_tipo, a.asam_fecha,
                    a.asam_monto_multa, a.asam_estado_registro, a.asam_multas_generadas,
                    (SELECT COUNT(*) FROM asistencia_asamblea x WHERE x.asam_id = a.asam_id) AS padron_total
             FROM asamblea a
             WHERE a.asam_tipo IN (' . implode(',', array_fill(0, count($tipos), '?')) . ')
             ORDER BY a.asam_fecha DESC, a.asam_id DESC'
        );
        $stmt->execute($tipos);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function asamblea(int $asamId, bool $bloquear = false): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM asamblea WHERE asam_id = ?' . ($bloquear ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$asamId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    /**
     * @param array{q?:string,condicion?:?string,multa?:?int} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function padron(int $asamId, array $filtros): array
    {
        $where = ['aa.asam_id = ?'];
        $params = [$asamId];

        if (($filtros['q'] ?? '') !== '') {
            $q = '%' . addcslashes($filtros['q'], '%_\\') . '%';
            $where[] = "(CONCAT(COALESCE(p.per_ape_paterno,''),' ',COALESCE(p.per_ape_materno,''),' ',COALESCE(p.per_nombres,'')) LIKE ?
                         OR c.col_nro_registro_cpp LIKE ? OR p.per_nro_dociden LIKE ?)";
            array_push($params, $q, $q, $q);
        }

        if (($filtros['condicion'] ?? null) !== null) {
            $where[] = 'aa.asis_condicion = ?';
            $params[] = $filtros['condicion'];
        }

        if (($filtros['multa'] ?? null) !== null) {
            $where[] = 'aa.asis_genera_multa = ?';
            $params[] = (int) $filtros['multa'];
        }

        $stmt = $this->getConnection()->prepare(
            "SELECT aa.asis_id, aa.asam_id, aa.col_id, aa.asis_condicion, aa.asis_hora_registro,
                    aa.asis_justificacion, aa.asis_genera_multa, aa.deu_id, aa.tra_id,
                    c.col_nro_registro_cpp,
                    p.per_nro_dociden,
                    CONCAT(TRIM(p.per_ape_paterno),' ',TRIM(p.per_ape_materno),' ',TRIM(p.per_nombres)) AS apellidos_nombres,
                    COALESCE(e.esthab_nombre, '') AS estado_habilitacion,
                    t.tra_apellidos_nombres AS registrado_por,
                    d.deu_monto_original, d.deu_saldo, d.deu_estado_deudor
             FROM asistencia_asamblea aa
             INNER JOIN COLEGIADO c ON c.col_id = aa.col_id
             INNER JOIN PERSONA   p ON p.per_id = c.per_id
             LEFT  JOIN ESTADO_HABILITACION e ON e.esthab_id = c.esthab_id
             LEFT  JOIN TRABAJADOR t ON t.tra_id = aa.tra_id
             LEFT  JOIN DEUDA d ON d.deu_id = aa.deu_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY apellidos_nombres ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed> conteos y montos del padrón completo de la asamblea */
    public function resumen(int $asamId): array
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(aa.asis_condicion='A'),0)  AS asistieron,
                    COALESCE(SUM(aa.asis_condicion='F'),0)  AS faltaron,
                    COALESCE(SUM(aa.asis_condicion='J'),0)  AS justificados,
                    COALESCE(SUM(aa.asis_condicion='T'),0)  AS tardanzas,
                    COALESCE(SUM(aa.asis_condicion='TJ'),0) AS tardanzas_justificadas,
                    COALESCE(SUM(aa.asis_condicion='F' AND aa.asis_genera_multa=0),0) AS faltas_no_multadas,
                    COALESCE(SUM(aa.asis_condicion='T' AND aa.asis_genera_multa=0),0) AS tardanzas_no_multadas,
                    COALESCE(SUM(aa.asis_genera_multa=1),0) AS multados,
                    COALESCE(SUM(aa.asis_genera_multa=1 AND d.deu_estado_deudor=0),0) AS multas_pagadas,
                    COALESCE(SUM(CASE WHEN aa.asis_genera_multa=1 THEN d.deu_monto_original ELSE 0 END),0) AS multa_generada
             FROM asistencia_asamblea aa
             LEFT JOIN DEUDA d ON d.deu_id = aa.deu_id
             WHERE aa.asam_id = ?"
        );
        $stmt->execute([$asamId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Quiénes conforman la asamblea departamental (Estatuto Art. 56.a): los directivos del Consejo Directivo y los
     * miembros ordinarios hábiles. Se incluyen los vitalicios (habilitados, Art. 12) y se excluyen los honorarios
     * (sin derecho a participar, Art. 15 y 54) y a quienes ya no figuran en el registro (trasladados, retirados,
     * expulsados). Es la lista de col_id; el parámetro es el id de la asamblea (para saber qué directivos estaban
     * vigentes en su fecha).
     */
    private const PADRON_ELEGIBLES = "
        SELECT c.col_id
          FROM COLEGIADO c
          LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
         WHERE COALESCE(c.cat_id, 0) <> 3
           AND (eh.esthab_abreviatura IS NULL OR eh.esthab_abreviatura NOT IN ('TRL', 'RET', 'EXP'))
           AND (
                (COALESCE(c.cat_id, 0) IN (1, 4) AND eh.esthab_abreviatura = 'HAB')
                OR EXISTS (
                    SELECT 1
                      FROM consejo_directivo cd
                      INNER JOIN periodo pe ON pe.perio_id = cd.perio_id
                     WHERE cd.col_id = c.col_id
                       AND DATE((SELECT a.asam_fecha FROM asamblea a WHERE a.asam_id = ?))
                           BETWEEN DATE(pe.perio_fecha_inicio) AND DATE(pe.perio_fecha_final)
                )
           )";

    /** Agrega al padrón a los miembros que conforman la asamblea como Falta (los que ya estaban se respetan). */
    /**
     * Ceremonias oficiales (Reglamento Art. 22 y 23): participan todos los miembros activos, es decir, todos los
     * colegiados hábiles (cualquier categoría). Trasladados, retirados, suspendidos, licenciados, etc. no.
     */
    private const PADRON_CEREMONIA = "
        SELECT c.col_id
          FROM COLEGIADO c
          INNER JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
         WHERE eh.esthab_abreviatura = 'HAB'
    ";

    /** @return array{0:string,1:array<int,int>} consulta de elegibles y sus parámetros */
    private function elegibles(int $asamId, bool $ceremonia): array
    {
        return $ceremonia ? [self::PADRON_CEREMONIA, []] : [self::PADRON_ELEGIBLES, [$asamId]];
    }

    public function generarPadron(int $asamId, bool $ceremonia = false): int
    {
        [$consulta, $extra] = $this->elegibles($asamId, $ceremonia);
        $stmt = $this->getConnection()->prepare(
            "INSERT IGNORE INTO asistencia_asamblea (asam_id, col_id, asis_condicion)
             SELECT ?, e.col_id, 'F' FROM (" . $consulta . ') e'
        );
        $stmt->execute([$asamId, ...$extra]);

        return $stmt->rowCount();
    }

    /**
     * Quita del padrón a quienes no conforman la asamblea (por ejemplo, padrones generados antes de esta regla con
     * todos los colegiados): solo si siguen en Falta, sin multa ni deuda.
     */
    public function depurarPadron(int $asamId, bool $ceremonia = false): int
    {
        [$consulta, $extra] = $this->elegibles($asamId, $ceremonia);
        $stmt = $this->getConnection()->prepare(
            "DELETE FROM asistencia_asamblea
              WHERE asam_id = ? AND asis_condicion = 'F' AND asis_genera_multa = 0 AND deu_id IS NULL
                AND col_id NOT IN (SELECT e.col_id FROM (" . $consulta . ') e)'
        );
        $stmt->execute([$asamId, ...$extra]);

        return $stmt->rowCount();
    }

    /**
     * Fila del padrón junto con el estado de su asamblea y de su deuda.
     *
     * @return array<string,mixed>|null
     */
    public function fila(int $asisId, bool $bloquear = false): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT aa.asis_id, aa.asam_id, aa.asis_condicion, aa.asis_genera_multa, aa.deu_id,
                    a.asam_multas_generadas, a.asam_estado_registro, a.asam_hora_inicio, a.asam_tipo,
                    d.deu_estado_deudor
             FROM asistencia_asamblea aa
             INNER JOIN asamblea a ON a.asam_id = aa.asam_id
             LEFT JOIN DEUDA d ON d.deu_id = aa.deu_id
             WHERE aa.asis_id = ?' . ($bloquear ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$asisId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function actualizarCondicion(int $asisId, string $condicion, ?string $justificacion, ?int $traId, bool $reiniciarHora): void
    {
        $this->getConnection()->prepare(
            'UPDATE asistencia_asamblea
             SET asis_condicion = ?, asis_justificacion = ?, tra_id = ?,
                 asis_hora_registro = ' . ($reiniciarHora ? 'NOW()' : 'COALESCE(asis_hora_registro, NOW())') . '
             WHERE asis_id = ? AND asis_genera_multa = 0'
        )->execute([$condicion, $justificacion, $traId, $asisId]);
    }

    /**
     * "Marcar asistencia a todos": deja como Asistió a quienes no están
     * justificados ni multados. $ids limita a un subconjunto (filtro/selección).
     *
     * @param array<int,int> $ids
     */
    public function marcarTodosAsistio(int $asamId, ?int $traId, array $ids): int
    {
        $sql = "UPDATE asistencia_asamblea
                SET asis_condicion = 'A', asis_hora_registro = NOW(), tra_id = ?
                WHERE asam_id = ? AND asis_condicion NOT IN ('J','TJ') AND asis_genera_multa = 0";
        $params = [$traId, $asamId];
        $this->limitarA($sql, $params, $ids);

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /** @param array<int,int> $ids */
    public function reiniciarAFalta(int $asamId, array $ids): int
    {
        $sql = "UPDATE asistencia_asamblea
                SET asis_condicion = 'F', asis_hora_registro = NULL, asis_justificacion = NULL
                WHERE asam_id = ? AND asis_genera_multa = 0";
        $params = [$asamId];
        $this->limitarA($sql, $params, $ids);

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /** @return array<int,array<string,mixed>> filas F/T aún sin multa, con la persona a multar */
    public function pendientesDeMulta(int $asamId): array
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT aa.asis_id, aa.asis_condicion,
                    (SELECT c.per_id FROM COLEGIADO c WHERE c.col_id = aa.col_id) AS per_id
             FROM asistencia_asamblea aa
             WHERE aa.asam_id = ? AND aa.asis_condicion IN ('F','T') AND aa.asis_genera_multa = 0
             FOR UPDATE"
        );
        $stmt->execute([$asamId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Crea la DEUDA (multa) y devuelve su id. */
    public function crearDeuda(int $perId, int $concId, string $descripcion, float $monto, string $fechaAsamblea, int $diasVencimiento): int
    {
        $pdo = $this->getConnection();
        $pdo->prepare(
            'INSERT INTO DEUDA
                (per_id, conc_id, deu_descripcion, deu_monto_original, deu_saldo,
                 deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor)
             VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(?, INTERVAL ? DAY), 1)'
        )->execute([$perId, $concId, $descripcion, $monto, $monto, $fechaAsamblea, $diasVencimiento]);

        return (int) $pdo->lastInsertId();
    }

    public function vincularDeuda(int $asisId, int $deuId): void
    {
        $this->getConnection()->prepare(
            'UPDATE asistencia_asamblea SET asis_genera_multa = 1, deu_id = ? WHERE asis_id = ?'
        )->execute([$deuId, $asisId]);
    }

    public function marcarAsambleaCerrada(int $asamId): void
    {
        $this->getConnection()->prepare(
            "UPDATE asamblea SET asam_estado_registro = 'R', asam_multas_generadas = 1 WHERE asam_id = ?"
        )->execute([$asamId]);
    }

    /** Aprobar = multa saldada; rechazar = vuelve a pendiente. */
    public function actualizarPagoDeuda(int $deuId, bool $pagada): void
    {
        $sql = $pagada
            ? 'UPDATE DEUDA SET deu_saldo = 0, deu_estado_deudor = 0 WHERE deu_id = ?'
            : 'UPDATE DEUDA SET deu_saldo = deu_monto_original, deu_estado_deudor = 1 WHERE deu_id = ?';
        $this->getConnection()->prepare($sql)->execute([$deuId]);
    }

    /** Quita una fila del padrón solo si aún no generó multa. */
    public function eliminarFila(int $asisId): bool
    {
        $stmt = $this->getConnection()->prepare(
            'DELETE FROM asistencia_asamblea WHERE asis_id = ? AND asis_genera_multa = 0'
        );
        $stmt->execute([$asisId]);

        return $stmt->rowCount() > 0;
    }

    /** TRABAJADOR del usuario logueado (por Nº de documento) o null si no lo es. */
    public function trabajadorDeUsuario(int $usuId): ?int
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT t.tra_id
             FROM usuario u
             INNER JOIN PERSONA p ON p.per_id = u.per_id
             INNER JOIN TRABAJADOR t ON t.tra_nro_dociden = p.per_nro_dociden
             WHERE u.usu_id = ? AND t.tra_estado = 1
             LIMIT 1'
        );
        $stmt->execute([$usuId]);
        $tra = $stmt->fetchColumn();

        return $tra === false ? null : (int) $tra;
    }

    /**
     * Restringe un UPDATE/DELETE a un subconjunto de asis_id.
     *
     * @param array<int,mixed> $params
     * @param array<int,int>   $ids
     */
    private function limitarA(string &$sql, array &$params, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $sql .= ' AND asis_id IN (' . $this->marcadores($ids) . ')';
        array_push($params, ...$ids);
    }

    /** @param array<int,int> $ids */
    private function marcadores(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '?'));
    }
}
