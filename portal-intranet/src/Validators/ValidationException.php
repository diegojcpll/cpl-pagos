<?php
/**
 * PROPOSITO: Error de regla de validación con un mensaje apto para mostrar
 * al usuario. Lo lanzan los Validators y lo captura el Controller.
 * $errores es opcional (por campo => mensaje), para formularios que
 * resaltan el campo específico en vez de solo mostrar un mensaje general.
 */
declare(strict_types=1);

namespace PortalIntranet\Validators;

use RuntimeException;

class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errores */
    public function __construct(string $mensaje, public readonly array $errores = [])
    {
        parent::__construct($mensaje);
    }
}
