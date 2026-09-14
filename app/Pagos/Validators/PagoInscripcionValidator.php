<?php

declare(strict_types=1);

namespace App\Pagos\Validators;

/** Reglas de validación para registrar el pago de una inscripción a un evento. */
final class PagoInscripcionValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(int $insId, string $fpCodigo): array
    {
        $errores = [];

        if ($insId <= 0) {
            $errores['ins_id'] = 'Selecciona la inscripción a pagar.';
        }

        if ($fpCodigo === '') {
            $errores['fp_codigo'] = 'Selecciona la forma de pago.';
        }

        return $errores;
    }
}
