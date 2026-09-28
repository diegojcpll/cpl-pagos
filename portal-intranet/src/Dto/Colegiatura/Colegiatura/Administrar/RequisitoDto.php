<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar;

/** Representa una fila de REQUISITO ya lista para el JSON de la API. */
final class RequisitoDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombreWeb,
        public readonly string $nombreApp,
        public readonly string $abreviatura,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['req_id'],
            nombreWeb: trim((string) ($fila['req_nombre_web'] ?? '')),
            nombreApp: trim((string) ($fila['req_nombre_app'] ?? '')),
            abreviatura: trim((string) ($fila['req_abreviatura'] ?? '')),
            activo: (string) ($fila['req_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre_web' => $this->nombreWeb,
            'nombre_app' => $this->nombreApp,
            'abreviatura' => $this->abreviatura,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
