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

        // Regla de orden (igual en banners, popups y accesos rápidos): el número MÁS ALTO
        // sale primero, tanto aquí como en el portal público. Cada banner ACTIVO trae su
        // "posicion" (N ... 1) dentro de los activos de su mismo tipo (carrusel o popup).
        // La lista va: activos primero (carrusel, luego popup; del número más alto al más
        // bajo) y al final los desactivados, del más nuevo al más antiguo.
        $sql = 'SELECT * FROM portal_banner WHERE ' . implode(' AND ', $where);
        $filas = $this->consultar($sql, $parametros);

        $posiciones = [];
        $totales = [];
        foreach (['carrusel', 'popup'] as $tipo) {
            $ids = $this->idsActivosEnOrden($tipo);
            $totales[$tipo] = count($ids);
            foreach ($ids as $indice => $id) {
                $posiciones[$id] = count($ids) - $indice;
            }
        }

        foreach ($filas as &$fila) {
            $fila['posicion'] = $posiciones[(int) $fila['ban_id']] ?? 0;
            $fila['total_posiciones'] = $totales[$fila['ban_tipo']] ?? 0;
        }
        unset($fila);

        usort($filas, static function (array $a, array $b): int {
            $activoA = (int) $a['ban_estado'] === 1;
            $activoB = (int) $b['ban_estado'] === 1;

            if ($activoA !== $activoB) {
                return $activoA ? -1 : 1;
            }

            if ($activoA) {
                return [$a['ban_tipo'], $b['posicion']] <=> [$b['ban_tipo'], $a['posicion']];
            }

            // Desactivados: también carrusel primero y luego popup; dentro de cada tipo, del más nuevo al más antiguo.
            return [$a['ban_tipo'], (int) $b['ban_id']] <=> [$b['ban_tipo'], (int) $a['ban_id']];
        });

        return $filas;
    }

    /**
     * Ids de los banners ACTIVOS de un tipo en el orden en que salen en el portal público
     * (el primero de la lista es el de número más alto). Los que aún no tienen número (0,
     * datos anteriores a este orden) se tratan como los más nuevos, del id mayor al menor.
     * El portal público usa exactamente esta misma regla: lo que se ve aquí es lo que se publica.
     *
     * @return int[]
     */
    private function idsActivosEnOrden(string $tipo): array
    {
        $filas = $this->consultar(
            'SELECT ban_id FROM portal_banner WHERE ban_estado = 1 AND ban_tipo = ?
             ORDER BY (ban_orden = 0) DESC, ban_orden DESC, ban_id DESC',
            [$tipo]
        );

        return array_map(static fn (array $f): int => (int) $f['ban_id'], $filas);
    }

    /**
     * Guarda la numeración a partir de la lista recibida (en orden de aparición): el primero
     * recibe el número más alto (N) y el último el 1.
     *
     * @param int[] $ids
     */
    private function guardarOrden(array $ids): void
    {
        $total = count($ids);

        foreach (array_values($ids) as $indice => $id) {
            $this->ejecutar('UPDATE portal_banner SET ban_orden = ? WHERE ban_id = ?', [$total - $indice, $id]);
        }
    }

    /** Deja los activos de un tipo numerados N..1 sin huecos, conservando su orden. */
    private function renumerar(string $tipo): void
    {
        $this->guardarOrden($this->idsActivosEnOrden($tipo));
    }

    /**
     * Le asigna a un banner activo el número $posicion (el más alto sale primero) dentro de
     * los activos de su tipo; los demás se recorren para dejar la numeración continua.
     */
    public function cambiarOrden(int $id, int $posicion): void
    {
        $banner = $this->buscarPorId($id);

        if ($banner === null || (int) $banner['ban_estado'] !== 1) {
            throw new \RuntimeException('Solo se puede ordenar un banner activo.');
        }

        $ids = $this->idsActivosEnOrden((string) $banner['ban_tipo']);
        $ids = array_values(array_filter($ids, static fn (int $x): bool => $x !== $id));
        $total = count($ids) + 1;
        $destino = max(0, min($total - $posicion, count($ids)));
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

        // Si estaba activo y cambió de tipo (carrusel <-> popup): pasa a ser el primero de la
        // numeración del tipo nuevo y el tipo anterior se renumera sin el hueco.
        if ($anterior !== null && (int) $anterior['ban_estado'] === 1 && $anterior['ban_tipo'] !== $tipo) {
            $this->ejecutar('UPDATE portal_banner SET ban_orden = 0 WHERE ban_id = ?', [$id]);
            $this->renumerar((string) $anterior['ban_tipo']);
            $this->renumerar($tipo);
        }
    }

    /**
     * Activar un banner lo publica en el portal público: toma el número MÁS ALTO de su tipo
     * (sale primero; luego se puede mover con el combo de orden). Desactivarlo lo retira y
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
