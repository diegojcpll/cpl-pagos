<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar\RequisitoDto;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\RequisitoRepository;
use PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar\RequisitoValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio -> DTO para Requisito. */
final class RequisitoService
{
    public function __construct(private readonly RequisitoRepository $repositorio)
    {
    }

    /** @return RequisitoDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): RequisitoDto => RequisitoDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function obtener(int $id): RequisitoDto
    {
        $fila = $id > 0 ? $this->repositorio->buscarPorId($id) : null;

        if ($fila === null) {
            throw new RegistroNoEncontradoException('Requisito no encontrado.');
        }

        return RequisitoDto::desdeFila($fila);
    }

    public function crear(string $nombreWeb, string $nombreApp, string $abreviatura, ?int $catId = null): void
    {
        [$nombreWeb, $nombreApp, $abreviatura, $errores] = $this->normalizar($nombreWeb, $nombreApp, $abreviatura);
        $catId = $this->categoriaValida($catId);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        if ($this->repositorio->existeAbreviaturaDuplicada($abreviatura)) {
            throw new ValidationException(
                ['req_abreviatura' => 'Ya existe un requisito con esta abreviatura.'],
                'Ya existe un requisito con esa abreviatura.'
            );
        }

        $this->repositorio->crear($nombreWeb, $nombreApp, $abreviatura, $catId);
    }

    public function actualizar(int $id, string $nombreWeb, string $nombreApp, string $abreviatura, ?int $catId = null): void
    {
        [$nombreWeb, $nombreApp, $abreviatura, $errores] = $this->normalizar($nombreWeb, $nombreApp, $abreviatura);
        $catId = $this->categoriaValida($catId);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        if ($id <= 0) {
            throw new ValidationException([], 'Requisito no válido.');
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('Requisito no encontrado.');
        }

        if ($this->repositorio->existeAbreviaturaDuplicada($abreviatura, $id)) {
            throw new ValidationException(
                ['req_abreviatura' => 'Ya existe un requisito con esta abreviatura.'],
                'Ya existe un requisito con esa abreviatura.'
            );
        }

        $this->repositorio->actualizar($id, $nombreWeb, $nombreApp, $abreviatura, $catId);
    }

    public function cambiarEstado(int $id): RequisitoDto
    {
        $actual = $id > 0 ? $this->repositorio->buscarPorId($id) : null;

        if ($actual === null) {
            throw new RegistroNoEncontradoException('Requisito no encontrado.');
        }

        $nuevoEstado = ((string) $actual['req_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return RequisitoDto::desdeFila([...$actual, 'req_estado' => $nuevoEstado]);
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('Requisito no encontrado.');
        }

        $colegiadosAsociados = $this->repositorio->contarColegiadosAsociados($id);

        if ($colegiadosAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el requisito porque está asignado a ' . $colegiadosAsociados
                    . ($colegiadosAsociados === 1 ? ' colegiado.' : ' colegiados.')
                    . ' Puedes editarlo o desactivarlo.',
                $colegiadosAsociados
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            // Mismo criterio que categorias.php ante esta misma condición
            // de carrera (verificado-pero-ya-no-existe): 500 genérico, no
            // el 409 con mensaje dedicado que tenía el requisitos.php
            // original -- inalcanzable en la práctica, se acaba de
            // confirmar su existencia una línea antes.
            throw new RuntimeException('No se pudo confirmar la eliminación del requisito.');
        }
    }

    /** Solo Ordinario (1) y Transitorio (2) se incorporan por expediente (Art. 13 y 14); otro valor = todas. */
    private function categoriaValida(?int $catId): ?int
    {
        return $catId === 1 || $catId === 2 ? $catId : null;
    }

    /**
     * @return array{0:string,1:string,2:string,3:array<string,string>}
     */
    private function normalizar(string $nombreWeb, string $nombreApp, string $abreviatura): array
    {
        $nombreWeb = preg_replace('/\s+/u', ' ', trim($nombreWeb)) ?? trim($nombreWeb);
        $nombreApp = trim($nombreApp);
        $abreviatura = strtoupper(trim($abreviatura));

        $errores = RequisitoValidator::validar($nombreWeb, $abreviatura);

        return [$nombreWeb, $nombreApp, $abreviatura, $errores];
    }
}
