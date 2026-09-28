<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiado\Administrar;

/** Representa una fila de REDES_SOCIALES ya lista para el JSON de la API. */
final class RedSocialDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $abreviatura,
        public readonly string $uso,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['rs_id'],
            nombre: trim((string) ($fila['rs_nombre'] ?? '')),
            abreviatura: trim((string) ($fila['rs_abreviatura'] ?? '')),
            uso: trim((string) ($fila['rs_uso'] ?? '')),
            activo: (string) ($fila['rs_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'abreviatura' => $this->abreviatura,
            'uso' => $this->uso,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
