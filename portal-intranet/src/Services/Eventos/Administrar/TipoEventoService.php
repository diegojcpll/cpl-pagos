<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Administrar;

use PortalIntranet\Repositories\Eventos\Administrar\TipoEventoRepository;
use PortalIntranet\Validators\Eventos\Administrar\TipoEventoValidator;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio para Tipo de curso/evento. Migrado desde api/tipo_evento.php. */
final class TipoEventoService
{
    public function __construct(private readonly TipoEventoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<string,mixed> */
    public function crear(string $nombre, string $tipo, bool $activo): array
    {
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $tipo = strtoupper(trim($tipo));
        $estado = $activo ? '1' : '0';

        $errores = TipoEventoValidator::validar($nombre, $tipo);
        if ($errores !== []) {
            throw new ValidationException(array_values($errores)[0], $errores);
        }

        if ($this->repositorio->buscarDuplicado($nombre) !== null) {
            throw new ValidationException('Ya existe un tipo con este nombre.', ['tce_nombre' => 'Ya existe un tipo con este nombre.']);
        }

        $id = $this->repositorio->crear($nombre, $tipo !== '' ? $tipo : null, $estado);

        return $this->formatear(['tce_id' => $id, 'tce_nombre' => $nombre, 'tce_tipo' => $tipo, 'tce_estado' => $estado]);
    }

    /** @return array<string,mixed> */
    public function actualizar(int $id, string $nombre, string $tipo, bool $activo): array
    {
        if ($id <= 0) {
            throw new ValidationException('El tipo seleccionado no es válido.', ['tce_id' => 'No se recibió un identificador válido.']);
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El tipo no fue encontrado.');
        }

        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $tipo = strtoupper(trim($tipo));
        $estado = $activo ? '1' : '0';

        $errores = TipoEventoValidator::validar($nombre, $tipo);
        if ($errores !== []) {
            throw new ValidationException(array_values($errores)[0], $errores);
        }

        if ($this->repositorio->buscarDuplicado($nombre, $id) !== null) {
            throw new ValidationException('Ya existe otro tipo con este nombre.', ['tce_nombre' => 'Ya existe otro tipo con este nombre.']);
        }

        $this->repositorio->actualizar($id, $nombre, $tipo !== '' ? $tipo : null, $estado);

        return $this->formatear(['tce_id' => $id, 'tce_nombre' => $nombre, 'tce_tipo' => $tipo, 'tce_estado' => $estado]);
    }

    /** @return array<string,mixed> */
    public function cambiarEstado(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['tce_estado']) === '1' ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return $this->formatear([...$actual, 'tce_estado' => $nuevoEstado]);
    }

    /** @return array<string,mixed> */
    public function eliminar(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El tipo no fue encontrado.');
        }

        $cantidad = $this->repositorio->contarCursosEventosAsociados($id);

        if ($cantidad > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el tipo porque está asignado a ' . $cantidad
                    . ($cantidad === 1 ? ' curso/evento.' : ' cursos/eventos.')
                    . ' Puedes editarlo o desactivarlo.',
                $cantidad
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del tipo.');
        }

        return ['id' => $id, 'nombre' => trim((string) ($actual['tce_nombre'] ?? '')), 'puede_eliminar' => true];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        $estado = (string) ($fila['tce_estado'] ?? '0');

        return [
            'id' => (int) $fila['tce_id'],
            'nombre' => trim((string) ($fila['tce_nombre'] ?? '')),
            'tipo' => trim((string) ($fila['tce_tipo'] ?? '')),
            'estado' => $estado,
            'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
        ];
    }
}
