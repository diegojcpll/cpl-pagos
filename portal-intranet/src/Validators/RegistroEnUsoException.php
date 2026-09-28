<?php

declare(strict_types=1);

namespace PortalIntranet\Validators;

use RuntimeException;

/** El Controller la atrapa y responde 409 (no se puede eliminar por relaciones existentes). */
class RegistroEnUsoException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly int $cantidadRelaciones)
    {
        parent::__construct($mensaje);
    }
}
