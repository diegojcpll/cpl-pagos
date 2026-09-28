<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos;

/** Representa una fila de DEUDA (con el nombre del concepto) para el JSON de la API. */
final class DeudaDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly int $concId,
        public readonly ?int $insId,
        public readonly string $concepto,
        public readonly string $descripcion,
        public readonly float $montoOriginal,
        public readonly float $saldo,
        public readonly string $fechaGeneracion,
        public readonly string $fechaVencimiento,
        public readonly bool $pendiente,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['deu_id'],
            perId: (int) $fila['per_id'],
            concId: (int) $fila['conc_id'],
            insId: isset($fila['ins_id']) && $fila['ins_id'] !== null ? (int) $fila['ins_id'] : null,
            concepto: trim((string) ($fila['conc_nombre'] ?? '')),
            descripcion: trim((string) ($fila['deu_descripcion'] ?? '')),
            montoOriginal: (float) ($fila['deu_monto_original'] ?? 0),
            saldo: (float) ($fila['deu_saldo'] ?? 0),
            fechaGeneracion: self::formatearFecha($fila['deu_fecha_generacion'] ?? null),
            fechaVencimiento: self::formatearFecha($fila['deu_fecha_vencimiento'] ?? null),
            pendiente: (float) ($fila['deu_saldo'] ?? 0) > 0.0,
        );
    }

    private static function formatearFecha(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $timestamp = strtotime($fecha);

        return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'deu_id' => $this->id,
            'per_id' => $this->perId,
            'conc_id' => $this->concId,
            'ins_id' => $this->insId,
            'concepto' => $this->concepto,
            'deu_descripcion' => $this->descripcion,
            'deu_monto_original' => $this->montoOriginal,
            'deu_saldo' => $this->saldo,
            'fecha_generacion' => $this->fechaGeneracion,
            'fecha_vencimiento' => $this->fechaVencimiento,
            'pendiente' => $this->pendiente,
            'estado_texto' => $this->pendiente ? 'Pendiente' : 'Pagada',
        ];
    }
}
