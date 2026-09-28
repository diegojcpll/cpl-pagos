<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Eventos\Administrar;

/** Reglas de validación de TIPO_CURSO_EVENTO, separadas del Service que las usa. */
final class TipoEventoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $tipo): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['tce_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['tce_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($tipo !== '' && mb_strlen($tipo, 'UTF-8') > 1) {
            $errores['tce_tipo'] = 'El tipo admite como máximo 1 carácter.';
        }

        return $errores;
    }
}
