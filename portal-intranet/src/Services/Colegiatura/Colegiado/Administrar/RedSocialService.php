<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiado\Administrar\RedSocialDto;
use PortalIntranet\Repositories\Colegiatura\Colegiado\Administrar\RedSocialRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\Administrar\RedSocialValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/**
 * Orquesta validar -> repositorio -> DTO para Red social. Mismo patrón
 * que AseguradoraService, con un campo adicional (uso).
 */
final class RedSocialService
{
    public function __construct(private readonly RedSocialRepository $repositorio)
    {
    }

    /** @return RedSocialDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): RedSocialDto => RedSocialDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $abreviatura, string $uso, bool $activo): RedSocialDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $uso = preg_replace('/\s+/u', ' ', trim($uso)) ?? trim($uso);
        $estado = $activo ? '1' : '0';

        $errores = RedSocialValidator::validar($nombre, $abreviatura, $uso);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre) !== null) {
            $errores['rs_nombre'] = 'Ya existe una red social con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $id = $this->repositorio->crear($nombre, $abreviatura, $uso, $estado);

        return RedSocialDto::desdeFila([
            'rs_id' => $id,
            'rs_nombre' => $nombre,
            'rs_abreviatura' => $abreviatura,
            'rs_uso' => $uso,
            'rs_estado' => $estado,
        ]);
    }

    public function actualizar(int $id, string $nombre, string $abreviatura, string $uso, bool $activo): RedSocialDto
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La red social no fue encontrada.');
        }

        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));
        $uso = preg_replace('/\s+/u', ' ', trim($uso)) ?? trim($uso);
        $estado = $activo ? '1' : '0';

        $errores = RedSocialValidator::validar($nombre, $abreviatura, $uso);

        if ($errores === [] && $this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            $errores['rs_nombre'] = 'Ya existe otra red social con este nombre.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura, $uso, $estado);

        return RedSocialDto::desdeFila([
            'rs_id' => $id,
            'rs_nombre' => $nombre,
            'rs_abreviatura' => $abreviatura,
            'rs_uso' => $uso,
            'rs_estado' => $estado,
        ]);
    }

    public function cambiarEstado(int $id): RedSocialDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La red social no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['rs_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return RedSocialDto::desdeFila([...$actual, 'rs_estado' => $nuevoEstado]);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La red social no fue encontrada.');
        }

        $enlacesAsociados = $this->repositorio->contarEnlacesAsociados($id);

        if ($enlacesAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar la red social porque tiene ' . $enlacesAsociados
                    . ($enlacesAsociados === 1 ? ' enlace registrado.' : ' enlaces registrados.')
                    . ' Puedes editarla o desactivarla.',
                $enlacesAsociados
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación de la red social.');
        }
    }
}
