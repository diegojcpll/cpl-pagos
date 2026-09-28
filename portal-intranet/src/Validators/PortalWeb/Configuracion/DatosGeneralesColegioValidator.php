<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\Configuracion;

/** Reglas de validación de CDL_DATOS_GENERALES (identidad legal), separadas del Service que las usa. */
final class DatosGeneralesColegioValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $ruc, string $razonSocial, string $registroPj): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['cdl_nombre'] = 'Ingresa el nombre del colegio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['cdl_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        // El RUC peruano son siempre 11 dígitos -- se valida el formato
        // solo cuando se ingresa algo (el campo es opcional).
        if ($ruc !== '' && !preg_match('/^\d{11}$/', $ruc)) {
            $errores['cdl_ruc'] = 'Ingresa un RUC válido de 11 dígitos.';
        }

        if (mb_strlen($razonSocial, 'UTF-8') > 255) {
            $errores['cdl_razon_social_sunat'] = 'La razón social admite como máximo 255 caracteres.';
        }

        if (mb_strlen($registroPj, 'UTF-8') > 255) {
            $errores['cdl_registro_pj'] = 'Admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
