<?php
/**
 * PROPOSITO: Reglas del mantenimiento de «Estados de inscripción». La lista es cerrada: no se crean ni se eliminan
 * estados (cada uno tiene lógica en el sistema). Solo se puede renombrar y activar o desactivar los que no son base.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Administrar;

use PortalIntranet\Repositories\Eventos\Administrar\EstadoInscripcionRepository;
use PortalIntranet\Validators\ValidationException;

final class EstadoInscripcionService
{
    /** Estados que el sistema necesita siempre: «Inscrito» (por defecto) y «Cancelado» (única forma de anular una inscripción). */
    private const BASE = ['I', 'C'];

    public function __construct(private readonly EstadoInscripcionRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map(static fn (array $f): array => [
            'codigo' => (string) $f['esi_codigo'],
            'nombre' => (string) $f['esi_nombre'],
            'cuenta' => (int) $f['esi_cuenta'] === 1,
            'vigente' => (int) $f['esi_vigente'] === 1,
            'activo' => (int) $f['esi_estado'] === 1,
            'usos' => (int) $f['usos'],
            'base' => in_array((string) $f['esi_codigo'], self::BASE, true),
        ], $this->repositorio->listar());
    }

    public function renombrar(string $codigo, string $nombre): void
    {
        $this->existente($codigo);

        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? '');
        $largo = mb_strlen($nombre, 'UTF-8');

        if ($largo < 3 || $largo > 50) {
            throw new ValidationException('El nombre debe tener entre 3 y 50 caracteres.', ['esi_nombre' => 'Entre 3 y 50 caracteres.']);
        }

        if ($this->repositorio->nombreEnUso($nombre, $codigo)) {
            throw new ValidationException('Ya existe otro estado con ese nombre.', ['esi_nombre' => 'Ya existe otro estado con ese nombre.']);
        }

        $this->repositorio->renombrar($codigo, $nombre);
    }

    /** @return bool el nuevo estado (true = activo) */
    public function alternarEstado(string $codigo): bool
    {
        $estado = $this->existente($codigo);
        $activar = (int) $estado['esi_estado'] !== 1;

        if (!$activar && in_array($codigo, self::BASE, true)) {
            throw new ValidationException('«' . $estado['esi_nombre'] . '» es un estado base del sistema: no se puede desactivar.');
        }

        $this->repositorio->cambiarEstado($codigo, $activar);

        return $activar;
    }

    /** @return array<string,mixed> */
    private function existente(string $codigo): array
    {
        $estado = $this->repositorio->buscar($codigo);

        if ($estado === null) {
            throw new ValidationException('El estado no existe.');
        }

        return $estado;
    }
}
