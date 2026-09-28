<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de UBIGEO, separadas del Service que las usa. */
final class UbigeoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validarCodigo(string $codigo): array
    {
        return preg_match('/^\d{6}$/', $codigo)
            ? []
            : ['ubigeo_id' => 'El código debe tener exactamente 6 dígitos.'];
    }

    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validarCampos(string $departamento, string $provincia, string $distrito): array
    {
        $errores = [];

        if ($departamento === '') {
            $errores['ubigeo_dep'] = 'Ingresa el departamento.';
        }

        if ($provincia === '') {
            $errores['ubigeo_prov'] = 'Ingresa la provincia.';
        }

        if ($distrito === '') {
            $errores['ubigeo_dis'] = 'Ingresa el distrito.';
        }

        return $errores;
    }
}
