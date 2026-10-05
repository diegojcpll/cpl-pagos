<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\BannerRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio para portal_banner. Mensajes preservados 1:1 respecto a api/banners_accesos.php. */
final class BannerService
{
    public function __construct(private readonly BannerRepository $repositorio)
    {
    }

    /**
     * @param array{estado?:string,tipo?:string,q?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        return $this->repositorio->listar($filtros);
    }

    public function crear(string $nombre, string $imagen, string $tipo, ?string $link): void
    {
        if ($nombre === '' || $imagen === '') {
            throw new ValidationException([], 'Nombre e imagen son obligatorios');
        }

        $tipo = $tipo !== '' ? $tipo : 'carrusel';

        $this->repositorio->crear($nombre, $tipo, $imagen, $link !== '' ? $link : null);
    }

    public function actualizar(int $id, string $nombre, string $tipo, ?string $imagen, ?string $link): void
    {
        if ($id <= 0 || $nombre === '') {
            throw new ValidationException([], 'Datos incompletos');
        }

        $tipo = $tipo !== '' ? $tipo : 'carrusel';

        $this->repositorio->actualizar($id, $nombre, $tipo, $imagen, $link !== '' ? $link : null);
    }

    public function cambiarEstado(int $id, int $estado): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'Datos incompletos');
        }

        $this->repositorio->cambiarEstado($id, $estado);
    }

    /** Mueve un banner activo a la posición indicada (1 = primero) en el portal público. */
    public function cambiarOrden(int $id, int $posicion): void
    {
        if ($id <= 0 || $posicion <= 0) {
            throw new ValidationException([], 'Datos incompletos');
        }

        try {
            $this->repositorio->cambiarOrden($id, $posicion);
        } catch (RuntimeException $e) {
            throw new ValidationException([], $e->getMessage());
        }
    }

    /** Borra el registro y devuelve la ruta de la imagen (para que el Controller elimine el archivo físico), o null si no la tenía. */
    public function eliminar(int $id): ?string
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido');
        }

        $banner = $this->repositorio->buscarPorId($id);

        if ($banner === null) {
            throw new RegistroNoEncontradoException('Banner no encontrado');
        }

        $this->repositorio->eliminar($id);

        $imagen = trim((string) ($banner['ban_imagen'] ?? ''));

        return $imagen !== '' ? $imagen : null;
    }
}
