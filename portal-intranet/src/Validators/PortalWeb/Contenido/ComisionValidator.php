<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\Contenido;

/** Reglas de validación de COMISION, separadas del Service que las usa. */
final class ComisionValidator
{
    public static function validarTitulo(string $titulo): ?string
    {
        return $titulo === '' ? 'El título es requerido' : null;
    }

    public static function validarIcono(string $extension): ?string
    {
        $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];

        return in_array($extension, $permitidas, true) ? null : 'Formato de imagen no permitido';
    }
}
