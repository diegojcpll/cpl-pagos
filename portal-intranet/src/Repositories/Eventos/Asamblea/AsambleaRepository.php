<?php
/**
 * PROPOSITO: Único lugar con SQL de la tabla asamblea (Convocatoria).
 * Solo consultas parametrizadas; devuelve arrays/ids simples al Service.
 */
declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Asamblea;

use PDO;
use PortalIntranet\Dto\Eventos\Asamblea\AsambleaDto;
use PortalIntranet\Repositories\BaseRepository;

final class AsambleaRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> conceptos de cobro válidos para una multa */
    public function conceptosMulta(): array
    {
        return $this->getConnection()->query(
            "SELECT conc_id, conc_codigo, conc_nombre
             FROM CONCEPTO_COBRO
             WHERE conc_estado = 1 AND (conc_codigo LIKE 'COL-MUL-%' OR conc_id = 14)
             ORDER BY conc_id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Último monto usado por concepto (para autocompletar la multa):
     * primero el de la última asamblea con multa y, si no hay, el de la
     * última DEUDA de ese concepto.
     *
     * @return array<int,string> conc_id => monto con 2 decimales
     */
    public function ultimosMontosPorConcepto(): array
    {
        $pdo = $this->getConnection();
        $montos = [];

        $desdeAsambleas = $pdo->query(
            'SELECT conc_id, asam_monto_multa AS monto FROM asamblea
             WHERE asam_monto_multa > 0 ORDER BY asam_id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($desdeAsambleas as $fila) {
            $montos[(int) $fila['conc_id']] ??= number_format((float) $fila['monto'], 2, '.', '');
        }

        $desdeDeudas = $pdo->query(
            'SELECT d.conc_id, d.deu_monto_original AS monto
             FROM DEUDA d
             INNER JOIN (SELECT conc_id, MAX(deu_id) mx FROM DEUDA GROUP BY conc_id) t
                     ON t.conc_id = d.conc_id AND t.mx = d.deu_id'
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($desdeDeudas as $fila) {
            $montos[(int) $fila['conc_id']] ??= number_format((float) $fila['monto'], 2, '.', '');
        }

        return $montos;
    }

    /**
     * @param array{q?:string,estado?:?int,tipo?:?string,registro?:?string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $where = ['1=1'];
        $params = [];

        if (($filtros['q'] ?? '') !== '') {
            $q = '%' . addcslashes($filtros['q'], '%_\\') . '%';
            $where[] = "(a.asam_titulo LIKE ? OR COALESCE(a.asam_numero,'') LIKE ?
                         OR COALESCE(a.asam_lugar,'') LIKE ? OR COALESCE(a.asam_fecha,'') LIKE ?)";
            array_push($params, $q, $q, $q, $q);
        }

        if (($filtros['estado'] ?? null) !== null) {
            $where[] = 'a.asam_estado = ?';
            $params[] = (int) $filtros['estado'];
        }

        if (($filtros['tipo'] ?? null) !== null) {
            $where[] = 'a.asam_tipo = ?';
            $params[] = $filtros['tipo'];
        }

        if (!empty($filtros['tipos'])) {
            $where[] = 'a.asam_tipo IN (' . $this->marcadores($filtros['tipos']) . ')';
            array_push($params, ...$filtros['tipos']);
        }

        if (($filtros['registro'] ?? null) !== null) {
            $where[] = 'a.asam_estado_registro = ?';
            $params[] = $filtros['registro'];
        }

        $stmt = $this->getConnection()->prepare(
            "SELECT a.*, c.conc_nombre,
                    COALESCE(p.total, 0)             AS padron_total,
                    COALESCE(p.asistio, 0)           AS padron_asistio,
                    COALESCE(p.falta, 0)             AS padron_falta,
                    COALESCE(p.justif, 0)            AS padron_justif,
                    COALESCE(p.tardanza, 0)          AS padron_tardanza,
                    COALESCE(p.tardanza_justif, 0)   AS padron_tardanza_justif
             FROM asamblea a
             LEFT JOIN CONCEPTO_COBRO c ON c.conc_id = a.conc_id
             LEFT JOIN (
                 SELECT asam_id,
                        COUNT(*)                           AS total,
                        SUM(asis_condicion = 'A')          AS asistio,
                        SUM(asis_condicion = 'F')          AS falta,
                        SUM(asis_condicion = 'J')          AS justif,
                        SUM(asis_condicion = 'T')          AS tardanza,
                        SUM(asis_condicion = 'TJ')         AS tardanza_justif
                 FROM asistencia_asamblea
                 GROUP BY asam_id
             ) p ON p.asam_id = a.asam_id
             WHERE " . implode(' AND ', $where) . '
             ORDER BY a.asam_fecha DESC, a.asam_id DESC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id, bool $bloquear = false): ?array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT * FROM asamblea WHERE asam_id = ?' . ($bloquear ? ' FOR UPDATE' : '')
        );
        $stmt->execute([$id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    public function existeNumero(string $numero, int $excluirId = 0): bool
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT 1 FROM asamblea WHERE asam_numero = ? AND asam_id <> ? LIMIT 1'
        );
        $stmt->execute([$numero, $excluirId]);

        return (bool) $stmt->fetchColumn();
    }

    public function insertar(AsambleaDto $dto): int
    {
        $pdo = $this->getConnection();
        $pdo->prepare(
            'INSERT INTO asamblea
                (asam_tipo, asam_numero, asam_titulo, asam_descripcion, asam_agenda, asam_fecha_convocatoria,
                 asam_fecha, asam_hora_inicio, asam_hora_fin, asam_modalidad, asam_lugar, asam_enlace,
                 conc_id, asam_monto_multa, asam_dias_venc_multa, asam_estado_registro, asam_observacion, asam_estado,
                 asam_fecha_segunda, asam_fecha_tercera, asam_citacion_realizada, asam_quorum_minimo,
                 asam_acta_numero, asam_acta_enlace)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute($this->valores($dto));

        return (int) $pdo->lastInsertId();
    }

    public function actualizar(AsambleaDto $dto): void
    {
        $this->getConnection()->prepare(
            'UPDATE asamblea SET
                asam_tipo = ?, asam_numero = ?, asam_titulo = ?, asam_descripcion = ?, asam_agenda = ?,
                asam_fecha_convocatoria = ?, asam_fecha = ?, asam_hora_inicio = ?, asam_hora_fin = ?,
                asam_modalidad = ?, asam_lugar = ?, asam_enlace = ?, conc_id = ?, asam_monto_multa = ?,
                asam_dias_venc_multa = ?, asam_estado_registro = ?, asam_observacion = ?, asam_estado = ?,
                asam_fecha_segunda = ?, asam_fecha_tercera = ?, asam_citacion_realizada = ?, asam_quorum_minimo = ?,
                asam_acta_numero = ?, asam_acta_enlace = ?
             WHERE asam_id = ?'
        )->execute([...$this->valores($dto), $dto->id]);
    }

    /**
     * Otra asamblea extraordinaria (no anulada) a menos de 30 días de $fecha (Reglamento Art. 18: margen de 30
     * días entre una y otra). Devuelve la más cercana o null.
     *
     * @return array<string,mixed>|null
     */
    public function extraordinariaCercana(string $fecha, int $excluirId): ?array
    {
        $stmt = $this->getConnection()->prepare(
            "SELECT asam_id, asam_titulo, asam_fecha,
                    ABS(DATEDIFF(DATE(asam_fecha), DATE(?))) AS dias
             FROM asamblea
             WHERE asam_tipo = 'E' AND asam_estado_registro <> 'A' AND asam_id <> ?
               AND ABS(DATEDIFF(DATE(asam_fecha), DATE(?))) < 30
             ORDER BY dias ASC LIMIT 1"
        );
        $stmt->execute([$fecha, $excluirId, $fecha]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ?: null;
    }

    /** Baja lógica: invierte el estado y devuelve el nuevo (null si no existe). */
    public function alternarEstado(int $id): ?int
    {
        $pdo = $this->getConnection();
        $pdo->prepare('UPDATE asamblea SET asam_estado = 1 - asam_estado WHERE asam_id = ?')->execute([$id]);

        $stmt = $pdo->prepare('SELECT asam_estado FROM asamblea WHERE asam_id = ?');
        $stmt->execute([$id]);
        $estado = $stmt->fetchColumn();

        return $estado === false ? null : (int) $estado;
    }

    /** @param array<int,int> $ids */
    public function cambiarEstadoVarias(array $ids, int $estado): int
    {
        $stmt = $this->getConnection()->prepare(
            'UPDATE asamblea SET asam_estado = ? WHERE asam_id IN (' . $this->marcadores($ids) . ')'
        );
        $stmt->execute([$estado, ...$ids]);

        return $stmt->rowCount();
    }

    public function eliminar(int $id): void
    {
        $this->getConnection()->prepare('DELETE FROM asamblea WHERE asam_id = ?')->execute([$id]);
    }

    /**
     * De la lista, los ids que se pueden eliminar (sin multas generadas).
     *
     * @param array<int,int> $ids
     * @return array<int,int>
     */
    public function idsEliminables(array $ids): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT asam_id FROM asamblea
             WHERE asam_id IN (' . $this->marcadores($ids) . ') AND asam_multas_generadas = 0'
        );
        $stmt->execute($ids);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @param array<int,int> $ids */
    public function eliminarVarias(array $ids): void
    {
        $this->getConnection()->prepare(
            'DELETE FROM asamblea WHERE asam_id IN (' . $this->marcadores($ids) . ') AND asam_multas_generadas = 0'
        )->execute($ids);
    }

    /** @return array<int,mixed> */
    private function valores(AsambleaDto $dto): array
    {
        return [
            $dto->tipo, $dto->numero, $dto->titulo, $dto->descripcion, $dto->agendaJson(), $dto->fechaConvocatoria,
            $dto->fecha, $dto->horaInicio, $dto->horaFin, $dto->modalidad, $dto->lugar, $dto->enlace,
            $dto->concId, $dto->montoMulta, $dto->diasVencimiento, $dto->estadoRegistro, $dto->observacion, $dto->estado,
            $dto->fechaSegunda, $dto->fechaTercera, $dto->citacionRealizada, $dto->quorumMinimo,
            $dto->actaNumero, $dto->actaEnlace,
        ];
    }

    /** @param array<int,int> $ids */
    private function marcadores(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '?'));
    }
}
