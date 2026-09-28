<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\EtiquetaRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio para Etiqueta. Mensajes y mecánica
 * (eti_configurable = 0 es "de sistema": solo permite cambiar estado,
 * nunca se elimina) preservados 1:1 respecto a api/etiquetas.php.
 */
final class EtiquetaService
{
    public function __construct(private readonly EtiquetaRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->repositorio->listar();
    }

    /** @return array<string,mixed> */
    public function crear(string $nombre, int $estado): array
    {
        $nombre = trim($nombre);

        if ($nombre === '') {
            throw new ValidationException([], 'El nombre es requerido.');
        }

        if ($this->repositorio->existeNombre($nombre)) {
            throw new ValidationException([], 'Ya existe una etiqueta con ese nombre.');
        }

        $id = $this->repositorio->crear($nombre, $estado);

        return ['eti_id' => $id, 'eti_nombre' => $nombre, 'eti_estado' => $estado, 'eti_configurable' => 1];
    }

    public function editar(int $id, string $nombre, int $estado): string
    {
        $nombre = trim($nombre);

        if ($id <= 0 || $nombre === '') {
            throw new ValidationException([], 'Datos incompletos.');
        }

        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('Etiqueta no encontrada.');
        }

        // Las de sistema (eti_configurable = 0) solo permiten cambiar
        // estado, no nombre.
        if ((int) $actual['eti_configurable'] === 0) {
            $this->repositorio->actualizarSoloEstado($id, $estado);

            return 'Estado actualizado';
        }

        if ($this->repositorio->existeNombre($nombre, $id)) {
            throw new ValidationException([], 'Ya existe una etiqueta con ese nombre.');
        }

        $this->repositorio->actualizarNombreEstado($id, $nombre, $estado);

        return 'Etiqueta actualizada correctamente';
    }

    public function cambiarEstado(int $id): int
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido.');
        }

        $this->repositorio->alternarEstado($id);

        $actual = $this->repositorio->buscarPorId($id);

        return (int) ($actual['eti_estado'] ?? 0);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido.');
        }

        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('Etiqueta no encontrada.');
        }

        if ((int) $actual['eti_configurable'] === 0) {
            throw new ValidationException([], 'Las etiquetas de sistema no se pueden eliminar.');
        }

        $this->repositorio->eliminar($id);
    }
}
