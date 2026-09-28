<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Administrar;

/** Representa una fila de TIPO_COMPROBANTE_DE_PAGO ya lista para el JSON de la API. */
final class TipoComprobanteDto
{
    public function __construct(
        public readonly string $id,
        public readonly string $nombre,
        public readonly string $abreviatura,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: trim((string) $fila['tcp_id']),
            nombre: trim((string) ($fila['tcp_nombre'] ?? '')),
            abreviatura: trim((string) ($fila['tcp_abreviatura'] ?? '')),
            activo: (string) ($fila['tcp_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'tcp_id' => $this->id,
            'tcp_nombre' => $this->nombre,
            'tcp_abreviatura' => $this->abreviatura,
            'tcp_estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
