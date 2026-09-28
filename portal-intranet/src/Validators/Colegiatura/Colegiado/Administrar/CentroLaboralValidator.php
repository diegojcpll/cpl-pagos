<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de CENTRO_LABORAL, separadas del Service que las usa. */
final class CentroLaboralValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $ruc): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['cl_nombre'] = 'Ingresa el nombre del centro laboral.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['cl_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($ruc !== '' && !preg_match('/^\d{11}$/', $ruc)) {
            $errores['cl_ruc'] = 'Ingresa un RUC válido de 11 dígitos.';
        }

        return $errores;
    }
}
