<?php

namespace PortalAdmin\Repositories\PortalWeb\Contenido;

use PortalAdmin\Repositories\BaseRepository;
use PDO;

class BolsaLaboralRepository extends BaseRepository
{
    public function __construct()
    {
        // Ejecutar actualización de estado automáticamente al instanciar
        $this->cerrarOfertasVencidas();
    }

    private function cerrarOfertasVencidas(): void
    {
        $sql = "UPDATE OPORTUNIDAD_LABORAL
                SET ol_estado = 0
                WHERE ol_fecha_finalizacion IS NOT NULL
                AND ol_fecha_finalizacion < CURDATE()
                AND ol_estado = 1";
        $this->getConnection()->query($sql);
    }

    public function obtenerEstadisticas(): array
    {
        $sql = "SELECT COUNT(*) AS total,
                       SUM(CASE WHEN ol_estado = 1 THEN 1 ELSE 0 END) AS activas,
                       SUM(CASE WHEN ol_estado = 0 AND (ol_fecha_finalizacion IS NULL OR ol_fecha_finalizacion >= CURDATE()) THEN 1 ELSE 0 END) AS inactivas,
                       SUM(CASE WHEN ol_estado = 0 AND ol_fecha_finalizacion IS NOT NULL AND ol_fecha_finalizacion < CURDATE() THEN 1 ELSE 0 END) AS cerradas
                FROM OPORTUNIDAD_LABORAL";
        $stmt = $this->getConnection()->query($sql);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($res['total'] ?? 0),
            'activas' => (int) ($res['activas'] ?? 0),
            'inactivas' => (int) ($res['inactivas'] ?? 0),
            'cerradas' => (int) ($res['cerradas'] ?? 0)
        ];
    }

    private function buildFiltros(string $busqueda, string $filtroTipo, string $filtroEstado): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $where[] = "(ol_nombre LIKE ? OR ol_descripcion LIKE ? OR ol_ubicacion LIKE ? OR ol_tipo LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        if ($filtroTipo !== '') {
            $where[] = "ol_tipo = ?";
            $params[] = $filtroTipo;
        }

        if ($filtroEstado === 'Activa') {
            $where[] = "ol_estado = 1";
        } elseif ($filtroEstado === 'Inactiva') {
            $where[] = "ol_estado = 0 AND (ol_fecha_finalizacion IS NULL OR ol_fecha_finalizacion >= CURDATE())";
        } elseif ($filtroEstado === 'Cerrada') {
            $where[] = "ol_estado = 0 AND ol_fecha_finalizacion IS NOT NULL AND ol_fecha_finalizacion < CURDATE()";
        }

        return ['sql' => implode(' AND ', $where), 'params' => $params];
    }

    public function contarOfertas(string $busqueda, string $filtroTipo, string $filtroEstado): int
    {
        $filtros = $this->buildFiltros($busqueda, $filtroTipo, $filtroEstado);
        $sql = "SELECT COUNT(*) as total FROM OPORTUNIDAD_LABORAL WHERE " . $filtros['sql'];
        $stmt = $this->getConnection()->prepare($sql);

        // Ejecución con PDO sin depender del motor específico (mysqli)
        $stmt->execute($filtros['params']);
        return (int) $stmt->fetchColumn();
    }

    public function obtenerOfertas(string $busqueda, string $filtroTipo, string $filtroEstado, int $limit = null, int $offset = null): array
    {
        $filtros = $this->buildFiltros($busqueda, $filtroTipo, $filtroEstado);
        $sql = "SELECT ol_id AS id, ol_nombre AS titulo, ol_descripcion AS descripcion,
                       ol_ubicacion AS ubicacion, ol_tipo AS tipo, ol_tipo AS modalidad,
                       ol_imagen AS logo, ol_imagen AS imagen, ol_archivo AS archivo_pdf,
                       ol_enlace AS url_oficial, ol_destacado AS destacado,
                       ol_fecha_publicacion AS fecha_publicacion, ol_fecha_finalizacion AS fecha_finalizacion,
                       ol_estado AS estado_num,
                       CASE
                           WHEN ol_estado = 1 THEN 'Activa'
                           WHEN ol_estado = 0 AND ol_fecha_finalizacion IS NOT NULL AND ol_fecha_finalizacion < CURDATE() THEN 'Cerrada'
                           ELSE 'Inactiva'
                       END AS estado
                FROM OPORTUNIDAD_LABORAL WHERE " . $filtros['sql'] . "
                ORDER BY ol_fecha_publicacion DESC, ol_id DESC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT $limit OFFSET $offset";
        }

        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($filtros['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
