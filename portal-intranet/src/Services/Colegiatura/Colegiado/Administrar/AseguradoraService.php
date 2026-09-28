<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\AseguradoraDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\AseguradoraRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\AseguradoraValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Aseguradora. Mismo patrón
 * que CategoriaService, conservando el contrato JSON y los mensajes que
 * ya tenía api/aseguradora.php (a diferencia de Categoría, aquí el
 * estado se puede fijar directamente al crear/editar, no solo con
 * cambiarEstado()).
 */
final class AseguradoraService
{
    public function __construct(private readonly AseguradoraRepository $repositorio)
    {
    }

    /** @return AseguradoraDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): AseguradoraDto => AseguradoraDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $abreviatura, bool $activo): AseguradoraDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $estado = $activo ? '1' : '0';

        $errores = AseguradoraValidator::validar($nombre, $abreviatura);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre) !== null) {
            $errores['aseg_nombre'] = 'Ya existe una aseguradora con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Ya existe una aseguradora con este nombre.');
        }

        $id = $this->repositorio->crear($nombre, $abreviatura, $estado);

        return AseguradoraDto::desdeFila([
            'aseg_id' => $id,
            'aseg_nombre' => $nombre,
            'aseg_abreviatura' => $abreviatura,
            'aseg_estado' => $estado,
        ]);
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, bool $activo): AseguradoraDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $estado = $activo ? '1' : '0';

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La aseguradora no fue encontrada.');
        }

        $errores = AseguradoraValidator::validar($nombre, $abreviatura);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            $errores['aseg_nombre'] = 'Ya existe otra aseguradora con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Ya existe otra aseguradora con este nombre.');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura, $estado);

        return AseguradoraDto::desdeFila([
            'aseg_id' => $id,
            'aseg_nombre' => $nombre,
            'aseg_abreviatura' => $abreviatura,
            'aseg_estado' => $estado,
        ]);
    }

    public function cambiarEstado(int $id): AseguradoraDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La aseguradora no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['aseg_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return AseguradoraDto::desdeFila([
            'aseg_id' => $id,
            'aseg_nombre' => $actual['aseg_nombre'],
            'aseg_abreviatura' => $actual['aseg_abreviatura'],
            'aseg_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La aseguradora no fue encontrada.');
        }

        $colegiadosAsociados = $this->repositorio->contarColegiadosAsociados($id);

        if ($colegiadosAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar la aseguradora porque está asignada a ' . $colegiadosAsociados
                    . ($colegiadosAsociados === 1 ? ' colegiado.' : ' colegiados.')
                    . ' Puedes editarla o desactivarla.',
                $colegiadosAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }
}
