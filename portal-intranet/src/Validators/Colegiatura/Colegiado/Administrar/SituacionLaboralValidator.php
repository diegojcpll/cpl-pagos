<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de SITUACION_LABORAL, separadas del Service que las usa. */
final class SituacionLaboralValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['sl_nombre'] = 'Ingresa el nombre del situación laboral.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['sl_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
