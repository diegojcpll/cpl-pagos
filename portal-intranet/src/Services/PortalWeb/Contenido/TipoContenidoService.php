<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\TipoContenidoRepository;
use PortalIntranet\Shared\ValidationException;

/** Migrado desde api/tipo_contenido.php. */
final class TipoContenidoService
{
    public function __construct(private readonly TipoContenidoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->repositorio->listar();
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        return $this->repositorio->obtener($id);
    }

    /** @return array<int,array<string,mixed>> */
    public function campos(int $tcId): array
    {
        return $this->repositorio->campos($tcId);
    }

    /** @param array<int,array<string,mixed>> $campos */
    public function crear(
        string $nombre,
        string $slug,
        string $descripcion,
        bool $estado,
        bool $requiereAprobacion,
        bool $menuPublico,
        array $campos
    ): int {
        [$nombre, $slug] = $this->validar($nombre, $slug);

        return $this->repositorio->crear($nombre, $slug, $descripcion, $estado, $requiereAprobacion, $menuPublico, $campos);
    }

    /** @param array<int,array<string,mixed>> $campos */
    public function editar(
        int $id,
        string $nombre,
        string $slug,
        string $descripcion,
        bool $estado,
        bool $requiereAprobacion,
        bool $menuPublico,
        array $campos
    ): void {
        if ($id <= 0) {
            throw new ValidationException(['tc_id' => 'Datos incompletos.']);
        }

        [$nombre, $slug] = $this->validar($nombre, $slug);

        $this->repositorio->editar($id, $nombre, $slug, $descripcion, $estado, $requiereAprobacion, $menuPublico, $campos);
    }

    public function cambiarEstado(int $id): bool
    {
        return $this->repositorio->cambiarEstado($id);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->tienePublicaciones($id)) {
            throw new ValidationException(['tc_id' => 'No se puede eliminar: tiene publicaciones asociadas.']);
        }

        $this->repositorio->eliminar($id);
    }

    /** @return array{0:string,1:string} [nombre, slug] */
    private function validar(string $nombre, string $slug): array
    {
        $nombre = trim($nombre);
        $slug = trim($slug);

        if ($nombre === '' || $slug === '') {
            throw new ValidationException(['tc_nombre' => 'Nombre y slug son requeridos.']);
        }

        if (!str_starts_with($slug, '/')) {
            $slug = '/' . $slug;
        }

        return [$nombre, $slug];
    }
}
