<?php

declare(strict_types=1);

namespace PortalIntranet\Shared;

use RuntimeException;

/**
 * Un Service la lanza cuando el input no pasa el Validator. El
 * Controller la atrapa y responde 422 con $errores tal cual (mismo
 * formato { campo => mensaje } que ya devuelven todos los api/*.php
 * del proyecto).
 */
class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errores */
    public function __construct(public readonly array $errores, string $mensaje = 'Revisa los campos señalados.')
    {
        parent::__construct($mensaje);
    }
}
