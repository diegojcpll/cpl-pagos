<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar;

/** Reglas de validación de CATEGORIA, separadas del Service que las usa. */
final class CategoriaValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $abreviatura): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['cat_nombre'] = 'Ingresa el nombre de la categoría.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['cat_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($abreviatura === '') {
            $errores['cat_abreviatura'] = 'Ingresa la abreviatura.';
        } elseif (!preg_match('/^[A-Z]{3}$/', $abreviatura)) {
            $errores['cat_abreviatura'] = 'La abreviatura debe contener exactamente tres letras.';
        }

        return $errores;
    }
}
