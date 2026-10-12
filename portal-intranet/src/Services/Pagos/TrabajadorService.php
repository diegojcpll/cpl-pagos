<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\TrabajadorRepository;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/** Migrado desde api/trabajador.php. */
final class TrabajadorService
{
    public function __construct(private readonly TrabajadorRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function crear(string $nombre, string $documento, bool $activo): array
    {
        [$nombre, $documento] = $this->validar($nombre, $documento);

        if ($documento !== '' && $this->repositorio->existePorDocumento($documento)) {
            throw new ValidationException(['tra_nro_dociden' => 'Ya existe un trabajador con este número de documento.'], 'Ya existe un trabajador con este número de documento.');
        }

        $estado = $activo ? '1' : '0';
        $id = $this->repositorio->crear($nombre, $documento !== '' ? $documento : null, $estado);

        return $this->formatear(['tra_id' => $id, 'tra_apellidos_nombres' => $nombre, 'tra_nro_dociden' => $documento, 'tra_estado' => $estado]);
    }

    /** @return array<string,mixed> */
    public function actualizar(int $id, string $nombre, string $documento, bool $activo): array
    {
        if ($id <= 0) {
            throw new ValidationException(['tra_id' => 'No se recibió un identificador válido.'], 'El trabajador seleccionado no es válido.');
        }

        if (!$this->repositorio->existe($id)) {
            throw new RegistroNoEncontradoException('El trabajador no fue encontrado.');
        }

        [$nombre, $documento] = $this->validar($nombre, $documento);

        if ($documento !== '' && $this->repositorio->existePorDocumento($documento, $id)) {
            throw new ValidationException(['tra_nro_dociden' => 'Ya existe otro trabajador con este número de documento.'], 'Ya existe otro trabajador con este número de documento.');
        }

        $estado = $activo ? '1' : '0';
        $this->repositorio->actualizar($id, $nombre, $documento !== '' ? $documento : null, $estado);

        return $this->formatear(['tra_id' => $id, 'tra_apellidos_nombres' => $nombre, 'tra_nro_dociden' => $documento, 'tra_estado' => $estado]);
    }

    /** @return array<string,mixed> */
    public function cambiarEstado(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException(['tra_id' => 'No se recibió un identificador válido.'], 'El trabajador seleccionado no es válido.');
        }

        $actual = $this->repositorio->obtener($id);
        if ($actual === null) {
            throw new RegistroNoEncontradoException('El trabajador no fue encontrado.');
        }

        $nuevoEstado = (string) ($actual['tra_estado'] ?? '0') === '1' ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        $actual['tra_estado'] = $nuevoEstado;

        return $this->formatear($actual);
    }

    /** @return array{id:int,nombre:string} */
    public function eliminar(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException(['tra_id' => 'No se recibió un identificador válido.'], 'El trabajador seleccionado no es válido.');
        }

        $trabajador = $this->repositorio->obtener($id);
        if ($trabajador === null) {
            throw new RegistroNoEncontradoException('El trabajador no fue encontrado.');
        }

        $cantidadPagos = $this->repositorio->contarPagosRegistrados($id);
        if ($cantidadPagos > 0) {
            $sufijo = $cantidadPagos === 1 ? ' pago registrado.' : ' pagos registrados.';
            throw new RegistroEnUsoException(
                'No se puede eliminar el trabajador porque tiene ' . $cantidadPagos . $sufijo . ' Puedes editarlo o desactivarlo.',
                $cantidadPagos
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new \RuntimeException('No se pudo confirmar la eliminación del trabajador.');
        }

        return ['id' => $id, 'nombre' => trim((string) ($trabajador['tra_apellidos_nombres'] ?? ''))];
    }

    /** @return array{0:string,1:string} [nombre, documento] */
    private function validar(string $nombre, string $documento): array
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $documento = trim($documento);

        if ($nombre === '') {
            throw new ValidationException(['tra_apellidos_nombres' => 'Ingresa los apellidos y nombres.'], 'Los apellidos y nombres son obligatorios.');
        }

        if (mb_strlen($nombre, 'UTF-8') > 255) {
            throw new ValidationException(['tra_apellidos_nombres' => 'Admite como máximo 255 caracteres.'], 'El nombre ingresado es demasiado largo.');
        }

        if ($documento !== '' && !preg_match('/^\d{6,15}$/', $documento)) {
            throw new ValidationException(['tra_nro_dociden' => 'Ingresa solo números (6 a 15 dígitos).'], 'El número de documento no es válido.');
        }

        return [$nombre, $documento];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        $estado = (string) ($fila['tra_estado'] ?? '0');

        return [
            'id' => (int) $fila['tra_id'],
            'nombre' => trim((string) ($fila['tra_apellidos_nombres'] ?? '')),
            'documento' => trim((string) ($fila['tra_nro_dociden'] ?? '')),
            'estado' => $estado,
            'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
        ];
    }
}
