<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar;

/**
 * Representa una fila filtrada de TIPO_TRAMITE (solo los que generan una
 * constancia descargable) ya lista para el JSON de la API.
 */
final class ConfigConstanciaDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly string $monto,
        public readonly int $numeroDescargas,
        public readonly int $estado,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['tit_id'],
            nombre: (string) $fila['tit_nombre'],
            monto: number_format((float) $fila['tit_monto'], 2, '.', ''),
            numeroDescargas: (int) $fila['tit_numero_descargas'],
            estado: (int) $fila['tit_estado'],
        );
    }

    /**
     * Clasificación de despliegue derivada del nombre -- replica
     * EXACTAMENTE la lógica de portal-colegiado/habilidad/
     * constancia_pdf.php para que ambas pantallas coincidan.
     */
    public function tipoDocumento(): string
    {
        $nombreLower = mb_strtolower($this->nombre, 'UTF-8');

        if (str_contains($nombreLower, 'adeudo')) {
            return 'Constancia de no adeudo';
        }

        if (str_contains($nombreLower, 'habilidad') || str_contains($nombreLower, 'certificado')) {
            return 'Constancia de habilidad';
        }

        return 'Constancia';
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'tit_id' => $this->id,
            'tit_nombre' => $this->nombre,
            'tipo_documento' => $this->tipoDocumento(),
            'tit_monto' => $this->monto,
            'tit_numero_descargas' => $this->numeroDescargas,
            'tit_estado' => $this->estado,
        ];
    }
}
