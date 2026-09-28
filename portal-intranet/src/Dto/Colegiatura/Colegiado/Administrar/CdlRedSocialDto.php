<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de CDL_REDES_SOCIALES (enlace colegio -> red social) ya lista para el JSON de la API. */
final class CdlRedSocialDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $cdlId,
        public readonly string $cdlNombre,
        public readonly int $rsId,
        public readonly string $rsNombre,
        public readonly string $enlace,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['cdlrs_id'],
            cdlId: (int) $fila['cdl_id'],
            cdlNombre: trim((string) ($fila['cdl_nombre'] ?? '')),
            rsId: (int) $fila['rs_id'],
            rsNombre: trim((string) ($fila['rs_nombre'] ?? '')),
            enlace: trim((string) ($fila['cdlrs_enlace'] ?? '')),
            activo: (string) ($fila['cdlrs_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'cdlId' => $this->cdlId,
            'cdlNombre' => $this->cdlNombre,
            'rsId' => $this->rsId,
            'rsNombre' => $this->rsNombre,
            'enlace' => $this->enlace,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
