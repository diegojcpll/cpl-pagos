<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Shared\Repository;

/**
 * Biblioteca multimedia (imágenes/videos/documentos/audio) y su
 * vínculo N:N con publicaciones (publicacion_multimedia). Migrado
 * desde api/multimedia.php.
 */
final class MultimediaRepository extends Repository
{
    /**
     * @param array{tipo?:string,q?:string,etiqueta?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $where = ['1=1'];
        $parametros = [];

        if (!empty($filtros['tipo'])) {
            $where[] = 'm.med_tipo = ?';
            $parametros[] = $filtros['tipo'];
        }
        if (!empty($filtros['q'])) {
            $where[] = 'm.med_nombre LIKE ?';
            $parametros[] = '%' . $filtros['q'] . '%';
        }
        if (!empty($filtros['etiqueta'])) {
            $where[] = 'm.med_id IN (
                SELECT pm.pm_med_id FROM publicacion_multimedia pm
                JOIN publicacion_etiqueta pe ON pe.pe_pub_id = pm.pm_pub_id
                JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
                WHERE e.eti_nombre = ?
            )';
            $parametros[] = $filtros['etiqueta'];
        }

        $filas = $this->consultar(
            'SELECT m.*, COUNT(DISTINCT pm.pm_pub_id) AS usado_en
             FROM multimedia m
             LEFT JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY m.med_id
             ORDER BY m.med_created_at DESC',
            $parametros
        );

        if ($filas === []) {
            return $filas;
        }

        $ids = array_column($filas, 'med_id');
        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        $etiquetasPorMedia = [];
        foreach ($this->consultar(
            "SELECT DISTINCT pm.pm_med_id, e.eti_id, e.eti_nombre
             FROM publicacion_multimedia pm
             JOIN publicacion_etiqueta pe ON pe.pe_pub_id = pm.pm_pub_id
             JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
             WHERE pm.pm_med_id IN ($marcadores)
             ORDER BY pm.pm_med_id, e.eti_nombre",
            $ids
        ) as $tag) {
            $etiquetasPorMedia[$tag['pm_med_id']][] = ['eti_id' => $tag['eti_id'], 'eti_nombre' => $tag['eti_nombre']];
        }

        $publicacionesPorMedia = [];
        foreach ($this->consultar(
            "SELECT pm.pm_med_id, p.pub_id, p.pub_titulo
             FROM publicacion_multimedia pm
             JOIN publicacion p ON p.pub_id = pm.pm_pub_id
             WHERE pm.pm_med_id IN ($marcadores)
             ORDER BY pm.pm_med_id, p.pub_titulo",
            $ids
        ) as $pub) {
            $publicacionesPorMedia[$pub['pm_med_id']][] = ['pub_id' => $pub['pub_id'], 'pub_titulo' => $pub['pub_titulo']];
        }

        foreach ($filas as &$fila) {
            $fila['etiquetas'] = $etiquetasPorMedia[$fila['med_id']] ?? [];
            $fila['publicaciones'] = $publicacionesPorMedia[$fila['med_id']] ?? [];
        }
        unset($fila);

        return $filas;
    }

    public function crear(string $nombre, string $tipo, string $mime, int $tamanio, string $ruta): int
    {
        $this->ejecutar(
            'INSERT INTO multimedia (med_nombre, med_tipo, med_mime, med_tamanio, med_ruta) VALUES (?, ?, ?, ?, ?)',
            [$nombre, $tipo, $mime, $tamanio, $ruta]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function vincular(int $pubId, int $medId): void
    {
        $this->ejecutar('INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)', [$pubId, $medId]);
    }

    public function desvincular(int $pubId, int $medId): void
    {
        $this->ejecutar('DELETE FROM publicacion_multimedia WHERE pm_pub_id = ? AND pm_med_id = ?', [$pubId, $medId]);
    }

    /** La columna pm_portada la crea la migración de portada; antes de correrla no hay portada. */
    public function portadaDisponible(): bool
    {
        return $this->consultarUna(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'publicacion_multimedia' AND COLUMN_NAME = 'pm_portada' LIMIT 1"
        ) !== null;
    }

    /** Deja como portada de la publicación solo ese archivo (0 = ninguno). */
    public function marcarPortada(int $pubId, int $medId): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $this->ejecutar('UPDATE publicacion_multimedia SET pm_portada = 0 WHERE pm_pub_id = ?', [$pubId]);

            if ($medId > 0) {
                $this->ejecutar(
                    'UPDATE publicacion_multimedia SET pm_portada = 1 WHERE pm_pub_id = ? AND pm_med_id = ?',
                    [$pubId, $medId]
                );
            }

            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    public function estaVinculado(int $medId): bool
    {
        return $this->contarRelaciones('publicacion_multimedia', 'pm_med_id', $medId) > 0;
    }

    /** @return array<int,int> IDs ya vinculados de entre los pasados */
    public function filtrarVinculados(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        return array_map('intval', array_column(
            $this->consultar("SELECT DISTINCT pm_med_id FROM publicacion_multimedia WHERE pm_med_id IN ($marcadores)", $ids),
            'pm_med_id'
        ));
    }

    public function obtenerRuta(int $medId): ?string
    {
        $fila = $this->consultarUna('SELECT med_ruta FROM multimedia WHERE med_id = ?', [$medId]);

        return $fila['med_ruta'] ?? null;
    }

    /** @return array<int,string> [med_id => med_ruta] */
    public function obtenerRutas(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $filas = $this->consultar("SELECT med_id, med_ruta FROM multimedia WHERE med_id IN ($marcadores)", $ids);

        $rutas = [];
        foreach ($filas as $fila) {
            $rutas[(int) $fila['med_id']] = $fila['med_ruta'];
        }

        return $rutas;
    }

    public function eliminar(int $medId): void
    {
        $this->ejecutar('DELETE FROM multimedia WHERE med_id = ?', [$medId]);
    }

    public function eliminarVarios(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        $marcadores = implode(',', array_fill(0, count($ids), '?'));

        return $this->ejecutar("DELETE FROM multimedia WHERE med_id IN ($marcadores)", $ids)->rowCount();
    }
}
