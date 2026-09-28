<?php

declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\Contenido;

/** Reglas de validación de documento_institucional, separadas del Service que las usa. */
final class DocumentoInstitucionalValidator
{
    /**
     * Única fuente de verdad de categorías válidas -- el <select> del
     * formulario ya restringe esto en el cliente, pero nada impedía
     * antes que una petición directa a la API guardara cualquier texto
     * arbitrario en di_categoria.
     */
    public const CATEGORIAS_VALIDAS = [
        'Normativa', 'Actas', 'Formatos', 'Memorias',
        'Convenios', 'Estatutos', 'Sesion', 'Tribunal', 'Otros',
    ];

    public static function validarCategoria(string $categoria): bool
    {
        return in_array($categoria, self::CATEGORIAS_VALIDAS, true);
    }
}
