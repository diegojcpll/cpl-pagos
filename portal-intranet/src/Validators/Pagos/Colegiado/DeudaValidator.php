<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Colegiado;

/** Reglas de validación para registrar una deuda manual (DEUDA). */
final class DeudaValidator
{
    /**
     * @param string|null $fechaVencimiento null = no se valida (cuotas por mes: el vencimiento lo fija la tarifa)
     * @return array<string,string> errores por campo; vacío si es válido
     */
    public static function validar(int $concId, float $monto, string $descripcion, ?string $fechaVencimiento = null): array
    {
        $errores = [];

        // Sin vencimiento la deuda nunca entra en mora ni en los reportes de morosidad
        if ($fechaVencimiento !== null) {
            $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $fechaVencimiento);
            if ($fechaVencimiento === '') {
                $errores['deu_fecha_vencimiento'] = 'Ingresa la fecha de vencimiento.';
            } elseif ($fecha === false || $fecha->format('Y-m-d') !== $fechaVencimiento) {
                $errores['deu_fecha_vencimiento'] = 'Ingresa una fecha de vencimiento válida.';
            } elseif ($fecha < new \DateTimeImmutable('today')) {
                $errores['deu_fecha_vencimiento'] = 'La fecha de vencimiento no puede ser anterior a hoy.';
            } elseif ($fecha > new \DateTimeImmutable('today +5 years')) {
                $errores['deu_fecha_vencimiento'] = 'La fecha de vencimiento es demasiado lejana: revisa el año.';
            }
        }

        if ($concId <= 0) {
            $errores['conc_id'] = 'Selecciona el concepto de cobro.';
        }

        if ($monto <= 0) {
            $errores['deu_monto_original'] = 'Ingresa un monto mayor a cero.';
        } elseif ($monto > 1000000) {
            $errores['deu_monto_original'] = 'El monto es demasiado alto: revisa el valor ingresado.';
        } elseif (abs($monto * 100 - round($monto * 100)) > 0.0001) {
            $errores['deu_monto_original'] = 'El monto admite como máximo 2 decimales.';
        }

        if (mb_strlen($descripcion, 'UTF-8') > 255) {
            $errores['deu_descripcion'] = 'La descripción admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
