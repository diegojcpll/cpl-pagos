<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de CENTRO_LABORAL (con su ubigeo) para el JSON de la API. */
final class CentroLaboralDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $ruc,
        public readonly string $ubigeoId,
        public readonly string $ubicacion,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $ubicacion = implode(', ', array_filter([
            trim((string) ($fila['ubigeo_dep'] ?? '')),
            trim((string) ($fila['ubigeo_prov'] ?? '')),
            trim((string) ($fila['ubigeo_dis'] ?? '')),
        ], static fn (string $valor): bool => $valor !== ''));

        return new self(
            id: (int) $fila['cl_id'],
            nombre: trim((string) ($fila['cl_nombre'] ?? '')),
            ruc: trim((string) ($fila['cl_ruc'] ?? '')),
            ubigeoId: trim((string) ($fila['ubigeo_id'] ?? '')),
            ubicacion: $ubicacion,
            activo: (string) ($fila['cl_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'ruc' => $this->ruc,
            'ubigeoId' => $this->ubigeoId,
            'ubicacion' => $this->ubicacion,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
