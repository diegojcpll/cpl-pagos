<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos;

/** Reglas de validación para emitir / anular un COMPROBANTE_DE_PAGO. */
final class ComprobanteValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validarEmision(int $pagoId, string $tcpId): array
    {
        $errores = [];

        if ($pagoId <= 0) {
            $errores['pago_id'] = 'Selecciona el pago a facturar.';
        }

        if ($tcpId === '') {
            $errores['tcp_id'] = 'Selecciona el tipo de comprobante.';
        }

        return $errores;
    }

    public static function validarObservacionObligatoria(string $observacion, string $campo = 'observacion'): array
    {
        $observacion = trim($observacion);

        if ($observacion === '') {
            return [$campo => 'Ingresa el motivo.'];
        }

        if (mb_strlen($observacion, 'UTF-8') > 255) {
            return [$campo => 'El motivo admite como máximo 255 caracteres.'];
        }

        return [];
    }
}
