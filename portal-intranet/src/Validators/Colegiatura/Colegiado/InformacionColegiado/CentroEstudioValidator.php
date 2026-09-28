<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\InformacionColegiado;

/** Migrado desde api/gestion_colegiado/centros_estudio.php. */
final class CentroEstudioValidator
{
    private const TIPOS_VALIDOS = ['Universidad', 'Escuela de Posgrado', 'Instituto'];
    private const GESTIONES_VALIDAS = ['Pública', 'Privada'];

    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $tipo, string $nombre, string $depProv, string $gestion): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['ceu_nombre'] = 'Ingresa el nombre de la institución.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['ceu_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($depProv === '') {
            $errores['ceu_dep_prov'] = 'Ingresa el departamento/provincia.';
        }

        if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
            $errores['ceu_tipo'] = 'Selecciona un tipo de centro válido.';
        }

        if (!in_array($gestion, self::GESTIONES_VALIDAS, true)) {
            $errores['ceu_tipo_gestion'] = 'Selecciona un tipo de gestión válido.';
        }

        return $errores;
    }
}
