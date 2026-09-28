<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar;

/** Reglas de validación de REQUISITO, separadas del Service que las usa. */
final class RequisitoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombreWeb, string $abreviatura): array
    {
        $errores = [];

        if ($nombreWeb === '') {
            $errores['req_nombre_web'] = 'Ingresa la descripción del requisito.';
        } elseif (mb_strlen($nombreWeb, 'UTF-8') > 255) {
            $errores['req_nombre_web'] = 'La descripción admite como máximo 255 caracteres.';
        }

        if ($abreviatura === '') {
            $errores['req_abreviatura'] = 'Ingresa la abreviatura/código del requisito.';
        } elseif (mb_strlen($abreviatura, 'UTF-8') > 12) {
            $errores['req_abreviatura'] = 'La abreviatura admite como máximo 12 caracteres.';
        }

        return $errores;
    }
}
