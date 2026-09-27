<?php

declare(strict_types=1);

namespace PortalAdmin\Shared;

use RuntimeException;

/** El Controller la atrapa y responde 404. */
class RegistroNoEncontradoException extends RuntimeException {}
