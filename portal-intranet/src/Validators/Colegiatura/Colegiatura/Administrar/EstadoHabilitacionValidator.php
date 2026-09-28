<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar;

/** Reglas de validación de ESTADO_HABILITACION, separadas del Service que las usa. */
final class EstadoHabilitacionValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $abreviatura): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['esthab_nombre'] = 'Ingresa el nombre de la estado de habilitación.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['esthab_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($abreviatura === '') {
            $errores['esthab_abreviatura'] = 'Ingresa la abreviatura.';
        } elseif (!preg_match('/^[A-Z]{3}$/', $abreviatura)) {
            $errores['esthab_abreviatura'] = 'La abreviatura debe contener exactamente tres letras.';
        }

        return $errores;
    }
}
