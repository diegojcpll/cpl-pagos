<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioRepository;
use PortalIntranet\Validators\Colegiatura\Colegiado\InformacionColegiado\CentroEstudioValidator;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Migrado desde api/gestion_colegiado/centros_estudio.php. */
final class CentroEstudioService
{
    public function __construct(private readonly CentroEstudioRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        $filas = $this->repositorio->listar();

        $data = [];
        foreach ($filas as $f) {
            $estado = (string) ($f['ceu_estado'] ?? '0');

            $data[] = [
                'ceu_id' => (int) ($f['ceu_id'] ?? 0),
                'ceu_tipo' => (string) ($f['ceu_tipo'] ?? 'Universidad'),
                'ceu_nombre' => trim((string) ($f['ceu_nombre'] ?? '')),
                'ceu_dep_prov' => trim((string) ($f['ceu_dep_prov'] ?? '')),
                'ceu_tipo_gestion' => (string) ($f['ceu_tipo_gestion'] ?? 'Pública'),
                'ceu_estado' => $estado,
                'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
            ];
        }

        return $data;
    }

    /** @return array<string,mixed> */
    public function obtener(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $fila = $this->repositorio->buscarPorId($id);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('Centro de estudio no encontrado.');
        }

        return $fila;
    }

    /** @param array<string,mixed> $input */
    public function guardar(string $accion, array $input): string
    {
        $id = (int) ($input['ceu_id'] ?? 0);
        $tipo = trim((string) ($input['ceu_tipo'] ?? 'Universidad'));
        $nombre = trim((string) ($input['ceu_nombre'] ?? ''));
        $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;
        $depProv = trim((string) ($input['ceu_dep_prov'] ?? ''));
        $gestion = trim((string) ($input['ceu_tipo_gestion'] ?? 'Pública'));

        $errores = CentroEstudioValidator::validar($tipo, $nombre, $depProv, $gestion);

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        /*
         * En actualizaciones, se valida el id y se confirma que el registro
         * exista ANTES de la búsqueda de duplicados: antes, un id inválido
         * con un nombre coincidente devolvía "ya existe" en vez del
         * "registro no válido/no encontrado" real.
         */
        if ($accion === 'actualizar') {
            if ($id <= 0) {
                throw new ValidationException('Centro de estudio no válido.');
            }

            if ($this->repositorio->buscarPorId($id) === null) {
                throw new RegistroNoEncontradoException('Centro de estudio no encontrado.');
            }
        }

        // Evita duplicados obvios: mismo nombre en el mismo departamento/provincia
        // (dos sedes con el mismo nombre en ciudades distintas sí son registros legítimos).
        if ($this->repositorio->existeDuplicado($nombre, $depProv, $accion === 'actualizar' ? $id : null)) {
            throw new ValidationException('Ya existe un centro de estudio con ese nombre en esa ubicación.', ['ceu_nombre' => 'Ya existe un registro igual.']);
        }

        if ($accion === 'actualizar') {
            $this->repositorio->actualizar($id, $tipo, $nombre, $depProv, $gestion);

            return 'Centro de estudio actualizado correctamente.';
        }

        $this->repositorio->crear($tipo, $nombre, $depProv, $gestion);

        return 'Centro de estudio registrado correctamente.';
    }

    /** @return array{ceu_id:int,ceu_estado:string,mensaje:string} */
    public function cambiarEstado(int $id): array
    {
        if ($id <= 0) {
            throw new ValidationException('Centro de estudio no válido.');
        }

        $actual = $this->repositorio->obtenerEstado($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('Centro de estudio no encontrado.');
        }

        // El nuevo estado siempre se calcula en el servidor a partir del valor
        // actual -- nunca se confía en un "nuevo estado" que mande el cliente.
        $nuevoEstado = $actual === '1' ? 0 : 1;
        $this->repositorio->actualizarEstado($id, $nuevoEstado);

        return [
            'ceu_id' => $id,
            'ceu_estado' => (string) $nuevoEstado,
            'mensaje' => $nuevoEstado === 1 ? 'Centro de estudio activado.' : 'Centro de estudio desactivado.',
        ];
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0) {
            throw new ValidationException('Centro de estudio no válido.');
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('Centro de estudio no encontrado.');
        }

        // FORMACION_PROFESIONAL.ceu_id referencia esta tabla -- bloquear el
        // borrado si hay formaciones académicas registradas contra este centro.
        $cantidad = $this->repositorio->contarFormacionesAsociadas($id);

        if ($cantidad > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el centro de estudio porque está en uso por ' . $cantidad . ($cantidad === 1 ? ' formación académica.' : ' formaciones académicas.') . ' Puedes editarlo o desactivarlo.',
                $cantidad
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RegistroEnUsoException('El centro de estudio ya no existe; puede que haya sido eliminado por otra persona.', 0);
        }
    }
}
