<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de portal_banner. Devuelve filas crudas (ban_id,
 * ban_nombre, ban_tipo, ban_imagen, ban_link, ban_orden, ban_estado)
 * tal cual las espera Banners_AccesosRapidos.js -- sin normalizar.
 */
final class BannerRepository extends Repository
{
    /**
     * @param array{estado?:string,tipo?:string,q?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $where = ['1=1'];
        $parametros = [];

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'ban_estado = ?';
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['tipo'])) {
            $where[] = 'ban_tipo = ?';
            $parametros[] = $filtros['tipo'];
        }

        if (!empty($filtros['q'])) {
            $where[] = 'ban_nombre LIKE ?';
            $parametros[] = '%' . $filtros['q'] . '%';
        }

        $sql = 'SELECT * FROM portal_banner WHERE ' . implode(' AND ', $where) . ' ORDER BY ban_orden ASC, ban_id DESC';

        return $this->consultar($sql, $parametros);
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT * FROM portal_banner WHERE ban_id = ? LIMIT 1', [$id]);
    }

    public function crear(string $nombre, string $tipo, string $imagen, ?string $link): void
    {
        $this->ejecutar(
            'INSERT INTO portal_banner (ban_nombre, ban_tipo, ban_imagen, ban_link, ban_orden, ban_estado) VALUES (?, ?, ?, ?, 0, 0)',
            [$nombre, $tipo, $imagen, $link]
        );
    }

    public function actualizar(int $id, string $nombre, string $tipo, ?string $imagen, ?string $link): void
    {
        if ($imagen !== null && $imagen !== '') {
            $this->ejecutar(
                'UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_imagen=?, ban_link=? WHERE ban_id=?',
                [$nombre, $tipo, $imagen, $link, $id]
            );

            return;
        }

        $this->ejecutar(
            'UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_link=? WHERE ban_id=?',
            [$nombre, $tipo, $link, $id]
        );
    }

    public function cambiarEstado(int $id, int $estado): void
    {
        $this->ejecutar('UPDATE portal_banner SET ban_estado=? WHERE ban_id=?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM portal_banner WHERE ban_id=?', [$id]);
    }
}
