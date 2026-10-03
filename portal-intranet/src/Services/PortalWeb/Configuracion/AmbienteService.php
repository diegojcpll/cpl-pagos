<?php
/**
 * PROPOSITO: Lógica de negocio de Ambientes. Orquesta Validator + Repository
 * y arma los datos tal como los consume la pantalla (JSON del listado).
 * No conoce HTTP ($_POST, headers) ni escribe SQL.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\AmbienteDto;
use PortalIntranet\Repositories\PortalWeb\Configuracion\AmbienteRepository;
use PortalIntranet\Validators\PortalWeb\Configuracion\AmbienteValidator;

final class AmbienteService
{
    public function __construct(
        private readonly AmbienteRepository $repository = new AmbienteRepository(),
        private readonly AmbienteValidator $validator = new AmbienteValidator()
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        $ambientes = [];

        foreach ($this->repository->listar() as $fila) {
            $estado = (int) ($fila['estado'] ?? 1);

            $ambientes[] = [
                'id' => (int) $fila['id'],
                'nombre' => $fila['nombre'] ?? '',
                'capacidad' => (int) ($fila['capacidad'] ?? 0),
                'precio_base' => (float) ($fila['precio_base'] ?? 0),
                'ruta_imagen' => $fila['ruta_imagen'] ?? '',
                'imagen_url' => $this->imagenUrl($fila['ruta_imagen'] ?? ''),
                'estado' => $estado,
                'estado_texto' => $estado === 1 ? 'Activo' : 'Mantenimiento',
            ];
        }

        return $ambientes;
    }

    public function registrar(AmbienteDto $dto): int
    {
        $this->validator->validarCreacion($dto);

        return $this->repository->guardar($dto);
    }

    public function actualizar(AmbienteDto $dto): void
    {
        $this->validator->validarEdicion($dto);

        $this->repository->actualizar($dto);
    }

    public function cambiarEstado(int $id, int $estado): bool
    {
        $this->validator->validarId($id, 'Datos inválidos.');
        $this->validator->validarEstado($estado);

        return $this->repository->cambiarEstado($id, $estado);
    }

    public function eliminar(int $id): bool
    {
        $this->validator->validarId($id);

        return $this->repository->eliminar($id);
    }

    /** Convierte la ruta guardada en BD en una URL usable por el navegador. */
    private function imagenUrl(?string $ruta): string
    {
        // Las imágenes de los ambientes viven en la raíz del dominio principal, no en el intranet.
        $basePath = MAIN_SITE_URL;
        $ruta = trim((string) $ruta);

        if ($ruta === '') {
            $ruta = AmbienteDto::IMAGEN_POR_DEFECTO;
        }

        if (preg_match('/^https?:\/\//i', $ruta) || ($basePath !== '' && str_starts_with($ruta, $basePath))) {
            return $ruta;
        }

        if (str_starts_with($ruta, '/')) {
            return rtrim($basePath, '/') . $ruta;
        }

        return rtrim($basePath, '/') . '/' . ltrim($ruta, '/');
    }
}
