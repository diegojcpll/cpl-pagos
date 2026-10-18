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
        public readonly int $min = 1,
        public readonly int $max = 20,
        public readonly bool $soloNumeros = false,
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
            min: (int) ($fila['tipo_dociden_long_min'] ?? 1),
            max: (int) ($fila['tipo_dociden_long_max'] ?? 20),
            soloNumeros: (string) ($fila['tipo_dociden_solo_numeros'] ?? '0') === '1',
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
            'tipo_dociden_long_min' => $this->min,
            'tipo_dociden_long_max' => $this->max,
            'tipo_dociden_solo_numeros' => $this->soloNumeros ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
