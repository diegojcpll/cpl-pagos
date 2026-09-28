<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de ASEGURADORA, separadas del Service que las usa. */
final class AseguradoraValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $abreviatura): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['aseg_nombre'] = 'Ingresa el nombre de la aseguradora.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['aseg_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if (mb_strlen($abreviatura, 'UTF-8') > 50) {
            $errores['aseg_abreviatura'] = 'La abreviatura admite como máximo 50 caracteres.';
        }

        return $errores;
    }
}
