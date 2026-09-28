<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar;

/**
 * Representa una fila de NACIONALIDAD ya lista para el JSON de la API.
 * A diferencia de los demás catálogos, la clave real es nac_nombre (no
 * nac_id, que en realidad es el código ISO numérico del país).
 */
final class NacionalidadDto
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $codigo,
        public readonly string $abrev3,
        public readonly string $abrev2,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            nombre: trim((string) ($fila['nac_nombre'] ?? '')),
            codigo: trim((string) ($fila['nac_id'] ?? '')),
            abrev3: strtoupper(trim((string) ($fila['nac_abrev_3_dig'] ?? ''))),
            abrev2: strtoupper(trim((string) ($fila['nac_abrev_2_dig'] ?? ''))),
            activo: (string) ($fila['nac_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'abrev_3' => $this->abrev3,
            'abrev_2' => $this->abrev2,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
