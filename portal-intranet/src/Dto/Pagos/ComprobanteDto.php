<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos;

/** Representa una fila de COMPROBANTE_DE_PAGO para el JSON de la API. */
final class ComprobanteDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly string $tcpId,
        public readonly string $tipoNombre,
        public readonly string $serie,
        public readonly string $correlativo,
        public readonly string $fechaEmision,
        public readonly float $gravado,
        public readonly float $inafecto,
        public readonly float $igv,
        public readonly float $total,
        public readonly string $observacion,
        public readonly string $estado,
        public readonly string $receptor = '',
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $timestamp = !empty($fila['cp_fecha_emision']) ? strtotime((string) $fila['cp_fecha_emision']) : false;

        return new self(
            id: (int) $fila['cp_id'],
            perId: (int) $fila['per_id'],
            tcpId: (string) $fila['tcp_id'],
            tipoNombre: trim((string) ($fila['tcp_nombre'] ?? '')),
            serie: trim((string) ($fila['cp_serie'] ?? '')),
            correlativo: trim((string) ($fila['cp_numero_correlativo'] ?? '')),
            fechaEmision: $timestamp !== false ? date('d/m/Y', $timestamp) : '',
            gravado: (float) ($fila['cp_total_gravado'] ?? 0),
            inafecto: (float) ($fila['cp_total_inafecto'] ?? 0),
            igv: (float) ($fila['cp_igv'] ?? 0),
            total: (float) ($fila['cp_total'] ?? 0),
            observacion: trim((string) ($fila['cp_observacion'] ?? '')),
            estado: (string) ($fila['cp_estado_sunat'] ?? 'E'),
            receptor: trim((string) ($fila['receptor'] ?? '')),
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'cp_id' => $this->id,
            'per_id' => $this->perId,
            'receptor' => $this->receptor,
            'tcp_id' => $this->tcpId,
            'tipo_nombre' => $this->tipoNombre,
            'serie' => $this->serie,
            'correlativo' => $this->correlativo,
            'numero' => $this->serie . '-' . $this->correlativo,
            'fecha_emision' => $this->fechaEmision,
            'gravado' => $this->gravado,
            'inafecto' => $this->inafecto,
            'igv' => $this->igv,
            'total' => $this->total,
            'observacion' => $this->observacion,
            'estado' => $this->estado,
            'vigente' => $this->estado === 'E',
            'estado_texto' => $this->estado === 'E' ? 'Vigente' : 'Anulado',
        ];
    }
}
