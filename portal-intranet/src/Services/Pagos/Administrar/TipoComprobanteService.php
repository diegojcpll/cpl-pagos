<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Administrar;

use PortalIntranet\Dto\Pagos\Administrar\TipoComprobanteDto;
use PortalIntranet\Repositories\Pagos\Administrar\TipoComprobanteRepository;
use PortalIntranet\Validators\Pagos\Administrar\TipoComprobanteValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

final class TipoComprobanteService
{
    public function __construct(private readonly TipoComprobanteRepository $repositorio)
    {
    }

    /** @return TipoComprobanteDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $fila): TipoComprobanteDto => TipoComprobanteDto::desdeFila($fila),
            $this->repositorio->listar()
        );
    }

    public function crear(string $id, string $nombre, string $abreviatura): TipoComprobanteDto
    {
        $id = strtoupper(trim($id));
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $errores = TipoComprobanteValidator::validar($id, $nombre, $abreviatura, esNuevo: true);

        if (!isset($errores['tcp_id']) && $this->repositorio->buscarPorId($id) !== null) {
            $errores['tcp_id'] = 'Ya existe un tipo de comprobante con este código.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $this->repositorio->crear($id, $nombre, $abreviatura);

        return TipoComprobanteDto::desdeFila(['tcp_id' => $id, 'tcp_nombre' => $nombre, 'tcp_abreviatura' => $abreviatura, 'tcp_estado' => '1']);
    }

    public function actualizar(string $id, string $nombre, string $abreviatura): TipoComprobanteDto
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $abreviatura = strtoupper(trim($abreviatura));

        $existente = $this->repositorio->buscarPorId($id);

        if ($existente === null) {
            throw new RegistroNoEncontradoException('El tipo de comprobante no fue encontrado.');
        }

        $errores = TipoComprobanteValidator::validar($id, $nombre, $abreviatura, esNuevo: false);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $this->repositorio->actualizar($id, $nombre, $abreviatura);

        return TipoComprobanteDto::desdeFila(['tcp_id' => $id, 'tcp_nombre' => $nombre, 'tcp_abreviatura' => $abreviatura, 'tcp_estado' => $existente['tcp_estado']]);
    }

    public function cambiarEstado(string $id): TipoComprobanteDto
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo de comprobante no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['tcp_estado'] === '1') ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        $actual['tcp_estado'] = $nuevoEstado;

        return TipoComprobanteDto::desdeFila($actual);
    }

    public function eliminar(string $id): void
    {
        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El tipo de comprobante no fue encontrado.');
        }

        $comprobantesAsociados = $this->repositorio->contarComprobantesAsociados($id);

        if ($comprobantesAsociados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar: tiene ' . $comprobantesAsociados . ($comprobantesAsociados === 1 ? ' comprobante emitido.' : ' comprobantes emitidos.'),
                $comprobantesAsociados
            );
        }

        $this->repositorio->eliminar($id);
    }
}
