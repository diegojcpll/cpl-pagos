<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\AccesoRapidoRepository;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio para portal_acceso_rapido. Mensajes preservados 1:1 respecto a api/banners_accesos.php. */
final class AccesoRapidoService
{
    public function __construct(private readonly AccesoRapidoRepository $repositorio)
    {
    }

    /**
     * @param array{estado?:string,q?:string} $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listar(array $filtros): array
    {
        return $this->repositorio->listar($filtros);
    }

    public function crear(string $nombre, string $link, string $icono): void
    {
        if ($nombre === '' || $link === '' || $icono === '') {
            throw new ValidationException([], 'Nombre, link e ícono son obligatorios');
        }

        $this->repositorio->crear($nombre, trim($link), $icono);
    }

    public function actualizar(int $id, string $nombre, string $link, string $icono): void
    {
        if ($id <= 0 || $nombre === '') {
            throw new ValidationException([], 'Datos incompletos');
        }

        $this->repositorio->actualizar($id, $nombre, $link, $icono);
    }

    public function cambiarEstado(int $id, int $estado): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'Datos incompletos');
        }

        $this->repositorio->cambiarEstado($id, $estado);
    }

    /** Le asigna al acceso activo el número indicado (el más alto sale primero en el portal). */
    public function cambiarOrden(int $id, int $posicion): void
    {
        if ($id <= 0 || $posicion <= 0) {
            throw new ValidationException([], 'Datos incompletos');
        }

        try {
            $this->repositorio->cambiarOrden($id, $posicion);
        } catch (\RuntimeException $e) {
            throw new ValidationException([], $e->getMessage());
        }
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0) {
            throw new ValidationException([], 'ID requerido');
        }

        $this->repositorio->eliminar($id);
    }
}
