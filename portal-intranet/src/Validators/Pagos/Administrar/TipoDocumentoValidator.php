<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Administrar;

/** Reglas de validación de TIPO_DOC_IDENTIDAD (catálogo N.° 06 de SUNAT). */
final class TipoDocumentoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $id, string $nombre, string $abreviatura, bool $esNuevo, int $min = 1, int $max = 20): array
    {
        $errores = [];

        // tipo_dociden_id es la PK manual (código SUNAT, 1 carácter):
        // solo se pide y valida al crear, en editar no se puede tocar.
        if ($esNuevo) {
            if ($id === '') {
                $errores['tipo_dociden_id'] = 'Ingresa el código SUNAT.';
            } elseif (mb_strlen($id, 'UTF-8') > 1) {
                $errores['tipo_dociden_id'] = 'El código SUNAT admite como máximo 1 carácter.';
            }
        }

        if ($nombre === '') {
            $errores['tipo_dociden_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['tipo_dociden_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($abreviatura !== '' && mb_strlen($abreviatura, 'UTF-8') > 3) {
            $errores['tipo_dociden_abreviatura'] = 'La abreviatura admite como máximo 3 caracteres.';
        }

        if ($min < 1 || $min > 20) {
            $errores['tipo_dociden_long_min'] = 'El largo mínimo debe estar entre 1 y 20.';
        }

        if ($max < 1 || $max > 20) {
            $errores['tipo_dociden_long_max'] = 'El largo máximo debe estar entre 1 y 20.';
        } elseif (!isset($errores['tipo_dociden_long_min']) && $min > $max) {
            $errores['tipo_dociden_long_max'] = 'El largo máximo no puede ser menor que el mínimo.';
        }

        return $errores;
    }
}
