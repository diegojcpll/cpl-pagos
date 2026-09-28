<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\ColegiadoSelectRepository;

/** Orquesta los catálogos de Colegiado/Cargo/Periodo para el Consejo Directivo. */
final class ColegiadoSelectService
{
    public function __construct(private readonly ColegiadoSelectRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        return $this->repositorio->listarColegiados();
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCargos(): array
    {
        return $this->repositorio->listarCargos();
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPeriodos(): array
    {
        return $this->repositorio->listarPeriodos();
    }
}
