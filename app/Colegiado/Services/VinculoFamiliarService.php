<?php

declare(strict_types=1);

namespace App\Colegiado\Services;

use App\Colegiado\Dto\VinculoFamiliarDto;
use App\Colegiado\Repositories\VinculoFamiliarRepository;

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
