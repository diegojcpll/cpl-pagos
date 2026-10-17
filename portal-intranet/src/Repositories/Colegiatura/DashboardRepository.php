<?php
namespace PortalIntranet\Repositories\Colegiatura;

use PDO;

class DashboardRepository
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

    public function getTotalHabilitados(): int
    {
        return (int) $this->pdo->query("
            SELECT COUNT(*)
            FROM COLEGIADO c
            INNER JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE eh.esthab_abreviatura = 'HAB'
        ")->fetchColumn();
    }

    public function getPostulantesPendientesCount(): int
    {
        return (int) $this->pdo->query('
            SELECT COUNT(*)
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN tramite t ON t.tra_id = tc.tra_id
            WHERE tc.col_id IS NULL
              AND (t.tra_estado IS NULL OR t.tra_estado <> "Rechazados")
        ')->fetchColumn();
    }

    public function getSancionesVigentesCount(): int
    {
        return (int) $this->pdo->query('
            SELECT COUNT(*)
            FROM SANCION
            WHERE sanc_estado = 1
        ')->fetchColumn();
    }

    public function getPorCategoria(): array
    {
        $sql = '
            SELECT cat.cat_nombre, COUNT(c.col_id) AS total
            FROM CATEGORIA cat
            LEFT JOIN COLEGIADO c ON c.cat_id = cat.cat_id
            GROUP BY cat.cat_id, cat.cat_nombre
            ORDER BY total DESC
        ';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPorEstadoHabilitacion(): array
    {
        $sql = '
            SELECT eh.esthab_nombre, COUNT(c.col_id) AS total
            FROM ESTADO_HABILITACION eh
            LEFT JOIN COLEGIADO c ON c.esthab_id = eh.esthab_id
            GROUP BY eh.esthab_id, eh.esthab_nombre
            ORDER BY total DESC
        ';
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getIncorporacionesUltimosMeses(): array
    {
        $sql = "
            SELECT DATE_FORMAT(col_fecha_registro, '%Y-%m') AS ym, COUNT(*) AS total
            FROM COLEGIADO
            WHERE col_fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
            GROUP BY ym
        ";
        $filas = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return array_column($filas, 'total', 'ym');
    }

    public function getUltimosColegiados(int $limit = 7): array
    {
        $sql = "
            SELECT
                c.col_id,
                c.col_nro_registro_cpp,
                c.col_fecha_registro,
                cat.cat_nombre,
                eh.esthab_nombre,
                eh.esthab_abreviatura,
                p.per_nombres,
                p.per_ape_paterno,
                p.per_ape_materno
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            ORDER BY c.col_fecha_registro DESC, c.col_id DESC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPostulantesRecientes(int $limit = 5): array
    {
        $sql = "
            SELECT
                tc.tc_id,
                tc.per_nro_dociden,
                TRIM(CONCAT_WS(' ', tc.per_nombres, tc.per_ape_paterno, tc.per_ape_materno)) AS nombre_completo,
                t.tra_fecha_creacion
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN tramite t ON t.tra_id = tc.tra_id
            WHERE tc.col_id IS NULL
            ORDER BY t.tra_fecha_creacion ASC, tc.tc_id ASC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}