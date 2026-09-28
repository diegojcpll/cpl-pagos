<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Pagos\Administrar;

/** Reglas de validación de TIPO_COMPROBANTE_DE_PAGO. */
final class TipoComprobanteValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $id, string $nombre, string $abreviatura, bool $esNuevo): array
    {
        $errores = [];

        // tcp_id es la PK manual (no autoincrementable): solo se pide y
        // valida al crear, en editar no se puede tocar.
        if ($esNuevo) {
            if ($id === '') {
                $errores['tcp_id'] = 'Ingresa el código.';
            } elseif (mb_strlen($id, 'UTF-8') > 2) {
                $errores['tcp_id'] = 'El código admite como máximo 2 caracteres.';
            }
        }

        if ($nombre === '') {
            $errores['tcp_nombre'] = 'Ingresa el nombre.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['tcp_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        if ($abreviatura !== '' && mb_strlen($abreviatura, 'UTF-8') > 3) {
            $errores['tcp_abreviatura'] = 'La abreviatura admite como máximo 3 caracteres.';
        }

        return $errores;
    }
}
