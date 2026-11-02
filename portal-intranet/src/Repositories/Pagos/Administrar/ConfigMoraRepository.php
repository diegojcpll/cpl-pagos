<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de config_mora: ajustes de mora (clave, valor, descripción y estado activo / inactivo). */
final class ConfigMoraRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT cfg_clave, cfg_valor, cfg_descripcion, cfg_estado FROM CONFIG_MORA ORDER BY cfg_clave');
    }

    /** @return array<string,mixed>|null */
    public function buscar(string $clave): ?array
    {
        return $this->consultarUna('SELECT cfg_clave, cfg_valor, cfg_descripcion, cfg_estado FROM CONFIG_MORA WHERE cfg_clave = ? LIMIT 1', [$clave]);
    }

    public function crear(string $clave, float $valor, ?string $descripcion): void
    {
        $this->ejecutar('INSERT INTO CONFIG_MORA (cfg_clave, cfg_valor, cfg_descripcion, cfg_estado) VALUES (?, ?, ?, 1)', [$clave, $valor, $descripcion]);
    }

    public function actualizar(string $clave, float $valor, ?string $descripcion): void
    {
        $this->ejecutar('UPDATE CONFIG_MORA SET cfg_valor = ?, cfg_descripcion = ? WHERE cfg_clave = ?', [$valor, $descripcion, $clave]);
    }

    public function cambiarEstado(string $clave, int $estado): void
    {
        $this->ejecutar('UPDATE CONFIG_MORA SET cfg_estado = ? WHERE cfg_clave = ?', [$estado, $clave]);
    }

    public function eliminar(string $clave): void
    {
        $this->ejecutar('DELETE FROM CONFIG_MORA WHERE cfg_clave = ?', [$clave]);
    }
}
