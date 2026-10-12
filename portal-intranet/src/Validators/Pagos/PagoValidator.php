<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos;

/**
 * Reglas de validación para registrar un pago aplicado a una o varias
 * deudas (PAGO + N x DETALLE_PAGO) -- ver
 * PortalIntranet\Services\Pagos\RegistrarPagoService, compartido por Gestionar
 * Pagos del colegiado y Gestionar pagos de eventos.
 */
final class PagoValidator
{
    /** Se valida una sola vez por pago, no por cada deuda que cubre. */
    public static function validarFormaPago(string $fpCodigo): ?string
    {
        return $fpCodigo === '' ? 'Selecciona la forma de pago.' : null;
    }

    /** @return array<string,string> errores por campo; vacío si es válida */
    public static function validarAplicacion(int $deuId, float $monto, float $saldoDisponible): array
    {
        $errores = [];

        if ($deuId <= 0) {
            $errores['deu_id'] = 'Selecciona la deuda a pagar.';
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
