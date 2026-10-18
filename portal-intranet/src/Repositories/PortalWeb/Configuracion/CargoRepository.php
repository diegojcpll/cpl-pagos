<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;
use Throwable;

/**
 * Acceso a datos de CARGO y su cruce usuario_cargo. Devuelve filas
 * crudas (cargo_id, cargo_nombre, cargo_abreviatura, cargo_estado) tal
 * cual las espera Roles.php -- sin normalizar.
 */
final class CargoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT cargo_id, cargo_nombre, cargo_abreviatura, cargo_estado FROM CARGO ORDER BY cargo_nombre');
    }

    public function crear(string $nombre, ?string $abreviatura, int $estado): int
    {
        $this->ejecutar(
            'INSERT INTO CARGO (cargo_nombre, cargo_abreviatura, cargo_estado) VALUES (?, ?, ?)',
            [$nombre, $abreviatura, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, ?string $abreviatura, int $estado): void
    {
        $this->ejecutar(
            'UPDATE CARGO SET cargo_nombre = ?, cargo_abreviatura = ?, cargo_estado = ? WHERE cargo_id = ?',
            [$nombre, $abreviatura, $estado, $id]
        );
    }

    public function contarUsuariosAsignados(int $id): int
    {
        return $this->contarRelaciones('usuario_cargo', 'cargo_id', $id);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM CARGO WHERE cargo_id = ?', [$id]);
    }

    /** @param array<int,int|string> $usuarios */
    public function asignarUsuarios(int $cargoId, array $usuarios): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('INSERT IGNORE INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)');

            foreach ($usuarios as $usuId) {
                $stmt->execute([$usuId, $cargoId]);
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    /** @param array<int,int|string> $cargos */
    public function sincronizarRolesUsuario(int $usuId, array $cargos): void
    {
        $pdo = $this->conexion();
        $pdo->beginTransaction();

        try {
            // Se quitan solo los cargos desmarcados y se agregan los nuevos: así los que ya tenía conservan su
            // disponibilidad («siempre» o por fechas) en vez de reiniciarse.
            $cargos = array_values(array_unique(array_map('intval', $cargos)));

            if ($cargos === []) {
                $this->ejecutar('DELETE FROM usuario_cargo WHERE usu_id = ?', [$usuId]);
            } else {
                $marcas = implode(',', array_fill(0, count($cargos), '?'));
                $this->ejecutar("DELETE FROM usuario_cargo WHERE usu_id = ? AND cargo_id NOT IN ($marcas)", array_merge([$usuId], $cargos));

                $stmt = $pdo->prepare('INSERT IGNORE INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)');

                foreach ($cargos as $cargoId) {
                    $stmt->execute([$usuId, $cargoId]);
                }
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
