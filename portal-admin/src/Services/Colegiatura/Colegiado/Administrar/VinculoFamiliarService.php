<?php

declare(strict_types=1);

namespace PortalAdmin\Services\Colegiatura\Colegiado\Administrar;

use PortalAdmin\Dto\Colegiatura\Colegiado\Administrar\VinculoFamiliarDto;
use PortalAdmin\Repositories\Colegiatura\Colegiado\Administrar\VinculoFamiliarRepository;

/** Único uso: listar. No hay reglas que orquestar todavía. */
final class VinculoFamiliarService
{
    public function __construct(private readonly VinculoFamiliarRepository $repositorio)
    {
    }

    /** @return VinculoFamiliarDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): VinculoFamiliarDto => VinculoFamiliarDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }
}
