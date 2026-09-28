<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar;

/** Representa una fila de ESTADO_HABILITACION ya lista para el JSON de la API. */
final class EstadoHabilitacionDto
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
            id: (int) $fila['esthab_id'],
            nombre: trim((string) ($fila['esthab_nombre'] ?? '')),
            abreviatura: strtoupper(trim((string) ($fila['esthab_abreviatura'] ?? ''))),
            activo: (string) ($fila['esthab_estado'] ?? '0') === '1',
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
