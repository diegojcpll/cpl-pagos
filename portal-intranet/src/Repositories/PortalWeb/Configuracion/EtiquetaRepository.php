<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de etiqueta. Devuelve filas crudas (eti_id, eti_nombre,
 * eti_estado, eti_configurable) tal cual las espera assets/js/contenido/
 * contenido.js (compartido con nueva_publicacion.php) -- sin normalizar
 * a id/nombre/estado como el resto de Repositories nuevas, para no
 * romper ese contrato ya existente.
 */
final class EtiquetaRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT * FROM etiqueta ORDER BY eti_configurable ASC, eti_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM etiqueta WHERE eti_id = ? LIMIT 1', [$id]);
    }

    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM etiqueta WHERE eti_nombre = ?';
        $parametros = [$nombre];

        if ($excluirId !== null) {
            $sql .= ' AND eti_id <> ?';
            $parametros[] = $excluirId;
        }

        $fila = $this->consultarUna($sql, $parametros);

        return (int) ($fila['total'] ?? 0) > 0;
    }

    public function crear(string $nombre, int $estado): int
    {
        $this->ejecutar(
            'INSERT INTO etiqueta (eti_nombre, eti_estado, eti_configurable) VALUES (?, ?, 1)',
            [$nombre, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizarNombreEstado(int $id, string $nombre, int $estado): void
    {
        $this->ejecutar('UPDATE etiqueta SET eti_nombre = ?, eti_estado = ? WHERE eti_id = ?', [$nombre, $estado, $id]);
    }

    public function actualizarSoloEstado(int $id, int $estado): void
    {
        $this->ejecutar('UPDATE etiqueta SET eti_estado = ? WHERE eti_id = ?', [$estado, $id]);
    }

    public function alternarEstado(int $id): void
    {
        $this->ejecutar('UPDATE etiqueta SET eti_estado = 1 - eti_estado WHERE eti_id = ?', [$id]);
    }

    public function eliminar(int $id): void
    {
        // Desvincular de publicaciones primero (misma FK que ya manejaba
        // api/etiquetas.php).
        $this->ejecutar('DELETE FROM publicacion_etiqueta WHERE pe_eti_id = ?', [$id]);
        $this->ejecutar('DELETE FROM etiqueta WHERE eti_id = ?', [$id]);
    }
}
