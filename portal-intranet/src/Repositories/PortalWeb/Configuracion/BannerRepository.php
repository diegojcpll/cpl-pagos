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

        // La lista muestra primero los banners ACTIVOS y al final los desactivados; dentro
        // de cada grupo, del más nuevo al más antiguo. Cada banner ACTIVO trae además su
        // "posicion" (1, 2, 3...) = el lugar en que sale en el portal público, dentro de
        // los activos de su mismo tipo (carrusel o popup).
        $sql = 'SELECT * FROM portal_banner WHERE ' . implode(' AND ', $where) . ' ORDER BY (ban_estado = 1) DESC, ban_id DESC';
        $filas = $this->consultar($sql, $parametros);

        $posiciones = [];
        foreach (['carrusel', 'popup'] as $tipo) {
            foreach ($this->idsActivosEnOrden($tipo) as $indice => $id) {
                $posiciones[$id] = $indice + 1;
            }
        }

        $totales = [
            'carrusel' => count($this->idsActivosEnOrden('carrusel')),
            'popup' => count($this->idsActivosEnOrden('popup')),
        ];

        foreach ($filas as &$fila) {
            $fila['posicion'] = $posiciones[(int) $fila['ban_id']] ?? 0;
            $fila['total_posiciones'] = $totales[$fila['ban_tipo']] ?? 0;
        }
        unset($fila);

        return $filas;
    }

    /**
     * Ids de los banners ACTIVOS de un tipo, en el orden en que salen en el portal
     * público: primero los que ya tienen número (ban_orden 1, 2, 3...), y los que aún
     * no lo tienen (0) después, del más nuevo al más antiguo. El portal público usa
     * exactamente esta misma regla, así lo que se ve aquí es lo que se publica.
     *
     * @return int[]
     */
    private function idsActivosEnOrden(string $tipo): array
    {
        $filas = $this->consultar(
            'SELECT ban_id FROM portal_banner WHERE ban_estado = 1 AND ban_tipo = ?
             ORDER BY (ban_orden = 0), ban_orden ASC, ban_id DESC',
            [$tipo]
        );

        return array_map(static fn (array $f): int => (int) $f['ban_id'], $filas);
    }

    /** Guarda el orden 1..n en el mismo orden de la lista recibida. @param int[] $ids */
    private function guardarOrden(array $ids): void
    {
        foreach (array_values($ids) as $indice => $id) {
            $this->ejecutar('UPDATE portal_banner SET ban_orden = ? WHERE ban_id = ?', [$indice + 1, $id]);
        }
    }

    /** Deja los activos de un tipo numerados 1..n sin huecos. */
    private function renumerar(string $tipo): void
    {
        $this->guardarOrden($this->idsActivosEnOrden($tipo));
    }

    /**
     * Mueve un banner activo a la posición $posicion (1 = primero) dentro de los activos
     * de su tipo; los demás se recorren para dejar la numeración continua.
     */
    public function cambiarOrden(int $id, int $posicion): void
    {
        $banner = $this->buscarPorId($id);

        if ($banner === null || (int) $banner['ban_estado'] !== 1) {
            throw new \RuntimeException('Solo se puede ordenar un banner activo.');
        }

        $ids = $this->idsActivosEnOrden((string) $banner['ban_tipo']);
        $ids = array_values(array_filter($ids, static fn (int $x): bool => $x !== $id));
        $destino = max(1, min($posicion, count($ids) + 1)) - 1;
        array_splice($ids, $destino, 0, [$id]);

        $this->guardarOrden($ids);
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
        $anterior = $this->buscarPorId($id);

        if ($imagen !== null && $imagen !== '') {
            $this->ejecutar(
                'UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_imagen=?, ban_link=? WHERE ban_id=?',
                [$nombre, $tipo, $imagen, $link, $id]
            );
        } else {
            $this->ejecutar(
                'UPDATE portal_banner SET ban_nombre=?, ban_tipo=?, ban_link=? WHERE ban_id=?',
                [$nombre, $tipo, $link, $id]
            );
        }

        // Si estaba activo y cambió de tipo (carrusel <-> popup): pasa al final de la
        // numeración del tipo nuevo y el tipo anterior se renumera sin el hueco.
        if ($anterior !== null && (int) $anterior['ban_estado'] === 1 && $anterior['ban_tipo'] !== $tipo) {
            $this->ejecutar('UPDATE portal_banner SET ban_orden = 0 WHERE ban_id = ?', [$id]);
            $this->renumerar((string) $anterior['ban_tipo']);
            $this->renumerar($tipo);
        }
    }

    /**
     * Activar un banner lo publica en el portal público: entra al final de la numeración
     * de su tipo (luego se puede mover con el combo de orden). Desactivarlo lo retira y
     * los demás se renumeran sin dejar hueco.
     */
    public function cambiarEstado(int $id, int $estado): void
    {
        $banner = $this->buscarPorId($id);

        if ($banner === null || (int) $banner['ban_estado'] === $estado) {
            return;
        }

        $tipo = (string) $banner['ban_tipo'];
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            if ($estado === 1) {
                $this->renumerar($tipo);
                $total = count($this->idsActivosEnOrden($tipo));
                $this->ejecutar('UPDATE portal_banner SET ban_estado = 1, ban_orden = ? WHERE ban_id = ?', [$total + 1, $id]);
            } else {
                $this->ejecutar('UPDATE portal_banner SET ban_estado = 0, ban_orden = 0 WHERE ban_id = ?', [$id]);
                $this->renumerar($tipo);
            }

            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    public function eliminar(int $id): void
    {
        $banner = $this->buscarPorId($id);

        $this->ejecutar('DELETE FROM portal_banner WHERE ban_id=?', [$id]);

        if ($banner !== null && (int) $banner['ban_estado'] === 1) {
            $this->renumerar((string) $banner['ban_tipo']);
        }
    }
}
