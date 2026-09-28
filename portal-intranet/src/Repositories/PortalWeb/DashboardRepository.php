<?php
namespace PortalIntranet\Repositories\PortalWeb;

use PortalIntranet\Repositories\BaseRepository;
use PDO;
use Exception;

class DashboardRepository extends BaseRepository
{
    public function obtenerMetricasGlobales(): array
    {
        try {
            // Reutilizamos tu conexión centralizada desde BaseRepository
            $conn = $this->getConnection();

            $countPub = $conn->query("SELECT COUNT(*) FROM publicacion")->fetchColumn();
            $countMult = $conn->query("SELECT COUNT(*) FROM multimedia")->fetchColumn();
            $countDoc = $conn->query("SELECT COUNT(*) FROM documento_institucional")->fetchColumn();
            $countMes = $conn->query("SELECT COUNT(*) FROM publicacion
                                     WHERE pub_estado = 'publicado'
                                     AND MONTH(pub_created_at) = MONTH(NOW())
                                     AND YEAR(pub_created_at) = YEAR(NOW())")->fetchColumn();

            return [
                'publicaciones' => (int) $countPub,
                'multimedia' => (int) $countMult,
                'documentos' => (int) $countDoc,
                'mes' => (int) $countMes
            ];
        } catch (Exception $e) {
            error_log('Error en métricas de Dashboard: ' . $e->getMessage());
            return ['publicaciones' => 0, 'multimedia' => 0, 'documentos' => 0, 'mes' => 0];
        }
    }

    public function obtenerPublicacionesRecientes(int $limite = 7): array
    {
        try {
            $sql = "SELECT
                        p.pub_id, p.pub_titulo, p.pub_estado, p.pub_created_at,
                        tc.tc_nombre AS tipo, COALESCE(u.usu_nombre_usuario, 'Sistema') AS autor
                    FROM publicacion p
                    INNER JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
                    LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
                    ORDER BY p.pub_created_at DESC
                    LIMIT :limite";

            $stmt = $this->getConnection()->prepare($sql);
            // Usamos bindValue para evitar inyección en el LIMIT
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Error en publicaciones recientes (dashboard): ' . $e->getMessage());
            return [];
        }
    }

    public function obtenerProgramadosRecientes(int $limite = 5): array
    {
        try {
            $sql = "SELECT p.pub_id, p.pub_titulo, tc.tc_nombre AS tipo, p.pub_fecha_pub
                    FROM publicacion p
                    INNER JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
                    WHERE p.pub_estado = 'programado' AND p.pub_fecha_pub > NOW()
                    ORDER BY p.pub_fecha_pub ASC
                    LIMIT :limite";

            $stmt = $this->getConnection()->prepare($sql);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function obtenerConteoPorEstado(): array
    {
        $status_counts = ['publicado' => 0, 'borrador' => 0, 'programado' => 0];
        try {
            $sql = "SELECT pub_estado, COUNT(*) as total FROM publicacion GROUP BY pub_estado";
            $stmt = $this->getConnection()->query($sql);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (isset($status_counts[$row['pub_estado']])) {
                    $status_counts[$row['pub_estado']] = (int) $row['total'];
                }
            }
        } catch (Exception $e) {}

        return $status_counts;
    }
}