<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\GestionOperativa;

/** Reglas de validación de tipo_tramite, separadas del Service que las usa. */
final class TipoTramiteValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $grupo, string $nombre, float $monto): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['tit_nombre'] = 'El nombre del trámite es obligatorio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['tit_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if (mb_strlen($grupo, 'UTF-8') > 50) {
            $errores['tit_grupo'] = 'El grupo admite como máximo 50 caracteres.';
        }

        if ($monto < 0) {
            $errores['tit_monto'] = 'El monto no puede ser negativo.';
        }

        return $errores;
    }
}
