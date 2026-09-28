<?php

declare(strict_types=1);

namespace PortalIntranet\Shared;

use RuntimeException;

/**
 * Se lanza al intentar eliminar un registro que otra tabla referencia
 * por FK (ej. una forma de pago con Pagos ya registrados). El
 * Controller la atrapa y responde 409, igual que ya hacía
 * api/trabajador.php antes de tener esta capa.
 */
class RegistroEnUsoException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly int $cantidadRelaciones)
    {
        parent::__construct($mensaje);
    }
}
