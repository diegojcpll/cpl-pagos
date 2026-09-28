<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Administrar;

/** Reglas de validación de CONCEPTO_COBRO. */
final class ConceptoCobroValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $codigo, string $nombre, string $descripcion): array
    {
        $errores = [];

        if ($codigo === '') {
            $errores['conc_codigo'] = 'Ingresa el código.';
        } elseif (mb_strlen($codigo, 'UTF-8') > 12) {
            $errores['conc_codigo'] = 'El código admite como máximo 12 caracteres.';
        }

        if ($nombre === '') {
            $errores['conc_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['conc_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if (mb_strlen($descripcion, 'UTF-8') > 255) {
            $errores['conc_descripcion'] = 'La descripción admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
