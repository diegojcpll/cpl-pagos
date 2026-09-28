<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\CdlRedSocialDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\CdlRedSocialRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\CdlRedSocialValidator;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio -> DTO para los enlaces de redes sociales del colegio. */
final class CdlRedSocialService
{
    public function __construct(private readonly CdlRedSocialRepository $repositorio)
    {
    }

    /** @return CdlRedSocialDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): CdlRedSocialDto => CdlRedSocialDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCdls(): array
    {
        return array_map(
            static fn (array $fila): array => [
                'id' => (int) $fila['cdl_id'],
                'nombre' => trim((string) ($fila['cdl_nombre'] ?? '')),
            ],
            $this->repositorio->listarCdls()
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function listarRedes(): array
    {
        return array_map(
            static fn (array $fila): array => [
                'id' => (int) $fila['rs_id'],
                'nombre' => trim((string) ($fila['rs_nombre'] ?? '')),
            ],
            $this->repositorio->listarRedes()
        );
    }

    public function crear(int $cdlId, int $rsId, string $enlace, bool $activo): CdlRedSocialDto
    {
        $enlace = trim($enlace);
        $estado = $activo ? '1' : '0';

        $errores = CdlRedSocialValidator::validar($cdlId, $rsId, $enlace);

        if ($errores === [] && $this->repositorio->buscarDuplicado($cdlId, $rsId) !== null) {
            $errores['rs_id'] = 'Este colegio ya tiene un enlace registrado para esta red social.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $id = $this->repositorio->crear($cdlId, $rsId, $enlace, $estado);

        return $this->obtenerODisparar($id);
    }

    public function actualizar(int $id, int $cdlId, int $rsId, string $enlace, bool $activo): CdlRedSocialDto
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El enlace no fue encontrado.');
        }

        $enlace = trim($enlace);
        $estado = $activo ? '1' : '0';

        $errores = CdlRedSocialValidator::validar($cdlId, $rsId, $enlace);

        if ($errores === [] && $this->repositorio->buscarDuplicado($cdlId, $rsId, $id) !== null) {
            $errores['rs_id'] = 'Este colegio ya tiene otro enlace registrado para esta red social.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $this->repositorio->actualizar($id, $cdlId, $rsId, $enlace, $estado);

        return $this->obtenerODisparar($id);
    }

    public function cambiarEstado(int $id): CdlRedSocialDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El enlace no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['cdlrs_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return $this->obtenerODisparar($id);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El enlace no fue encontrado.');
        }

        // A diferencia de RedSocialRepository (catálogo), nadie referencia
        // cdlrs_id como FK -- no hace falta bloquear por relaciones.
        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del enlace.');
        }
    }

    private function obtenerODisparar(int $id): CdlRedSocialDto
    {
        $fila = $this->repositorio->buscarPorId($id);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('El enlace no fue encontrado.');
        }

        return CdlRedSocialDto::desdeFila($fila);
    }
}
