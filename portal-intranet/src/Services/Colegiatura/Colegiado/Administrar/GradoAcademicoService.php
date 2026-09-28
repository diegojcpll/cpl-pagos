<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\GradoAcademicoDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\GradoAcademicoRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\GradoAcademicoValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio -> DTO para Grado académico. */
final class GradoAcademicoService
{
    public function __construct(private readonly GradoAcademicoRepository $repositorio)
    {
    }

    /** @return GradoAcademicoDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): GradoAcademicoDto => GradoAcademicoDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre): GradoAcademicoDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $errores = GradoAcademicoValidator::validar($nombre);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre) !== null) {
            $errores['ga_nombre'] = 'Ya existe un grado académico con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'El grado académico ya está registrado.');
        }

        $id = $this->repositorio->crear($nombre, '1');

        return GradoAcademicoDto::desdeFila(['ga_id' => $id, 'ga_nombre' => $nombre, 'ga_estado' => '1']);
    }

    public function actualizar(int $id, string $nombre): GradoAcademicoDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El grado académico no fue encontrado.');
        }

        $errores = GradoAcademicoValidator::validar($nombre);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            $errores['ga_nombre'] = 'Ya existe otro grado académico con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'El nombre ingresado pertenece a otro grado académico.');
        }

        $this->repositorio->actualizar($id, $nombre);

        return GradoAcademicoDto::desdeFila([
            'ga_id' => $id,
            'ga_nombre' => $nombre,
            'ga_estado' => (string) $existente['ga_estado'],
        ]);
    }

    public function cambiarEstado(int $id): GradoAcademicoDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El grado académico no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['ga_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return GradoAcademicoDto::desdeFila([
            'ga_id' => $id,
            'ga_nombre' => $actual['ga_nombre'],
            'ga_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El grado académico no fue encontrado.');
        }

        $tramitesAsociados = $this->repositorio->contarTramitesAsociados($id);

        if ($tramitesAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el grado académico porque está asignado a ' . $tramitesAsociados
                    . ($tramitesAsociados === 1 ? ' trámite de colegiatura.' : ' trámites de colegiatura.')
                    . ' Puedes editarlo o desactivarlo.',
                $tramitesAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }
}
