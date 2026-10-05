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
                ORDER BY hs.hs_orden IS NULL, hs.hs_orden ASC, a.ar_id DESC';

        return $this->consultar($sql, $parametros);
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
     * Activar un acceso lo publica en el portal al instante: toma el primer lugar libre
     * (1 a 4) de la página de inicio, y luego se puede mover con el combo de orden. Si
     * ya están los 4 lugares ocupados queda activo pero sin lugar hasta que se libere uno.
     * Desactivarlo libera su lugar.
     */
    public function cambiarEstado(int $id, int $estado): void
    {
        $this->ejecutar('UPDATE portal_acceso_rapido SET ar_estado = ? WHERE ar_id = ?', [$estado, $id]);

        if ($estado !== 1) {
            $this->cambiarOrden($id, 0);

            return;
        }

        $yaTieneLugar = $this->consultarUna(
            "SELECT hs_id FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_entidad_id = ? LIMIT 1",
            [$id]
        );

        if ($yaTieneLugar !== null) {
            return;
        }

        $ocupados = array_map(
            static fn (array $f): int => (int) $f['hs_orden'],
            $this->consultar("SELECT hs_orden FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido'")
        );

        for ($lugar = 0; $lugar < 4; $lugar++) {
            if (!in_array($lugar, $ocupados, true)) {
                $this->cambiarOrden($id, $lugar + 1);

                return;
            }
        }
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM portal_acceso_rapido WHERE ar_id=?', [$id]);
    }

    /**
     * Reordena un acceso rápido en la selección de home (1..4, el 0 es
     * "sin seleccionar"/guion). Misma mecánica transaccional que ya
     * tenía api/banners_accesos.php: limpia el historial de este id,
     * libera el slot destino si estaba ocupado, y solo si $ordenUi está
     * en 1..4 inserta la nueva selección.
     */
    public function cambiarOrden(int $id, int $ordenUi): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $stmtHc = $pdo->prepare("SELECT hc_id FROM portal_home_config WHERE hc_seccion = 'accesos_rapidos' LIMIT 1");
            $stmtHc->execute();
            $hcId = $stmtHc->fetchColumn();

            if (!$hcId) {
                throw new \RuntimeException('No existe configuración para accesos_rapidos en portal_home_config');
            }

            $this->ejecutar(
                "DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_entidad_id = ?",
                [$id]
            );
            $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = 0 WHERE ar_id = ?', [$id]);

            if ($ordenUi >= 1 && $ordenUi <= 4) {
                $ordenDb = $ordenUi - 1;

                $this->ejecutar(
                    "DELETE FROM portal_home_seleccion WHERE hs_entidad = 'acceso_rapido' AND hs_orden = ?",
                    [$ordenDb]
                );
                $this->ejecutar(
                    "INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, 'acceso_rapido', ?, ?)",
                    [$hcId, $id, $ordenDb]
                );
                $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = 0 WHERE ar_orden = ?', [$ordenUi]);
                $this->ejecutar('UPDATE portal_acceso_rapido SET ar_orden = ? WHERE ar_id = ?', [$ordenUi, $id]);
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
