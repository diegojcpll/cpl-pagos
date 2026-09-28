<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Administrar;

use PortalIntranet\Dto\Colegiatura\Colegiatura\Administrar\CategoriaDto;
use PortalIntranet\Repositories\Colegiatura\Colegiatura\Administrar\CategoriaRepository;
use PortalIntranet\Validators\Colegiatura\Colegiatura\Administrar\CategoriaValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta validar -> repositorio -> DTO para Categorías. El Controller
 * (api/gestion_colegiado/categorias.php) no sabe nada de SQL ni de las
 * reglas de abajo, solo llama a estos métodos y traduce las excepciones
 * a respuestas HTTP. Piloto de la arquitectura por capas de Pagos
 * (app/Pagos/Services/FormaPagoService.php) aplicado a un catálogo de
 * colegiado, conservando el mismo contrato JSON y los mismos mensajes
 * que ya tenía api/gestion_colegiado/categorias.php.
 */
final class CategoriaService
{
    public function __construct(private readonly CategoriaRepository $repositorio)
    {
    }

    /** @return CategoriaDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): CategoriaDto => CategoriaDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $nombre, string $abreviatura): CategoriaDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $errores = CategoriaValidator::validar($nombre, $abreviatura);

        if ($errores === []) {
            $duplicada = $this->repositorio->buscarDuplicado($nombre, $abreviatura);

            if ($duplicada !== null) {
                $errores = $this->erroresDeDuplicado(
                    $duplicada,
                    $nombre,
                    $abreviatura,
                    'Ya existe una categoría con este nombre.',
                    'Ya existe una categoría con esta abreviatura.'
                );
            }
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'La categoría ya está registrada.');
        }

        // Nace activa; el estado se cambia luego con cambiarEstado().
        $id = $this->repositorio->crear($nombre, $abreviatura, '1');

        return CategoriaDto::desdeFila([
            'cat_id' => $id,
            'cat_nombre' => $nombre,
            'cat_abreviatura' => $abreviatura,
            'cat_estado' => '1',
        ]);
    }

    public function actualizar(int $id, string $nombre, string $abreviatura): CategoriaDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('La categoría no fue encontrada.');
        }

        $errores = CategoriaValidator::validar($nombre, $abreviatura);

        if ($errores === []) {
            $duplicada = $this->repositorio->buscarDuplicado($nombre, $abreviatura, $id);

            if ($duplicada !== null) {
                $errores = $this->erroresDeDuplicado(
                    $duplicada,
                    $nombre,
                    $abreviatura,
                    'Ya existe otra categoría con este nombre.',
                    'Ya existe otra categoría con esta abreviatura.'
                );
            }
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Los datos ingresados ya pertenecen a otra categoría.');
        }

        // No se modifica cat_estado durante la edición -- se cambia aparte.
        $this->repositorio->actualizar($id, $nombre, $abreviatura);

        return CategoriaDto::desdeFila([
            'cat_id' => $id,
            'cat_nombre' => $nombre,
            'cat_abreviatura' => $abreviatura,
            'cat_estado' => (string) $existente['cat_estado'],
        ]);
    }

    public function cambiarEstado(int $id): CategoriaDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('La categoría no fue encontrada.');
        }

        $nuevoEstado = ((string) $actual['cat_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return CategoriaDto::desdeFila([
            'cat_id' => $id,
            'cat_nombre' => $actual['cat_nombre'],
            'cat_abreviatura' => $actual['cat_abreviatura'],
            'cat_estado' => $nuevoEstado,
        ]);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La categoría no fue encontrada.');
        }

        $colegiadosAsociados = $this->repositorio->contarColegiadosAsociados($id);

        if ($colegiadosAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar la categoría porque está asignada a ' . $colegiadosAsociados
                    . ($colegiadosAsociados === 1 ? ' colegiado.' : ' colegiados.')
                    . ' Puedes editarla o desactivarla.',
                $colegiadosAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }

    /**
     * Determina, de una fila en conflicto, si choca por nombre, por
     * abreviatura, o por ambos -- mismo criterio que el categorias.php
     * original (un solo SELECT cubre las 2 columnas a la vez).
     *
     * @param array<string,mixed> $duplicada
     * @return array<string,string>
     */
    private function erroresDeDuplicado(
        array $duplicada,
        string $nombre,
        string $abreviatura,
        string $mensajeNombre,
        string $mensajeAbreviatura
    ): array {
        $errores = [];

        $nombreDuplicado = mb_strtolower(trim((string) ($duplicada['cat_nombre'] ?? '')), 'UTF-8')
            === mb_strtolower($nombre, 'UTF-8');

        $abreviaturaDuplicada = strtoupper(trim((string) ($duplicada['cat_abreviatura'] ?? '')))
            === $abreviatura;

        if ($nombreDuplicado) {
            $errores['cat_nombre'] = $mensajeNombre;
        }

        if ($abreviaturaDuplicada) {
            $errores['cat_abreviatura'] = $mensajeAbreviatura;
        }

        return $errores;
    }
}
