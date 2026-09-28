<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de ESTADO_CIVIL, separadas del Service que las usa. */
final class EstadoCivilValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $abreviatura): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['ecv_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['ecv_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($abreviatura === '') {
            $errores['ecv_abreviatura'] = 'Ingresa la abreviatura.';
        } elseif (mb_strlen($abreviatura, 'UTF-8') > 3) {
            $errores['ecv_abreviatura'] = 'La abreviatura admite como máximo 3 caracteres.';
        }

        return $errores;
    }
}
