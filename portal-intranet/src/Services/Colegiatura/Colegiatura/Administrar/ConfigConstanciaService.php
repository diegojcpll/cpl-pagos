<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar\ConfigConstanciaDto;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\ConfigConstanciaRepository;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio -> DTO para Configuración de constancias. */
final class ConfigConstanciaService
{
    public function __construct(private readonly ConfigConstanciaRepository $repositorio)
    {
    }

    /** @return ConfigConstanciaDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): ConfigConstanciaDto => ConfigConstanciaDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function actualizar(int $id, mixed $numeroDescargasRaw): void
    {
        $errores = [];

        if ($id <= 0 || $this->repositorio->buscarConstanciaPorId($id) === null) {
            $errores['tit_id'] = 'El tipo de constancia seleccionado no es válido.';
        }

        if (!is_numeric($numeroDescargasRaw) || (int) $numeroDescargasRaw != $numeroDescargasRaw || (int) $numeroDescargasRaw < 0) {
            $errores['tit_numero_descargas'] = 'Ingresa un número entero de 0 a más.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $this->repositorio->actualizarNumeroDescargas($id, (int) $numeroDescargasRaw);
    }
}
