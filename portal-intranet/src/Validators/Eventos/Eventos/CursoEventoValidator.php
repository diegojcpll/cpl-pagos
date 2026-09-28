<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\Eventos\Eventos;

/** Reglas de validación de CURSO_EVENTO, separadas del Service que las usa. */
final class CursoEventoValidator
{
    /** @return array<string,string> errores por campo; vacío si es válido */
    public static function validar(string $nombre, string $descripcion, ?string $fechaInicio, ?string $fechaFin): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['ce_nombre'] = 'Ingresa el nombre del curso o evento.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 150) {
            $errores['ce_nombre'] = 'El nombre admite como máximo 150 caracteres.';
        }

        if (mb_strlen($descripcion, 'UTF-8') > 255) {
            $errores['ce_descripcion'] = 'La descripción admite como máximo 255 caracteres.';
        }

        // Validación agregada en la migración -- el formulario original no
        // la tenía: evita registrar una fecha de fin anterior a la de inicio.
        if ($fechaInicio !== null && $fechaFin !== null && strtotime($fechaFin) < strtotime($fechaInicio)) {
            $errores['ce_fecha_fin'] = 'Debe ser igual o posterior a la fecha de inicio.';
        }

        return $errores;
    }
}
