<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Administrar;

/** Representa una fila de TIPO_DOC_IDENTIDAD ya lista para el JSON de la API. */
final class TipoDocumentoDto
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
            id: trim((string) $fila['tipo_dociden_id']),
            nombre: trim((string) ($fila['tipo_dociden_nombre'] ?? '')),
            abreviatura: trim((string) ($fila['tipo_dociden_abreviatura'] ?? '')),
            activo: (string) ($fila['tipo_dociden_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'tipo_dociden_id' => $this->id,
            'tipo_dociden_nombre' => $this->nombre,
            'tipo_dociden_abreviatura' => $this->abreviatura,
            'tipo_dociden_estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
