<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Administrar;

/** Reglas de validación de FORMA_DE_PAGO, separadas del Service que las usa. */
final class FormaPagoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $codigo, string $nombre, bool $esNuevo): array
    {
        $errores = [];

        // fp_codigo es la PK manual (no autoincrementable): solo se pide
        // y valida al crear, en editar no se puede tocar.
        if ($esNuevo) {
            if ($codigo === '') {
                $errores['fp_codigo'] = 'Ingresa el código.';
            } elseif (mb_strlen($codigo, 'UTF-8') > 3) {
                $errores['fp_codigo'] = 'El código admite como máximo 3 caracteres.';
            }
        }

        if ($nombre === '') {
            $errores['fp_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['fp_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
