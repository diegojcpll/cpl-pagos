<?php
namespace PortalIntranet\Repositories\Colegiatura\Colegiado\Reportes;

use PDO;

class ReporteRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getTotalColegiados(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM COLEGIADO')->fetchColumn();
    }

    public function getIdHabilitado(): int|false
    {
        return $this->pdo->query("SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = 'HAB' LIMIT 1")->fetchColumn();
    }

    public function getHabilitadosCount(int $idHabilitado): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM COLEGIADO WHERE esthab_id = ?');
        $stmt->execute([$idHabilitado]);
        return (int) $stmt->fetchColumn();
    }

    public function getPorCategoria(): array
    {
        $stmt = $this->pdo->query('
            SELECT cat.cat_nombre, COUNT(*) AS total
            FROM COLEGIADO c LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
            GROUP BY cat.cat_nombre
            ORDER BY total DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPorGrado(): array
    {
        $stmt = $this->pdo->query('
            SELECT ga.ga_nombre, COUNT(*) AS total
            FROM COLEGIADO c LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = c.ga_id
            GROUP BY ga.ga_nombre
            ORDER BY total DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}