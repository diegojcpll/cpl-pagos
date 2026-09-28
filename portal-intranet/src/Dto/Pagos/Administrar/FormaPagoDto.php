<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Administrar;

/** Representa una fila de FORMA_DE_PAGO ya lista para el JSON de la API. */
final class FormaPagoDto
{
    public function __construct(
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            codigo: trim((string) $fila['fp_codigo']),
            nombre: trim((string) ($fila['fp_nombre'] ?? '')),
            activo: (string) ($fila['fp_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'fp_codigo' => $this->codigo,
            'fp_nombre' => $this->nombre,
            'fp_estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
