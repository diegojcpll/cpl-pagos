<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Colegiatura\Colegiado\Administrar;

/** Reglas de validación de GRADO_ACADEMICO, separadas del Service que las usa. */
final class GradoAcademicoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['ga_nombre'] = 'Ingresa el nombre del grado académico.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 255) {
            $errores['ga_nombre'] = 'El nombre admite como máximo 255 caracteres.';
        }

        return $errores;
    }
}
