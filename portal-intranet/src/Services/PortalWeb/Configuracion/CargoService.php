<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\CargoRepository;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio para CARGO. Mensajes preservados 1:1 respecto a api/cargos.php. */
final class CargoService
{
    public function __construct(private readonly CargoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->repositorio->listar();
    }

    public function crear(string $nombre, ?string $abreviatura, int $estado): int
    {
        if ($nombre === '') {
            throw new ValidationException([], 'El nombre del cargo es obligatorio');
        }

        return $this->repositorio->crear($nombre, $abreviatura, $estado);
    }

    public function actualizar(int $id, string $nombre, ?string $abreviatura, int $estado): void
    {
        if ($id <= 0 || $nombre === '') {
            throw new ValidationException([], 'ID y nombre son obligatorios');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura, $estado);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido');
        }

        if ($this->repositorio->contarUsuariosAsignados($id) > 0) {
            throw new ValidationException([], 'No se puede eliminar el cargo porque tiene usuarios asignados.');
        }

        $this->repositorio->eliminar($id);
    }

    /** @param array<int,int|string> $usuarios */
    public function asignarUsuarios(int $cargoId, array $usuarios): void
    {
        if ($cargoId <= 0 || $usuarios === []) {
            throw new ValidationException([], 'Cargo y lista de usuarios requeridos');
        }

        $this->repositorio->asignarUsuarios($cargoId, $usuarios);
    }

    /** @param array<int,int|string> $cargos */
    public function sincronizarRolesUsuario(int $usuId, array $cargos): void
    {
        if ($usuId <= 0) {
            throw new ValidationException([], 'Datos insuficientes');
        }

        $this->repositorio->sincronizarRolesUsuario($usuId, $cargos);
    }
}
