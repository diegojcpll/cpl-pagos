<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\TipoDocumentoDto;
use PortalIntranet\Repositories\Pagos\Administrar\TipoDocumentoRepository;
use PortalIntranet\Validators\Pagos\Administrar\TipoDocumentoValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class TipoDocumentoService
{
    public function __construct(private readonly TipoDocumentoRepository $repositorio)
    {
    }

    /** @return TipoDocumentoDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): TipoDocumentoDto => TipoDocumentoDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $id, string $nombre, string $abreviatura, int $min = 1, int $max = 20, bool $soloNumeros = false): TipoDocumentoDto
    {
        $id = strtoupper(trim($id));
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $errores = TipoDocumentoValidator::validar($id, $nombre, $abreviatura, esNuevo: true, min: $min, max: $max);

        if (!isset($errores['tipo_dociden_id']) && $this->repositorio->buscarPorId($id) !== null) {
            $errores['tipo_dociden_id'] = 'Ya existe un tipo de documento con este código.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $this->repositorio->crear($id, $nombre, $abreviatura, $min, $max, $soloNumeros);

        return TipoDocumentoDto::desdeFila([
            'tipo_dociden_id' => $id, 'tipo_dociden_nombre' => $nombre,
            'tipo_dociden_abreviatura' => $abreviatura, 'tipo_dociden_estado' => '1',
            'tipo_dociden_long_min' => $min, 'tipo_dociden_long_max' => $max, 'tipo_dociden_solo_numeros' => $soloNumeros ? '1' : '0',
        ]);
    }

    public function actualizar(string $id, string $nombre, string $abreviatura, int $min = 1, int $max = 20, bool $soloNumeros = false): TipoDocumentoDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El tipo de documento no fue encontrado.');
        }

        $errores = TipoDocumentoValidator::validar($id, $nombre, $abreviatura, esNuevo: false, min: $min, max: $max);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura, $min, $max, $soloNumeros);

        return TipoDocumentoDto::desdeFila([
            'tipo_dociden_id' => $id, 'tipo_dociden_nombre' => $nombre,
            'tipo_dociden_abreviatura' => $abreviatura, 'tipo_dociden_estado' => $existente['tipo_dociden_estado'],
            'tipo_dociden_long_min' => $min, 'tipo_dociden_long_max' => $max, 'tipo_dociden_solo_numeros' => $soloNumeros ? '1' : '0',
        ]);
    }

    public function cambiarEstado(string $id): TipoDocumentoDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo de documento no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['tipo_dociden_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);
        $actual['tipo_dociden_estado'] = $nuevoEstado;

        return TipoDocumentoDto::desdeFila($actual);
    }

    public function eliminar(string $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El tipo de documento no fue encontrado.');
        }

        $relaciones = $this->repositorio->contarTodasLasRelaciones($id);

        if ($relaciones !== []) {
            // Plurales explícitos: "familiar" no se pluraliza agregando
            // "s" (daría "familiars"), es "familiares".
            $plurales = ['persona' => 'personas', 'familiar' => 'familiares'];

            $detalle = [];
            foreach ($relaciones as $etiqueta => $cantidad) {
                $palabra = $cantidad === 1 ? $etiqueta : ($plurales[$etiqueta] ?? $etiqueta . 's');
                $detalle[] = $cantidad . ' ' . $palabra;
            }

            throw new RegistroEnUsoException(
                'No se puede eliminar: está en uso por ' . implode(' y ', $detalle) . '.',
                array_sum($relaciones)
            );
        }

        $this->repositorio->eliminar($id);
    }
}
