<?php

declare(strict_types=1);

namespace App\Pagos\Validators;

/** Reglas de validación para registrar un pago aplicado a una deuda (PAGO + DETALLE_PAGO). */
final class PagoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(int $deuId, float $monto, string $fpCodigo, float $saldoDisponible): array
    {
        $errores = [];

        if ($deuId <= 0) {
            $errores['deu_id'] = 'Selecciona la deuda a pagar.';
        }

        if ($fpCodigo === '') {
            $errores['fp_codigo'] = 'Selecciona la forma de pago.';
        }

        if ($monto <= 0) {
            $errores['monto'] = 'Ingresa un monto mayor a cero.';
        } elseif ($monto > $saldoDisponible + 0.001) {
            // +0.001 de tolerancia para redondeos de DECIMAL -> float.
            $errores['monto'] = 'El monto no puede superar el saldo pendiente de la deuda (' . number_format($saldoDisponible, 2) . ').';
        }

        return $errores;
    }
}
