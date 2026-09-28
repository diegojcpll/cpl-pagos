<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Repositories\Pagos\Administrar\RegionRepository;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/** Migrado desde api/regiones.php. */
final class RegionService
{
    public function __construct(private readonly RegionRepository $repositorio)
    {
    }

    /** @return array<int,array{id:int,nombre:string,abreviatura:string}> */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila) => [
                'id' => (int) $fila['regnat_id'],
                'nombre' => trim((string) ($fila['regnat_nombre'] ?? '')),
                'abreviatura' => trim((string) ($fila['regnat_abreviatura'] ?? '')),
            ],
            $this->repositorio->listar()
        );
    }

    /** @return array{id:int,nombre:string,abreviatura:string} */
    public function crear(string $nombre, string $abreviatura): array
    {
        [$nombre, $abreviatura] = $this->validar($nombre, $abreviatura);

        if ($this->repositorio->existePorNombre($nombre)) {
            throw new ValidationException(['regnat_nombre' => 'Ya existe una región natural con este nombre.'], 'Ya existe una región natural con este nombre.');
        }

        $id = $this->repositorio->crear($nombre, $abreviatura !== '' ? $abreviatura : null);

        return ['id' => $id, 'nombre' => $nombre, 'abreviatura' => $abreviatura];
    }

    /** @return array{id:int,nombre:string,abreviatura:string} */
    public function actualizar(int $id, string $nombre, string $abreviatura): array
    {
        if ($id <= 0) {
            throw new ValidationException(['regnat_id' => 'No se recibió un identificador válido.'], 'La región natural seleccionada no es válida.');
        }

        if (!$this->repositorio->existe($id)) {
            throw new RegistroNoEncontradoException('La región natural no fue encontrada.');
        }

        [$nombre, $abreviatura] = $this->validar($nombre, $abreviatura);

        if ($this->repositorio->existePorNombre($nombre, $id)) {
            throw new ValidationException(['regnat_nombre' => 'Ya existe otra región natural con este nombre.'], 'Ya existe otra región natural con este nombre.');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura !== '' ? $abreviatura : null);

        return ['id' => $id, 'nombre' => $nombre, 'abreviatura' => $abreviatura];
    }

    /** @return array{id:int,nombre:string} */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException(['regnat_id' => 'No se recibió un identificador válido.'], 'La región natural seleccionada no es válida.');
        }

        $region = $this->repositorio->obtener($id);
        if ($region === null) {
            throw new RegistroNoEncontradoException('La región natural no fue encontrada.');
        }

        $cantidadUbigeos = $this->repositorio->contarUbigeosAsignados($id);
        if ($cantidadUbigeos > 0) {
            $sufijo = $cantidadUbigeos === 1 ? ' ubigeo asignado.' : ' ubigeos asignados.';
            throw new RegistroEnUsoException(
                'No se puede eliminar la región natural porque tiene ' . $cantidadUbigeos . $sufijo . ' Puedes editarla o reasignar esos ubigeos primero.',
                $cantidadUbigeos
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new \RuntimeException('No se pudo confirmar la eliminación de la región natural.');
        }

        return ['id' => $id, 'nombre' => trim((string) ($region['regnat_nombre'] ?? ''))];
    }

    /** @return array{0:string,1:string} [nombre, abreviatura] */
    private function validar(string $nombre, string $abreviatura): array
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        if ($nombre === '') {
            throw new ValidationException(['regnat_nombre' => 'Ingresa el nombre.'], 'El nombre de la región natural es obligatorio.');
        }

        if (mb_strlen($nombre, 'UTF-8') > 255) {
            throw new ValidationException(['regnat_nombre' => 'El nombre admite como máximo 255 caracteres.'], 'El nombre ingresado es demasiado largo.');
        }

        if (mb_strlen($abreviatura, 'UTF-8') > 255) {
            throw new ValidationException(['regnat_abreviatura' => 'La abreviatura admite como máximo 255 caracteres.'], 'La abreviatura ingresada es demasiado larga.');
        }

        return [$nombre, $abreviatura];
    }
}
