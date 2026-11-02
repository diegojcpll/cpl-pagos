<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Administrar;

/** Representa una fila de CONCEPTO_COBRO (con su regla del Estatuto, si tiene) ya lista para el JSON de la API. */
final class ConceptoCobroDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $codigo,
        public readonly string $nombre,
        public readonly string $descripcion,
        public readonly bool $afectoIgv,
        public readonly bool $activo,
        public readonly bool $tieneRegla = false,
        public readonly ?float $pctUit = null,
        public readonly ?float $pctNacional = null,
        public readonly string $baseLegal = '',
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['conc_id'],
            codigo: trim((string) ($fila['conc_codigo'] ?? '')),
            nombre: trim((string) ($fila['conc_nombre'] ?? '')),
            descripcion: trim((string) ($fila['conc_descripcion'] ?? '')),
            afectoIgv: (string) ($fila['conc_afecto_igv'] ?? '0') === '1',
            activo: (string) ($fila['conc_estado'] ?? '0') === '1',
            tieneRegla: !empty($fila['rg_conc_id']),
            pctUit: isset($fila['rg_pct_uit']) ? (float) $fila['rg_pct_uit'] : null,
            pctNacional: isset($fila['rg_pct_nacional']) ? (float) $fila['rg_pct_nacional'] : null,
            baseLegal: trim((string) ($fila['rg_base'] ?? '')),
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'conc_id' => $this->id,
            'conc_codigo' => $this->codigo,
            'conc_nombre' => $this->nombre,
            'conc_descripcion' => $this->descripcion,
            'conc_afecto_igv' => $this->afectoIgv ? '1' : '0',
            'conc_estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
            'tiene_regla' => $this->tieneRegla,
            'rg_pct_uit' => $this->pctUit,
            'rg_pct_nacional' => $this->pctNacional,
            'rg_base' => $this->baseLegal,
        ];
    }
}
