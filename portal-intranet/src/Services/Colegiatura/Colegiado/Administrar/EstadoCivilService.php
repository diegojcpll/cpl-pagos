<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\EstadoCivilDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\EstadoCivilRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\EstadoCivilValidator;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Estado civil. Sin
 * RegistroEnUsoException todavía: ninguna tabla referencia ESTADO_CIVIL
 * por ahora (ver nota en EstadoCivilRepository).
 */
final class EstadoCivilService
{
    public function __construct(private readonly EstadoCivilRepository $repositorio)
    {
    }

    /** @return EstadoCivilDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): EstadoCivilDto => EstadoCivilDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $abreviatura, bool $activo): EstadoCivilDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $estado = $activo ? '1' : '0';

        $errores = EstadoCivilValidator::validar($nombre, $abreviatura);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $abreviatura) !== null) {
            $errores['ecv_nombre'] = 'Verifica el nombre y la abreviatura.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Ya existe un estado civil con ese nombre o abreviatura.');
        }

        $id = $this->repositorio->crear($nombre, $abreviatura, $estado);

        return EstadoCivilDto::desdeFila([
            'ecv_id' => $id,
            'ecv_nombre' => $nombre,
            'ecv_abreviatura' => $abreviatura,
            'ecv_estado' => $estado,
        ]);
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, bool $activo): EstadoCivilDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $estado = $activo ? '1' : '0';

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El estado civil no fue encontrado.');
        }

        $errores = EstadoCivilValidator::validar($nombre, $abreviatura);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $abreviatura, $id) !== null) {
            $errores['ecv_nombre'] = 'Verifica el nombre y la abreviatura.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Ya existe otro estado civil con ese nombre o abreviatura.');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura, $estado);

        return EstadoCivilDto::desdeFila([
            'ecv_id' => $id,
            'ecv_nombre' => $nombre,
            'ecv_abreviatura' => $abreviatura,
            'ecv_estado' => $estado,
        ]);
    }

    public function cambiarEstado(int $id): EstadoCivilDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El estado civil no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['ecv_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return EstadoCivilDto::desdeFila([
            'ecv_id' => $id,
            'ecv_nombre' => $actual['ecv_nombre'],
            'ecv_abreviatura' => $actual['ecv_abreviatura'],
            'ecv_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El estado civil no fue encontrado.');
        }

        $this->repositorio->eliminar($id);
    }
}
