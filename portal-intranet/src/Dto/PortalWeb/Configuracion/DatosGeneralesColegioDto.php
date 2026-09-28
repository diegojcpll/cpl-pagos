<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\PortalWeb\Configuracion;

/** Fila única de CDL_DATOS_GENERALES (identidad legal), lista para el JSON de la API. */
final class DatosGeneralesColegioDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $ruc,
        public readonly string $razonSocial,
        public readonly string $nombre,
        public readonly string $registroPj,
        public readonly ?string $fechaFundacion,
        public readonly bool $activo,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['cdl_id'],
            ruc: trim((string) ($fila['cdl_ruc'] ?? '')),
            razonSocial: trim((string) ($fila['cdl_razon_social_sunat'] ?? '')),
            nombre: trim((string) ($fila['cdl_nombre'] ?? '')),
            registroPj: trim((string) ($fila['cdl_registro_pj'] ?? '')),
            fechaFundacion: $fila['cdl_fecha_fundacion'] ?? null,
            activo: (string) ($fila['cdl_estado'] ?? '0') === '1',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'ruc' => $this->ruc,
            'razonSocial' => $this->razonSocial,
            'nombre' => $this->nombre,
            'registroPj' => $this->registroPj,
            'fechaFundacion' => $this->fechaFundacion,
            'estado' => $this->activo ? '1' : '0',
            'estado_texto' => $this->activo ? 'Activo' : 'Inactivo',
        ];
    }
}
