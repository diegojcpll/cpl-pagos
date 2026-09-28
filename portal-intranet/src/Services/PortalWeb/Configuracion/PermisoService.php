<?php
/**
 * PROPOSITO: Reglas de negocio de "Asignar permisos".
 * Orquesta Catálogo + Validator + Repository. No conoce HTTP ni escribe SQL.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\ActorPermisosDto;
use PortalIntranet\Dto\PortalWeb\Configuracion\PermisosCargoDto;
use PortalIntranet\Repositories\PortalWeb\Configuracion\PermisoRepository;
use PortalIntranet\Validators\PortalWeb\Configuracion\PermisoValidator;
use PortalIntranet\Validators\ValidationException;

final class PermisoService
{
    public function __construct(
        private readonly PermisoRepository $repository = new PermisoRepository(),
        private readonly PermisoCatalogoService $catalogo = new PermisoCatalogoService(),
        private readonly PermisoValidator $validator = new PermisoValidator()
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function cargos(): array
    {
        return $this->repository->cargos();
    }

    /** @return array<int,array<string,mixed>> */
    public function catalogo(): array
    {
        return $this->catalogo->catalogo();
    }

    /** @return array<int,array<string,mixed>> */
    public function asignados(int $cargoId): array
    {
        $this->validator->idCargo($cargoId);

        if (!$this->repository->cargoExiste($cargoId)) {
            throw new ValidationException('El cargo no existe');
        }

        return $this->repository->asignados($cargoId);
    }

    /**
     * Lo que este usuario puede hacer en la pantalla: la interfaz lo usa para
     * bloquear lo que el servidor de todos modos rechazaría.
     *
     * @return array{acceso_total:bool,cargos_bloqueados:int[],permisos:array<string,string[]>}
     */
    public function contexto(ActorPermisosDto $actor): array
    {
        $propios = [];

        if (!$actor->accesoTotal) {
            foreach ($actor->permisos as $modulo => $acciones) {
                $propios[(string) $modulo] = array_map('strval', array_keys((array) $acciones));
            }
        }

        $bloqueados = [];

        if (!$actor->accesoTotal) {
            $bloqueados = array_values(array_unique(array_merge([ActorPermisosDto::CARGO_ACCESO_TOTAL], $actor->cargosPropios)));
        }

        return ['acceso_total' => $actor->accesoTotal, 'cargos_bloqueados' => $bloqueados, 'permisos' => $propios];
    }

    /** @param array<string,mixed> $datos */
    public function guardar(array $datos, ActorPermisosDto $actor): void
    {
        $dto = PermisosCargoDto::desdeArray($datos);
        $permisos = $this->validator->permisos($dto, $this->catalogo->permitidos());

        $this->repository->transaccion(function () use ($dto, $permisos, $actor): void {
            if (!$this->repository->cargoExiste($dto->cargoId)) {
                throw new ValidationException('El cargo no existe');
            }

            $this->validator->autorizar($actor, $dto->cargoId, $this->repository->asignados($dto->cargoId), $permisos);

            $this->repository->reemplazar($dto->cargoId, $permisos);
        });
    }
}
