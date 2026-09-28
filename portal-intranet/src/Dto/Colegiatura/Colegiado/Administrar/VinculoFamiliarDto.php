<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de vinculo_familiar ya lista para el JSON de la API. */
final class VinculoFamiliarDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $descripcion,
        public readonly int $estado,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) ($fila['id'] ?? 0),
            descripcion: trim((string) ($fila['descripcion'] ?? '')),
            estado: (int) ($fila['estado'] ?? 0),
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
        ];
    }
}
