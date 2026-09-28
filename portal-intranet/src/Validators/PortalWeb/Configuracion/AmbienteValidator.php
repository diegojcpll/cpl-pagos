<?php
/**
 * PROPOSITO: Reglas de validación de los datos de un Ambiente.
 * Lanza ValidationException con el mensaje que se le muestra al usuario.
 * No consulta la BD ni conoce HTTP.
 */
declare(strict_types=1);

namespace PortalIntranet\Validators\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\AmbienteDto;
use PortalIntranet\Validators\ValidationException;

final class AmbienteValidator
{
    public function validarCreacion(AmbienteDto $dto): void
    {
        $this->validarCamposComunes($dto);
    }

    public function validarEdicion(AmbienteDto $dto): void
    {
        $this->validarId($dto->id, 'No se recibió el ID del Ambiente.');

        if ($dto->nombre !== '' && !preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/u', $dto->nombre)) {
            throw new ValidationException('Este campo no admite caracteres numéricos o especiales.');
        }

        $this->validarCamposComunes($dto);
    }

    public function validarId(int $id, string $mensaje = 'ID inválido.'): void
    {
        if ($id <= 0) {
            throw new ValidationException($mensaje);
        }
    }

    public function validarEstado(int $estado): void
    {
        if (!in_array($estado, [0, 1], true)) {
            throw new ValidationException('Datos inválidos.');
        }
    }

    private function validarCamposComunes(AmbienteDto $dto): void
    {
        if ($dto->nombre === '') {
            throw new ValidationException('El nombre del Ambiente es obligatorio.');
        }

        if ($dto->capacidad <= 0) {
            throw new ValidationException('La capacidad debe ser mayor a 0.');
        }

        if ($dto->precioBase < 0) {
            throw new ValidationException('El precio base no puede ser negativo.');
        }
    }
}
