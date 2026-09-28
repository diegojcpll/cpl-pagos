<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\ConceptoCobroDto;
use PortalIntranet\Repositories\Pagos\Administrar\ConceptoCobroRepository;
use PortalIntranet\Validators\Pagos\Administrar\ConceptoCobroValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class ConceptoCobroService
{
    public function __construct(private readonly ConceptoCobroRepository $repositorio)
    {
    }

    /** @return ConceptoCobroDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): ConceptoCobroDto => ConceptoCobroDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $codigo, string $nombre, string $descripcion, bool $afectoIgv): ConceptoCobroDto
    {
        $codigo = trim($codigo);
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $errores = ConceptoCobroValidator::validar($codigo, $nombre, $descripcion);

        if (!isset($errores['conc_codigo']) && $this->repositorio->buscarPorCodigo($codigo) !== null) {
            $errores['conc_codigo'] = 'Ya existe un concepto de cobro con este código.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $afectoIgvSql = $afectoIgv ? '1' : '0';
        $id = $this->repositorio->crear($codigo, $nombre, $descripcion, $afectoIgvSql);

        return ConceptoCobroDto::desdeFila([
            'conc_id' => $id, 'conc_codigo' => $codigo, 'conc_nombre' => $nombre,
            'conc_descripcion' => $descripcion, 'conc_afecto_igv' => $afectoIgvSql, 'conc_estado' => '1',
        ]);
    }

    public function actualizar(int $id, string $codigo, string $nombre, string $descripcion, bool $afectoIgv): ConceptoCobroDto
    {
        $codigo = trim($codigo);
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $errores = ConceptoCobroValidator::validar($codigo, $nombre, $descripcion);

        if (!isset($errores['conc_codigo']) && $this->repositorio->buscarPorCodigo($codigo, excluirId: $id) !== null) {
            $errores['conc_codigo'] = 'Ya existe otro concepto de cobro con este código.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $afectoIgvSql = $afectoIgv ? '1' : '0';
        $this->repositorio->actualizar($id, $codigo, $nombre, $descripcion, $afectoIgvSql);

        return ConceptoCobroDto::desdeFila([
            'conc_id' => $id, 'conc_codigo' => $codigo, 'conc_nombre' => $nombre,
            'conc_descripcion' => $descripcion, 'conc_afecto_igv' => $afectoIgvSql,
            'conc_estado' => $existente['conc_estado'],
        ]);
    }

    public function cambiarEstado(int $id): ConceptoCobroDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['conc_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        $actual['conc_estado'] = $nuevoEstado;

        return ConceptoCobroDto::desdeFila($actual);
    }

    public function eliminar(int $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El concepto de cobro no fue encontrado.');
        }

        $deudasAsociadas = $this->repositorio->contarDeudasAsociadas($id);

        if ($deudasAsociadas > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar: tiene ' . $deudasAsociadas . ($deudasAsociadas === 1 ? ' deuda registrada.' : ' deudas registradas.'),
                $deudasAsociadas
            );
        }

        $this->repositorio->eliminar($id);
    }
}
