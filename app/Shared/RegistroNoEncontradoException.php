<?php

declare(strict_types=1);

namespace App\Shared;

use RuntimeException;

/** El Controller la atrapa y responde 404. */
class RegistroNoEncontradoException extends RuntimeException
{
}
