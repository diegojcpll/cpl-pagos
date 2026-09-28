<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\SituacionLaboralDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\SituacionLaboralRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\SituacionLaboralValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Situación laboral. Los
 * mensajes conservan la concordancia de género del controller original
 * (p. ej. "El situación laboral...") para no cambiar el contrato JSON.
 */
final class SituacionLaboralService
{
    public function __construct(private readonly SituacionLaboralRepository $repositorio)
    {
    }

    /** @return SituacionLaboralDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): SituacionLaboralDto => SituacionLaboralDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre): SituacionLaboralDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $errores = SituacionLaboralValidator::validar($nombre);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre) !== null) {
            $errores['sl_nombre'] = 'Ya existe un situación laboral con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'El situación laboral ya está registrado.');
        }

        $id = $this->repositorio->crear($nombre, '1');

        return SituacionLaboralDto::desdeFila(['sl_id' => $id, 'sl_nombre' => $nombre, 'sl_estado' => '1']);
    }

    public function actualizar(int $id, string $nombre): SituacionLaboralDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El situación laboral no fue encontrado.');
        }

        $errores = SituacionLaboralValidator::validar($nombre);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            $errores['sl_nombre'] = 'Ya existe otro situación laboral con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'El nombre ingresado pertenece a otro situación laboral.');
        }

        $this->repositorio->actualizar($id, $nombre);

        return SituacionLaboralDto::desdeFila([
            'sl_id' => $id,
            'sl_nombre' => $nombre,
            'sl_estado' => (string) $existente['sl_estado'],
        ]);
    }

    public function cambiarEstado(int $id): SituacionLaboralDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El situación laboral no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['sl_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return SituacionLaboralDto::desdeFila([
            'sl_id' => $id,
            'sl_nombre' => $actual['sl_nombre'],
            'sl_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El situación laboral no fue encontrado.');
        }

        $tramitesAsociados = $this->repositorio->contarTramitesAsociados($id);

        if ($tramitesAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el situación laboral porque está asignado a ' . $tramitesAsociados
                    . ($tramitesAsociados === 1 ? ' trámite de colegiatura.' : ' trámites de colegiatura.')
                    . ' Puedes editarlo o desactivarlo.',
                $tramitesAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }
}
