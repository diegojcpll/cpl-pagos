<?php
namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Reportes;

use PDO;

class ReporteColegiaturaRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getTotalRequisitos(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM REQUISITO_COLEGIADO')->fetchColumn();
    }

    public function getCumplidosCount(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM REQUISITO_COLEGIADO WHERE rc_estado = 1')->fetchColumn();
    }

    public function getPorRequisito(): array
    {
        $stmt = $this->pdo->query('
            SELECT r.req_nombre_web,
                   SUM(CASE WHEN rc.rc_estado = 1 THEN 1 ELSE 0 END) AS cumplidos,
                   SUM(CASE WHEN rc.rc_estado <> 1 THEN 1 ELSE 0 END) AS pendientes
            FROM REQUISITO_COLEGIADO rc
            LEFT JOIN REQUISITO r ON r.req_id = rc.req_id
            GROUP BY r.req_nombre_web
            ORDER BY pendientes DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPorAnio(): array
    {
        $stmt = $this->pdo->query('
            SELECT YEAR(col_fecha_registro) AS anio, COUNT(*) AS total
            FROM COLEGIADO
            WHERE col_fecha_registro IS NOT NULL
            GROUP BY YEAR(col_fecha_registro)
            ORDER BY anio DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}