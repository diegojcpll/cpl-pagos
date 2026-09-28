<?php
/**
 * PROPOSITO: Único lugar con SQL de los permisos por cargo
 * (tablas CARGO, permiso y cargo_permiso).
 */
declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PDO;
use PortalIntranet\Repositories\BaseRepository;

final class PermisoRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function cargos(): array
    {
        return $this->getConnection()->query(
            'SELECT cargo_id, cargo_nombre, cargo_abreviatura, cargo_estado FROM CARGO ORDER BY cargo_nombre'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cargoExiste(int $cargoId): bool
    {
        $stmt = $this->getConnection()->prepare('SELECT 1 FROM CARGO WHERE cargo_id = ?');
        $stmt->execute([$cargoId]);

        return (bool) $stmt->fetchColumn();
    }

    /** @return array<int,array<string,mixed>> permisos concedidos al cargo */
    public function asignados(int $cargoId): array
    {
        $stmt = $this->getConnection()->prepare(
            'SELECT p.perm_id, p.mod_key, p.perm_key, p.perm_label
             FROM cargo_permiso cp
             INNER JOIN permiso p ON p.perm_id = cp.perm_id
             WHERE cp.cargo_id = ? AND cp.allow = 1'
        );
        $stmt->execute([$cargoId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Deja al cargo exactamente con esos permisos. Debe ejecutarse dentro de
     * una transacción (el Service la abre).
     *
     * @param array<int,array{mod:string,perm:string,label:string}> $permisos
     */
    public function reemplazar(int $cargoId, array $permisos): void
    {
        $pdo = $this->getConnection();

        $pdo->prepare('DELETE FROM cargo_permiso WHERE cargo_id = ?')->execute([$cargoId]);

        if ($permisos === []) {
            return;
        }

        // Los permisos que aún no existen en la tabla `permiso` se crean
        // (mod_key + perm_key es único: INSERT IGNORE no duplica).
        $insertar = $pdo->prepare('INSERT IGNORE INTO permiso (mod_key, perm_key, perm_label) VALUES (?, ?, ?)');

        foreach ($permisos as $permiso) {
            $insertar->execute([$permiso['mod'], $permiso['perm'], $permiso['label']]);
        }

        $pares = implode(',', array_fill(0, count($permisos), '(?,?)'));
        $parametros = [];

        foreach ($permisos as $permiso) {
            array_push($parametros, $permiso['mod'], $permiso['perm']);
        }

        $ids = $pdo->prepare("SELECT perm_id FROM permiso WHERE (mod_key, perm_key) IN ($pares)");
        $ids->execute($parametros);

        $conceder = $pdo->prepare('INSERT INTO cargo_permiso (cargo_id, perm_id, allow) VALUES (?, ?, 1)');

        foreach ($ids->fetchAll(PDO::FETCH_COLUMN) as $permId) {
            $conceder->execute([$cargoId, (int) $permId]);
        }
    }
}
