<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de REDES_SOCIALES, separadas del Service que las usa. */
final class RedSocialValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $abreviatura, string $uso): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['rs_nombre'] = 'Ingresa el nombre de la red social.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['rs_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        // rs_abreviatura es VARCHAR(3) en la base de datos -- a diferencia
        // de aseguradora (VARCHAR 50), aquí el límite real es mucho más
        // corto (ej: FB, IG, WA, X).
        if (mb_strlen($abreviatura, 'UTF-8') > 3) {
            $errores['rs_abreviatura'] = 'La abreviatura admite como máximo 3 caracteres.';
        }

        if (mb_strlen($uso, 'UTF-8') > 255) {
            $errores['rs_uso'] = 'El uso admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
