<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Colegiado;

/** Reglas de validación para registrar una deuda manual (DEUDA). */
final class DeudaValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(int $concId, float $monto, string $descripcion): array
    {
        $errores = [];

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
