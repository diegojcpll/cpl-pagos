<?php

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Repositories\BaseRepository;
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

    /** @return array<string,mixed>|null Fila cruda (columnas ol_* tal cual), usada por la API JSON. */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM OPORTUNIDAD_LABORAL WHERE ol_id = ? LIMIT 1', [$id]);
    }

    /** @return array{sql:string,params:array<int,mixed>} Filtros de la API JSON: estado ya normalizado a 0/1, sin distinguir "cerrada". */
    private function buildFiltrosCrudos(string $busqueda, string $filtroTipo, ?int $filtroEstado): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($busqueda !== '') {
            $like = '%' . $busqueda . '%';
            $where[] = '(ol_nombre LIKE ? OR ol_descripcion LIKE ? OR ol_ubicacion LIKE ? OR ol_tipo LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        if ($filtroEstado !== null) {
            $where[] = 'ol_estado = ?';
            $params[] = $filtroEstado;
        }

        if ($filtroTipo !== '') {
            $where[] = 'ol_tipo = ?';
            $params[] = $filtroTipo;
        }

        return ['sql' => implode(' AND ', $where), 'params' => $params];
    }

    public function contarCrudo(string $busqueda, string $filtroTipo, ?int $filtroEstado): int
    {
        $filtros = $this->buildFiltrosCrudos($busqueda, $filtroTipo, $filtroEstado);
        $fila = $this->consultarUna('SELECT COUNT(*) AS total FROM OPORTUNIDAD_LABORAL WHERE ' . $filtros['sql'], $filtros['params']);

        return (int) ($fila['total'] ?? 0);
    }

    /** @return array<int,array<string,mixed>> Filas crudas (ol_*), tal como las devolvía bolsa_laboral_api.php. */
    public function listarCrudo(string $busqueda, string $filtroTipo, ?int $filtroEstado, int $limit, int $offset): array
    {
        $filtros = $this->buildFiltrosCrudos($busqueda, $filtroTipo, $filtroEstado);
        $sql = 'SELECT * FROM OPORTUNIDAD_LABORAL WHERE ' . $filtros['sql'] . '
                ORDER BY ol_fecha_publicacion DESC, ol_id DESC
                LIMIT ' . $limit . ' OFFSET ' . $offset;

        return $this->consultar($sql, $filtros['params']);
    }

    public function crear(array $datos): int
    {
        $this->ejecutar('
            INSERT INTO OPORTUNIDAD_LABORAL
                (ol_nombre, ol_descripcion, ol_ubicacion, ol_tipo, ol_imagen, ol_archivo, ol_enlace, ol_destacado, ol_fecha_publicacion, ol_estado, ol_fecha_finalizacion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)
        ', [
            $datos['nombre'], $datos['descripcion'], $datos['ubicacion'], $datos['tipo'],
            $datos['imagen'], $datos['archivo'], $datos['enlace'], $datos['destacado'],
            $datos['estado'], $datos['fecha_finalizacion'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->ejecutar('
            UPDATE OPORTUNIDAD_LABORAL
            SET ol_nombre = ?, ol_descripcion = ?, ol_ubicacion = ?, ol_tipo = ?,
                ol_imagen = ?, ol_archivo = ?, ol_enlace = ?, ol_destacado = ?,
                ol_estado = ?, ol_fecha_finalizacion = ?
            WHERE ol_id = ?
        ', [
            $datos['nombre'], $datos['descripcion'], $datos['ubicacion'], $datos['tipo'],
            $datos['imagen'], $datos['archivo'], $datos['enlace'], $datos['destacado'],
            $datos['estado'], $datos['fecha_finalizacion'], $id,
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM OPORTUNIDAD_LABORAL WHERE ol_id = ?', [$id]);
    }
}
