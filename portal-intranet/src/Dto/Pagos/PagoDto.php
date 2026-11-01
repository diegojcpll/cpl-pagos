<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos;

/**
 * Representa una fila de DETALLE_PAGO (con los datos de su PAGO,
 * forma de pago, trabajador y la deuda que cubrió) para el JSON de la
 * API. Un mismo pago_id puede repetirse en varias filas cuando el
 * pago cubrió más de una deuda -- $monto es lo aplicado a ESA deuda
 * puntual (dp_monto_pagado), no el total del pago completo.
 */
final class PagoDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly string $fecha,
        public readonly float $monto,
        public readonly float $montoTotalPago,
        public readonly string $formaPago,
        public readonly string $trabajador,
        public readonly string $deudaCubierta,
        public readonly bool $tieneVoucher = false,
        public readonly string $descripcion = '',
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $timestamp = !empty($fila['pago_fecha']) ? strtotime((string) $fila['pago_fecha']) : false;

        // dp_monto_pagado puede faltar si por algún motivo el pago no
        // tiene ningún DETALLE_PAGO (no debería pasar, todo pago se
        // crea junto con al menos uno) -- se cae al total del pago.
        $montoTotal = (float) ($fila['pago_total_pagado'] ?? 0);
        $montoAplicado = isset($fila['dp_monto_pagado']) && $fila['dp_monto_pagado'] !== null
            ? (float) $fila['dp_monto_pagado']
            : $montoTotal;

        return new self(
            id: (int) $fila['pago_id'],
            perId: (int) $fila['per_id'],
            fecha: $timestamp !== false ? date('d/m/Y H:i', $timestamp) : '',
            monto: $montoAplicado,
            montoTotalPago: $montoTotal,
            formaPago: trim((string) ($fila['fp_nombre'] ?? $fila['fp_codigo'] ?? '')),
            trabajador: trim((string) ($fila['tra_apellidos_nombres'] ?? '')),
            deudaCubierta: trim((string) ($fila['deuda_cubierta'] ?? '')),
            tieneVoucher: trim((string) ($fila['pago_voucher'] ?? '')) !== '',
            descripcion: trim((string) ($fila['deuda_descripcion'] ?? '')),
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
            'monto_total_pago' => $this->montoTotalPago,
            'forma_pago' => $this->formaPago,
            'trabajador' => $this->trabajador !== '' ? $this->trabajador : '-',
            'deuda_cubierta' => $this->deudaCubierta !== '' ? $this->deudaCubierta : '-',
            'tiene_voucher' => $this->tieneVoucher,
            'descripcion' => $this->descripcion,
        ];
    }
}
