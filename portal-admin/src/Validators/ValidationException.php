<?php
/**
 * PROPOSITO: Error de regla de validación con un mensaje apto para mostrar
 * al usuario. Lo lanzan los Validators y lo captura el Controller.
 */
declare(strict_types=1);

namespace PortalAdmin\Validators;

use RuntimeException;

class ValidationException extends RuntimeException
{
}
