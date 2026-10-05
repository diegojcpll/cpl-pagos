<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;
use Throwable;

/**
 * Acceso a datos de portal_acceso_rapido. Devuelve filas crudas
 * (ar_id, ar_nombre, ar_link, ar_icono, ar_orden, ar_estado) más
 * `posicion` y `total_posiciones`, tal cual las espera Banners_AccesosRapidos.js.
 *
 * Mismo orden que los banners: el número MÁS ALTO sale primero (en la lista y en el
 * portal público); un acceso que se activa toma el número más alto; sin límite de lugares.
 * La fuente única del orden es ar_orden (ya no se usa portal_home_seleccion para accesos).
 */
final class AccesoRapidoRepository extends Repository
{
    /**
     * @param array{estado?:string,q?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        $where = ['1=1'];
        $parametros = [];

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'ar_estado = ?';
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['q'])) {
            $where[] = 'ar_nombre LIKE ?';
            $parametros[] = '%' . $filtros['q'] . '%';
        }

        $filas = $this->consultar('SELECT * FROM portal_acceso_rapido WHERE ' . implode(' AND ', $where), $parametros);

        $ids = $this->idsActivosEnOrden();
        $total = count($ids);
        $posiciones = [];
        foreach ($ids as $indice => $id) {
            $posiciones[$id] = $total - $indice;
        }

        foreach ($filas as &$fila) {
            $fila['posicion'] = $posiciones[(int) $fila['ar_id']] ?? 0;
            $fila['total_posiciones'] = $total;
        }
        unset($fila);

        // Activos primero (del número más alto al más bajo) y al final los desactivados,
        // del más nuevo al más antiguo.
        usort($filas, static function (array $a, array $b): int {
            $activoA = (int) $a['ar_estado'] === 1;
            $activoB = (int) $b['ar_estado'] === 1;

            if ($activoA !== $activoB) {
                return $activoA ? -1 : 1;
            }

            return $activoA
                ? (int) $b['posicion'] <=> (int) $a['posicion']
                : (int) $b['ar_id'] <=> (int) $a['ar_id'];
        });

        return $filas;
    }

    /**
     * Ids de los accesos ACTIVOS en el orden en que salen en el portal (el primero es el de
     * número más alto). Los que aún no tienen número (0, datos anteriores a este orden) se
     * tratan como los más nuevos. El portal público usa esta misma regla.
     *
     * @return int[]
     */
    private function idsActivosEnOrden(): array
    {
        $filas = $this->consultar(
            'SELECT ar_id FROM portal_acceso_rapido WHERE ar_estado = 1
             ORDER BY (ar_orden = 0) DESC, ar_orden DESC, ar_id DESC'
        );

        return array_map(static fn (array $f): int => (int) $f['ar_id'], $filas);
    }

    /** El primero de la lista recibida recibe el número más alto (N) y el último el 1. @param int[] $ids */
    private function guardarOrden(array $ids): void
    {
        $total = count($ids);

        foreach (array_values($ids) as $indice => $id) {
            $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = ? WHERE ar_id = ?', [$total - $indice, $id]);
        }
    }

    private function renumerar(): void
    {
        $this->guardarOrden($this->idsActivosEnOrden());
    }

    public function crear(string $nombre, string $link, string $icono): void
    {
        $this->ejecutar(
            'INSERT INTO portal_acceso_rapido (ar_nombre, ar_link, ar_icono, ar_orden, ar_estado) VALUES (?, ?, ?, 0, 0)',
            [$nombre, $link, $icono]
        );
    }

    public function actualizar(int $id, string $nombre, string $link, string $icono): void
    {
        $this->ejecutar(
            'UPDATE portal_acceso_rapido SET ar_nombre=?, ar_link=?, ar_icono=? WHERE ar_id=?',
            [$nombre, $link, $icono, $id]
        );
    }

    /**
     * Activar un acceso lo publica en el portal al instante: toma el número MÁS ALTO (sale
     * primero) y luego se puede mover con el combo de orden. Desactivarlo lo retira y los
     * demás se renumeran sin dejar hueco.
     */
    public function cambiarEstado(int $id, int $estado): void
    {
        $acceso = $this->consultarUna('SELECT ar_estado FROM portal_acceso_rapido WHERE ar_id = ? LIMIT 1', [$id]);

        if ($acceso === null || (int) $acceso['ar_estado'] === $estado) {
            return;
        }

        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            if ($estado === 1) {
                $this->renumerar();
                $total = count($this->idsActivosEnOrden());
                $this->ejecutar('UPDATE portal_acceso_rapido SET ar_estado = 1, ar_orden = ? WHERE ar_id = ?', [$total + 1, $id]);
            } else {
                $this->ejecutar('UPDATE portal_acceso_rapido SET ar_estado = 0, ar_orden = 0 WHERE ar_id = ?', [$id]);
                $this->renumerar();
            }

            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    public function eliminar(int $id): void
    {
        $acceso = $this->consultarUna('SELECT ar_estado FROM portal_acceso_rapido WHERE ar_id = ? LIMIT 1', [$id]);

        $this->ejecutar('DELETE FROM portal_acceso_rapido WHERE ar_id=?', [$id]);
        $this->ejecutar("DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_entidad_id = ?", [$id]);

        if ($acceso !== null && (int) $acceso['ar_estado'] === 1) {
            $this->renumerar();
        }
    }

    /**
     * Le asigna a un acceso activo el número $posicion (el más alto sale primero); los demás
     * se recorren para dejar la numeración continua.
     */
    public function cambiarOrden(int $id, int $posicion): void
    {
        $acceso = $this->consultarUna('SELECT ar_estado FROM portal_acceso_rapido WHERE ar_id = ? LIMIT 1', [$id]);

        if ($acceso === null || (int) $acceso['ar_estado'] !== 1) {
            throw new \RuntimeException('Solo se puede ordenar un acceso activo.');
        }

        $ids = array_values(array_filter($this->idsActivosEnOrden(), static fn (int $x): bool => $x !== $id));
        $total = count($ids) + 1;
        $destino = max(0, min($total - $posicion, count($ids)));
        array_splice($ids, $destino, 0, [$id]);

        $this->guardarOrden($ids);
    }
}
