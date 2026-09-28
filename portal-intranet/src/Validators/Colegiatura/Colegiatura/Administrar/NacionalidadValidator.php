<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar;

/** Reglas de validación de NACIONALIDAD, separadas del Service que las usa. */
final class NacionalidadValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $codigo, string $abrev3, string $abrev2): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['nac_nombre'] = 'Ingresa el nombre de la nacionalidad.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['nac_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($codigo === '') {
            $errores['nac_id'] = 'Ingresa el código de la nacionalidad.';
        } elseif (!preg_match('/^\d{1,3}$/', $codigo)) {
            $errores['nac_id'] = 'El código admite como máximo tres dígitos numéricos.';
        }

        if ($abrev3 !== '' && !preg_match('/^[A-Z]{3}$/', $abrev3)) {
            $errores['nac_abrev_3_dig'] = 'La abreviatura de 3 dígitos debe contener exactamente tres letras.';
        }

        if ($abrev2 !== '' && !preg_match('/^[A-Z]{2}$/', $abrev2)) {
            $errores['nac_abrev_2_dig'] = 'La abreviatura de 2 dígitos debe contener exactamente dos letras.';
        }

        return $errores;
    }
}
