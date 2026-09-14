<?php

declare(strict_types=1);

namespace App\Pagos\Dto;

/** Representa una fila de PAGO (con forma de pago, trabajador y la deuda que cubrió) para el JSON de la API. */
final class PagoDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly string $fecha,
        public readonly float $monto,
        public readonly string $formaPago,
        public readonly string $trabajador,
        public readonly string $deudaCubierta,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $timestamp = !empty($fila['pago_fecha']) ? strtotime((string) $fila['pago_fecha']) : false;

        return new self(
            id: (int) $fila['pago_id'],
            perId: (int) $fila['per_id'],
            fecha: $timestamp !== false ? date('d/m/Y H:i', $timestamp) : '',
            monto: (float) ($fila['pago_total_pagado'] ?? 0),
            formaPago: trim((string) ($fila['fp_nombre'] ?? $fila['fp_codigo'] ?? '')),
            trabajador: trim((string) ($fila['tra_apellidos_nombres'] ?? '')),
            deudaCubierta: trim((string) ($fila['deuda_cubierta'] ?? '')),
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'pago_id' => $this->id,
            'per_id' => $this->perId,
            'fecha' => $this->fecha,
            'monto' => $this->monto,
            'forma_pago' => $this->formaPago,
            'trabajador' => $this->trabajador !== '' ? $this->trabajador : '-',
            'deuda_cubierta' => $this->deudaCubierta !== '' ? $this->deudaCubierta : '-',
        ];
    }
}
