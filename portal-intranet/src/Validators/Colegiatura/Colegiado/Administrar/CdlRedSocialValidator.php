<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de CDL_REDES_SOCIALES, separadas del Service que las usa. */
final class CdlRedSocialValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(int $cdlId, int $rsId, string $enlace): array
    {
        $errores = [];

        if ($cdlId <= 0) {
            $errores['cdl_id'] = 'Selecciona un colegio.';
        }

        if ($rsId <= 0) {
            $errores['rs_id'] = 'Selecciona una red social.';
        }

        if (mb_strlen($enlace, 'UTF-8') > 255) {
            $errores['cdlrs_enlace'] = 'El enlace admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
