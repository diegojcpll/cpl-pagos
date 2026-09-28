<?php
/**
 * PROPOSITO: Reglas de validación de la asistencia de una asamblea.
 * Lanza ValidationException con el mensaje que ve el usuario.
 */
declare(strict_types=1);

namespace PortalIntranet\Validators\Eventos\Asamblea;

use PortalIntranet\Validators\ValidationException;

final class AsistenciaAsambleaValidator
{
    /** A=Asistió F=Falta J=Falta justificada T=Tardanza TJ=Tardanza justificada */
    public const CONDICIONES = ['A', 'F', 'J', 'T', 'TJ'];
    public const JUSTIFICADAS = ['J', 'TJ'];

    public function id(int $id, string $mensaje): void
    {
        if ($id <= 0) {
            throw new ValidationException($mensaje);
        }
    }

    public function condicion(string $condicion): string
    {
        $condicion = strtoupper(trim($condicion));

        if (!in_array($condicion, self::CONDICIONES, true)) {
            throw new ValidationException('Condición inválida');
        }

        return $condicion;
    }

    /** Devuelve la justificación limpia o null; el límite de la columna es 255. */
    public function justificacion(mixed $valor): ?string
    {
        $texto = is_scalar($valor) ? trim((string) $valor) : '';

        if (mb_strlen($texto) > 255) {
            throw new ValidationException('La justificación no puede superar los 255 caracteres');
        }

        return $texto === '' ? null : $texto;
    }

    public function decision(mixed $valor): string
    {
        $decision = is_scalar($valor) ? strtolower(trim((string) $valor)) : '';

        if (!in_array($decision, ['aprobar', 'rechazar'], true)) {
            throw new ValidationException('La decisión debe ser aprobar o rechazar');
        }

        return $decision;
    }
}
