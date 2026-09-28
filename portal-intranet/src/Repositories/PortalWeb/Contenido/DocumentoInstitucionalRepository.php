<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PDO;
use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de documento_institucional. Migrado desde api/documentos.php. */
final class DocumentoInstitucionalRepository extends BaseRepository
{
    private const COLUMNAS_LISTADO = 'di_id, di_nombre, di_descripcion, di_categoria, di_orden, di_ruta_pdf, di_tamanio, di_paginas, di_descargas, di_estado';

    /**
     * @param array<string,string> $filtros categoria/estado/q/orden
     * @return array{data:array<int,array<string,mixed>>,total:int}
     */
    public function listar(array $filtros, int $pagina, int $limite): array
    {
        $where = ['1=1'];
        $params = [];
        $usaFulltext = false;

        if (($filtros['categoria'] ?? '') !== '') {
            $where[] = 'di_categoria = ?';
            $params[] = $filtros['categoria'];
        }

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'di_estado = ?';
            $params[] = $filtros['estado'];
        }

        if (($filtros['q'] ?? '') !== '') {
            $where[] = 'MATCH(di_nombre, di_descripcion) AGAINST(? IN BOOLEAN MODE)';
            $params[] = trim($filtros['q']);
            $usaFulltext = true;
        }

        $orden = match ($filtros['orden'] ?? 'nombre-asc') {
            'nombre-desc' => 'di_nombre DESC',
            'descargas-desc' => 'di_descargas DESC',
            'fecha-desc' => 'di_created_at DESC',
            default => 'di_nombre ASC',
        };

        $offset = ($pagina - 1) * $limite;

        try {
            $total = $this->contar($where, $params);
        } catch (\Exception $e) {
            // Si falla FULLTEXT (ej. índice no existe), usar LIKE como fallback.
            if (!$usaFulltext) {
                return ['data' => [], 'total' => 0];
            }

            $where[count($where) - 1] = 'di_nombre LIKE ? OR di_descripcion LIKE ?';
            $ultimoParametro = array_pop($params);
            $params[] = '%' . $ultimoParametro . '%';
            $params[] = '%' . $ultimoParametro . '%';

            $total = $this->contar($where, $params);
        }

        $sql = 'SELECT ' . self::COLUMNAS_LISTADO . ' FROM documento_institucional WHERE ' . implode(' AND ', $where)
            . " ORDER BY di_orden ASC, $orden LIMIT $limite OFFSET $offset";

        return ['data' => $this->consultar($sql, $params), 'total' => $total];
    }

    /** @param array<int,string> $where @param array<int,mixed> $params */
    private function contar(array $where, array $params): int
    {
        $stmt = $this->getConnection()->prepare('SELECT COUNT(*) AS total FROM documento_institucional WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);

        return (int) ($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM documento_institucional WHERE di_id = ?', [$id]);
    }

    public function crear(
        string $nombre,
        string $descripcion,
        string $categoria,
        int $orden,
        string $rutaPdf,
        int $tamanio,
        int $paginas,
        string $estado,
        int $permitirDescarga
    ): int {
        $this->ejecutar('
            INSERT INTO documento_institucional
                (di_nombre, di_descripcion, di_categoria, di_orden,
                 di_ruta_pdf, di_tamanio, di_paginas, di_estado, di_permitir_descarga)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [$nombre, $descripcion, $categoria, $orden, $rutaPdf, $tamanio, $paginas, $estado, $permitirDescarga]);

        return (int) $this->getConnection()->lastInsertId();
    }

    // di_orden no se toca en editar() a propósito: el formulario ya no lo
    // pide (se simplificó siguiendo la plantilla de categorias.php), así
    // que reescribirlo con un valor por defecto en cada edición habría
    // descolocado el orden manual ya guardado.
    public function actualizar(int $id, string $nombre, string $descripcion, string $categoria, string $estado, int $permitirDescarga): void
    {
        $this->ejecutar('
            UPDATE documento_institucional
            SET di_nombre = ?, di_descripcion = ?, di_categoria = ?, di_estado = ?, di_permitir_descarga = ?
            WHERE di_id = ?
        ', [$nombre, $descripcion, $categoria, $estado, $permitirDescarga, $id]);
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE documento_institucional SET di_estado = ? WHERE di_id = ?', [$estado, $id]);
    }

    public function sumarDescarga(int $id): void
    {
        $this->ejecutar('UPDATE documento_institucional SET di_descargas = di_descargas + 1 WHERE di_id = ?', [$id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM documento_institucional WHERE di_id = ?', [$id])->rowCount();
    }
}
