<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\CentroLaboralDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\CentroLaboralRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\CentroLaboralValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio -> DTO para Centro laboral. */
final class CentroLaboralService
{
    public function __construct(private readonly CentroLaboralRepository $repositorio)
    {
    }

    /** @return CentroLaboralDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): CentroLaboralDto => CentroLaboralDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    /**
     * Departamento/provincia/distrito por separado (no concatenados en un
     * solo "nombre"), para el combo en cascada del formulario -- mismo
     * criterio que informaciones_laborales.php y familiares.php.
     *
     * @return array<int,array{id:string,departamento:string,provincia:string,distrito:string}>
     */
    public function listarUbigeos(): array
    {
        return array_map(static function (array $fila): array {
            return [
                'id' => trim((string) ($fila['ubigeo_id'] ?? '')),
                'departamento' => trim((string) ($fila['ubigeo_dep'] ?? '')),
                'provincia' => trim((string) ($fila['ubigeo_prov'] ?? '')),
                'distrito' => trim((string) ($fila['ubigeo_dis'] ?? '')),
            ];
        }, $this->repositorio->listarUbigeos());
    }

    public function crear(string $nombre, string $ruc, string $ubigeoId, bool $activo): CentroLaboralDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $ruc = trim($ruc);
        $ubigeoId = trim($ubigeoId);
        $estado = $activo ? '1' : '0';

        $errores = CentroLaboralValidator::validar($nombre, $ruc);

        if ($errores === [] && $ubigeoId !== '' && !$this->repositorio->existeUbigeo($ubigeoId)) {
            $errores['ubigeo_id'] = 'Selecciona un ubigeo válido.';
        }

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre) !== null) {
            $errores['cl_nombre'] = 'Ya existe un centro laboral con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $id = $this->repositorio->crear($nombre, $ruc !== '' ? $ruc : null, $ubigeoId !== '' ? $ubigeoId : null, $estado);

        return $this->obtener($id);
    }

    public function actualizar(int $id, string $nombre, string $ruc, string $ubigeoId, bool $activo): CentroLaboralDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $ruc = trim($ruc);
        $ubigeoId = trim($ubigeoId);
        $estado = $activo ? '1' : '0';

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El centro laboral no fue encontrado.');
        }

        $errores = CentroLaboralValidator::validar($nombre, $ruc);

        if ($errores === [] && $ubigeoId !== '' && !$this->repositorio->existeUbigeo($ubigeoId)) {
            $errores['ubigeo_id'] = 'Selecciona un ubigeo válido.';
        }

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            $errores['cl_nombre'] = 'Ya existe otro centro laboral con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $this->repositorio->actualizar($id, $nombre, $ruc !== '' ? $ruc : null, $ubigeoId !== '' ? $ubigeoId : null, $estado);

        return $this->obtener($id);
    }

    public function cambiarEstado(int $id): CentroLaboralDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El centro laboral no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['cl_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return $this->obtener($id);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El centro laboral no fue encontrado.');
        }

        $registrosLaborales = $this->repositorio->contarInformacionLaboralAsociada($id);

        if ($registrosLaborales > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el centro laboral porque está en uso por ' . $registrosLaborales
                    . ($registrosLaborales === 1 ? ' registro de información laboral.' : ' registros de información laboral.')
                    . ' Puedes editarlo o desactivarlo.',
                $registrosLaborales
            );
        }

        $this->repositorio->eliminar($id);
    }

    private function obtener(int $id): CentroLaboralDto
    {
        $fila = $this->repositorio->buscarPorId($id);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('El centro laboral no fue encontrado.');
        }

        return CentroLaboralDto::desdeFila($fila);
    }
}
