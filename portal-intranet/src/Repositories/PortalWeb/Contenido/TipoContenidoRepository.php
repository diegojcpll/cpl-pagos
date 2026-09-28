<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Shared\Repository;

/**
 * Catálogo de tipos de publicación (tipo_contenido) y sus campos
 * dinámicos (tipo_campo). Migrado desde api/tipo_contenido.php.
 * Consumido por Publicaciones (selector de tipo) y por Nueva
 * publicación (campos dinámicos por tipo) -- sin página propia en el
 * sidebar todavía.
 */
final class TipoContenidoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT tc.*,
                (SELECT COUNT(*) FROM tipo_campo WHERE tcam_tc_id = tc.tc_id) AS total_campos,
                (SELECT COUNT(*) FROM publicacion WHERE pub_tc_id = tc.tc_id) AS total_publicaciones
             FROM tipo_contenido tc
             ORDER BY tc.tc_id'
        );
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        $tipo = $this->consultarUna('SELECT * FROM tipo_contenido WHERE tc_id = ?', [$id]);
        if ($tipo === null) {
            return null;
        }

        $tipo['campos'] = $this->campos($id);

        return $tipo;
    }

    /** @return array<int,array<string,mixed>> */
    public function campos(int $tcId): array
    {
        return $this->consultar(
            'SELECT * FROM tipo_campo WHERE tcam_tc_id = ? ORDER BY tcam_orden',
            [$tcId]
        );
    }

    /** @param array<int,array<string,mixed>> $campos */
    public function crear(
        string $nombre,
        string $slug,
        string $descripcion,
        bool $estado,
        bool $requiereAprobacion,
        bool $menuPublico,
        array $campos
    ): int {
        $this->ejecutar(
            'INSERT INTO tipo_contenido
                (tc_nombre, tc_slug, tc_descripcion, tc_estado, tc_req_aprobacion, tc_menu_publico)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$nombre, $slug, $descripcion, $estado ? 1 : 0, $requiereAprobacion ? 1 : 0, $menuPublico ? 1 : 0]
        );

        $tcId = (int) $this->conexion()->lastInsertId();
        $this->reemplazarCampos($tcId, $campos);

        return $tcId;
    }

    /** @param array<int,array<string,mixed>> $campos */
    public function editar(
        int $id,
        string $nombre,
        string $slug,
        string $descripcion,
        bool $estado,
        bool $requiereAprobacion,
        bool $menuPublico,
        array $campos
    ): void {
        $this->ejecutar(
            'UPDATE tipo_contenido SET
                tc_nombre = ?, tc_slug = ?, tc_descripcion = ?,
                tc_estado = ?, tc_req_aprobacion = ?, tc_menu_publico = ?
             WHERE tc_id = ?',
            [$nombre, $slug, $descripcion, $estado ? 1 : 0, $requiereAprobacion ? 1 : 0, $menuPublico ? 1 : 0, $id]
        );

        $this->reemplazarCampos($id, $campos);
    }

    public function cambiarEstado(int $id): bool
    {
        $this->ejecutar('UPDATE tipo_contenido SET tc_estado = 1 - tc_estado WHERE tc_id = ?', [$id]);

        $estado = $this->consultarUna('SELECT tc_estado FROM tipo_contenido WHERE tc_id = ?', [$id]);

        return (bool) ($estado['tc_estado'] ?? false);
    }

    public function tienePublicaciones(int $id): bool
    {
        return $this->contarRelaciones('publicacion', 'pub_tc_id', $id) > 0;
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM tipo_contenido WHERE tc_id = ?', [$id]);
    }

    /** @param array<int,array<string,mixed>> $campos */
    private function reemplazarCampos(int $tcId, array $campos): void
    {
        $this->ejecutar('DELETE FROM tipo_campo WHERE tcam_tc_id = ?', [$tcId]);

        if ($campos === []) {
            return;
        }

        foreach ($campos as $indice => $campo) {
            $this->ejecutar(
                'INSERT INTO tipo_campo (tcam_tc_id, tcam_nombre, tcam_tipo, tcam_requerido, tcam_orden)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $tcId,
                    trim((string) ($campo['nombre'] ?? '')),
                    $campo['tipo'] ?? 'texto',
                    !empty($campo['requerido']) ? 1 : 0,
                    $indice + 1,
                ]
            );
        }
    }
}
