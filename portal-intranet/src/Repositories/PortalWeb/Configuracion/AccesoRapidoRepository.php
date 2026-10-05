<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;
use Throwable;

/**
 * Acceso a datos de portal_acceso_rapido. Devuelve filas crudas
 * (ar_id, ar_nombre, ar_link, ar_icono, ar_orden, ar_estado,
 * hs_orden_ui) tal cual las espera Banners_AccesosRapidos.js.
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
            $where[] = 'a.ar_estado = ?';
            $parametros[] = $filtros['estado'];
        }

        if (!empty($filtros['q'])) {
            $where[] = 'a.ar_nombre LIKE ?';
            $parametros[] = '%' . $filtros['q'] . '%';
        }

        // Sumamos +1 a hs_orden para que el 0,1,2,3 de la BD sea 1,2,3,4
        // en la interfaz, y el 0 (guion) se muestre como 1 pero sin
        // afectar el orden real en la BD.
        $sql = 'SELECT a.*, (hs.hs_orden + 1) AS hs_orden_ui
                FROM portal_acceso_rapido a
                LEFT JOIN portal_home_seleccion hs
                       ON a.ar_id = hs.hs_entidad_id AND hs.hs_entidad = \'acceso_rapido\'
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY hs.hs_orden IS NULL, hs.hs_orden DESC, a.ar_id DESC';

        $filas = $this->consultar($sql, $parametros);
        $ocupados = count($this->idsConLugar());

        foreach ($filas as &$fila) {
            $fila['total_lugares'] = $ocupados;
        }
        unset($fila);

        return $filas;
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

    /** Máximo de accesos rápidos publicados a la vez (los 4 lugares de la página de inicio). */
    private const MAX_LUGARES = 4;

    /**
     * Ids de los accesos que tienen lugar en el portal, del lugar MÁS ALTO al más bajo (el
     * primero de la lista es el que sale primero en el portal público).
     *
     * @return int[]
     */
    private function idsConLugar(): array
    {
        $filas = $this->consultar(
            "SELECT hs_entidad_id FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' ORDER BY hs_orden DESC"
        );

        return array_map(static fn (array $f): int => (int) $f['hs_entidad_id'], $filas);
    }

    /**
     * Guarda los lugares a partir de la lista recibida (en orden de aparición): el primero
     * recibe el lugar más alto (N) y el último el 1. Los lugares quedan seguidos, sin huecos.
     * Es la única fuente del orden: lo lee el portal público y la página de inicio.
     *
     * @param int[] $ids
     */
    private function guardarLugares(array $ids): void
    {
        $hcId = $this->consultarUna("SELECT hc_id FROM portal_home_config WHERE hc_seccion = 'accesos_rapidos' LIMIT 1");

        if ($hcId === null) {
            throw new \RuntimeException('No existe configuración para accesos_rapidos en portal_home_config');
        }

        $this->ejecutar("DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido'");
        $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = 0');

        $total = count($ids);
        foreach (array_values($ids) as $indice => $id) {
            $lugar = $total - $indice; // 1..N

            $this->ejecutar(
                "INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, 'acceso_rapido', ?, ?)",
                [(int) $hcId['hc_id'], $id, $lugar - 1]
            );
            $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = ? WHERE ar_id = ?', [$lugar, $id]);
        }
    }

    private function enTransaccion(callable $accion): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $accion();
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $error;
        }
    }

    /**
     * Activar un acceso lo publica en el portal al instante: toma el lugar MÁS ALTO (sale
     * primero) y luego se puede mover con el combo. Si ya están los 4 lugares ocupados queda
     * activo pero sin lugar hasta que se libere uno. Desactivarlo libera su lugar y los demás
     * se recorren sin dejar hueco.
     */
    public function cambiarEstado(int $id, int $estado): void
    {
        $this->enTransaccion(function () use ($id, $estado): void {
            $this->ejecutar('UPDATE portal_acceso_rapido SET ar_estado = ? WHERE ar_id = ?', [$estado, $id]);

            $ids = array_values(array_filter($this->idsConLugar(), static fn (int $x): bool => $x !== $id));
            $teniaLugar = count($ids) !== count($this->idsConLugar());

            if ($estado === 1) {
                if (!$teniaLugar && count($ids) < self::MAX_LUGARES) {
                    array_unshift($ids, $id);
                } elseif ($teniaLugar) {
                    return;
                }
            }

            $this->guardarLugares($ids);
        });
    }

    public function eliminar(int $id): void
    {
        $this->enTransaccion(function () use ($id): void {
            $this->ejecutar('DELETE FROM portal_acceso_rapido WHERE ar_id=?', [$id]);
            $this->guardarLugares(array_values(array_filter($this->idsConLugar(), static fn (int $x): bool => $x !== $id)));
        });
    }

    /**
     * Le asigna a un acceso ACTIVO el lugar $lugar (1..4; el más alto sale primero) y los
     * demás se recorren para dejar los lugares seguidos. Con $lugar = 0 le quita el lugar.
     * Si ya hay 4 accesos publicados, uno sin lugar no puede entrar hasta que se libere otro.
     */
    public function cambiarOrden(int $id, int $lugar): void
    {
        $this->enTransaccion(function () use ($id, $lugar): void {
            $acceso = $this->consultarUna('SELECT ar_estado FROM portal_acceso_rapido WHERE ar_id = ? LIMIT 1', [$id]);

            if ($acceso === null || (int) $acceso['ar_estado'] !== 1) {
                throw new \RuntimeException('Solo se puede ordenar un acceso activo.');
            }

            $ids = array_values(array_filter($this->idsConLugar(), static fn (int $x): bool => $x !== $id));

            if ($lugar >= 1) {
                if (count($ids) >= self::MAX_LUGARES) {
                    throw new \RuntimeException('Ya hay 4 accesos publicados. Quita uno para poder ordenar este.');
                }

                $total = count($ids) + 1;
                $destino = max(0, min($total - $lugar, count($ids)));
                array_splice($ids, $destino, 0, [$id]);
            }

            $this->guardarLugares($ids);
        });
    }
}
