<?php
namespace PortalIntranet\Repositories\Eventos;

use PDO;

class DashboardRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getTotalEventos(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM CURSO_EVENTO')->fetchColumn();
    }

    public function getEventosActivos(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM CURSO_EVENTO WHERE ce_estado = 1')->fetchColumn();
    }

    public function getTotalInscripciones(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM INSCRIPCION WHERE ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)')->fetchColumn();
    }

    public function getTotalConvocatorias(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM asamblea')->fetchColumn();
    }

    public function getEventosPorTipo(): array
    {
        $sql = "
            SELECT COALESCE(tce.tce_nombre, 'Sin tipo') AS tipo, COUNT(*) AS total
            FROM CURSO_EVENTO ce
            LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
            GROUP BY tipo
            ORDER BY total DESC
        ";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopEventosInscripciones(int $limit = 8): array
    {
        $sql = '
            SELECT ce.ce_nombre, COUNT(ins.ins_id) AS total
            FROM CURSO_EVENTO ce
            INNER JOIN INSCRIPCION ins ON ins.ce_id = ce.ce_id AND ins.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
            GROUP BY ce.ce_id, ce.ce_nombre
            ORDER BY total DESC, ce.ce_nombre ASC
            LIMIT ?
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInscripcionesUltimosMeses(): array
    {
        $sql = "
            SELECT DATE_FORMAT(ins_fecha, '%Y-%m') AS ym, COUNT(*) AS total
            FROM INSCRIPCION
            WHERE ins_fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) AND ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
            GROUP BY ym
        ";
        $filas = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return array_column($filas, 'total', 'ym');
    }

    public function getProximosEventos(int $limit = 5): array
    {
        $sql = "
            SELECT
                ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio,
                COALESCE(tce.tce_nombre, 'Sin tipo') AS tce_nombre
            FROM CURSO_EVENTO ce
            LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
            WHERE ce.ce_fecha_inicio IS NOT NULL
              AND ce.ce_fecha_inicio > NOW()
              AND ce.ce_estado = 1
            ORDER BY ce.ce_fecha_inicio ASC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}