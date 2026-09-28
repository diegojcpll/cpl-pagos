<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de ASEGURADORA ya lista para el JSON de la API. */
final class AseguradoraDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $abreviatura,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['aseg_id'],
            nombre: trim((string) ($fila['aseg_nombre'] ?? '')),
            abreviatura: trim((string) ($fila['aseg_abreviatura'] ?? '')),
            activo: (string) ($fila['aseg_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'abreviatura' => $this->abreviatura,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
