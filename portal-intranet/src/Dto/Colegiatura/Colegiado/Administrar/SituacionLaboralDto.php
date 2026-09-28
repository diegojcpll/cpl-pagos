<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de SITUACION_LABORAL ya lista para el JSON de la API. */
final class SituacionLaboralDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['sl_id'],
            nombre: trim((string) ($fila['sl_nombre'] ?? '')),
            activo: (string) ($fila['sl_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
