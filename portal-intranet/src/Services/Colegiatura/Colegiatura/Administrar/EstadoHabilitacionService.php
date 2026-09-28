<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionDto;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionRepository;
use PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar\EstadoHabilitacionValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Estado de habilitación.
 * Mismo patrón que CategoriaService; los mensajes conservan la
 * concordancia de género del controller original ("la estado de
 * habilitación...").
 */
final class EstadoHabilitacionService
{
    public function __construct(private readonly EstadoHabilitacionRepository $repositorio)
    {
    }

    /** @return EstadoHabilitacionDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): EstadoHabilitacionDto => EstadoHabilitacionDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $abreviatura): EstadoHabilitacionDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $errores = EstadoHabilitacionValidator::validar($nombre, $abreviatura);

        if ($errores === []) {
            $duplicada = $this->repositorio->buscarDuplicado($nombre, $abreviatura);

            if ($duplicada !== null) {
                $errores = $this->erroresDeDuplicado(
                    $duplicada,
                    $nombre,
                    $abreviatura,
                    'Ya existe una estado de habilitación con este nombre.',
                    'Ya existe una estado de habilitación con esta abreviatura.'
                );
            }
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'La estado de habilitación ya está registrada.');
        }

        $id = $this->repositorio->crear($nombre, $abreviatura, '1');

        return EstadoHabilitacionDto::desdeFila([
            'esthab_id' => $id,
            'esthab_nombre' => $nombre,
            'esthab_abreviatura' => $abreviatura,
            'esthab_estado' => '1',
        ]);
    }

    public function actualizar(int $id, string $nombre, string $abreviatura): EstadoHabilitacionDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('La estado de habilitación no fue encontrada.');
        }

        $errores = EstadoHabilitacionValidator::validar($nombre, $abreviatura);

        if ($errores === []) {
            $duplicada = $this->repositorio->buscarDuplicado($nombre, $abreviatura, $id);

            if ($duplicada !== null) {
                $errores = $this->erroresDeDuplicado(
                    $duplicada,
                    $nombre,
                    $abreviatura,
                    'Ya existe otra estado de habilitación con este nombre.',
                    'Ya existe otra estado de habilitación con esta abreviatura.'
                );
            }
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Los datos ingresados ya pertenecen a otra estado de habilitación.');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura);

        return EstadoHabilitacionDto::desdeFila([
            'esthab_id' => $id,
            'esthab_nombre' => $nombre,
            'esthab_abreviatura' => $abreviatura,
            'esthab_estado' => (string) $existente['esthab_estado'],
        ]);
    }

    public function cambiarEstado(int $id): EstadoHabilitacionDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La estado de habilitación no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['esthab_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return EstadoHabilitacionDto::desdeFila([
            'esthab_id' => $id,
            'esthab_nombre' => $actual['esthab_nombre'],
            'esthab_abreviatura' => $actual['esthab_abreviatura'],
            'esthab_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La estado de habilitación no fue encontrada.');
        }

        $colegiadosAsociados = $this->repositorio->contarColegiadosAsociados($id);

        if ($colegiadosAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar la estado de habilitación porque está asignada a ' . $colegiadosAsociados
                    . ($colegiadosAsociados === 1 ? ' colegiado.' : ' colegiados.')
                    . ' Puedes editarla o desactivarla.',
                $colegiadosAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }

    /**
     * @param array<string,mixed> $duplicada
     * @return array<string,string>
     */
    private function erroresDeDuplicado(
        array $duplicada,
        string $nombre,
        string $abreviatura,
        string $mensajeNombre,
        string $mensajeAbreviatura
    ): array {
        $errores = [];

        $nombreDuplicado = mb_strtolower(trim((string) ($duplicada['esthab_nombre'] ?? '')), 'UTF-8')
            === mb_strtolower($nombre, 'UTF-8');

        $abreviaturaDuplicada = strtoupper(trim((string) ($duplicada['esthab_abreviatura'] ?? '')))
            === $abreviatura;

        if ($nombreDuplicado) {
            $errores['esthab_nombre'] = $mensajeNombre;
        }

        if ($abreviaturaDuplicada) {
            $errores['esthab_abreviatura'] = $mensajeAbreviatura;
        }

        return $errores;
    }
}
