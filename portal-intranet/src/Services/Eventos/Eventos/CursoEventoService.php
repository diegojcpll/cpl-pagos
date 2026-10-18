<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\CursoEventoRepository;
use PortalIntranet\Validators\Eventos\Eventos\CursoEventoValidator;
use PortalIntranet\Validators\RegistroEnUsoException;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/** Orquesta validar -> repositorio para CURSO_EVENTO. Migrado desde api/curso_evento.php. */
final class CursoEventoService
{
    public function __construct(private readonly CursoEventoRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarTipos(): array
    {
        return array_map(
            static fn (array $fila): array => ['id' => (int) $fila['tce_id'], 'nombre' => trim((string) ($fila['tce_nombre'] ?? ''))],
            $this->repositorio->listarTipos()
        );
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function crear(array $input): array
    {
        [$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado] = $this->extraerCampos($input);

        $errores = CursoEventoValidator::validar($nombre, $descripcion, $fechaInicio, $fechaFin);
        if ($errores !== []) {
            throw new ValidationException(array_values($errores)[0], $errores);
        }

        $id = $this->repositorio->crear($tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado);

        return ['id' => $id];
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function actualizar(int $id, array $input): array
    {
        if ($id <= 0) {
            throw new ValidationException('El curso o evento seleccionado no es válido.');
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('El curso o evento no fue encontrado.');
        }

        [$tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado] = $this->extraerCampos($input);

        $errores = CursoEventoValidator::validar($nombre, $descripcion, $fechaInicio, $fechaFin);
        if ($errores !== []) {
            throw new ValidationException(array_values($errores)[0], $errores);
        }

        $this->repositorio->actualizar($id, $tceId, $nombre, $descripcion, $fechaInicio, $fechaFin, $costoColegiado, $costoExterno, $horas, $creditos, $estado);

        return ['id' => $id];
    }

    /** @return array<string,mixed> */
    public function cambiarEstado(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El curso o evento no fue encontrado.');
        }

        $nuevoEstado = ((string) $actual['ce_estado']) === '1' ? '0' : '1';
        $this->repositorio->cambiarEstado($id, $nuevoEstado);

        return [
            'id' => $id,
            'estado' => $nuevoEstado,
            'estado_texto' => $nuevoEstado === '1' ? 'Activo' : 'Inactivo',
        ];
    }

    /** @return array<string,mixed> */
    public function eliminar(int $id): array
    {
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('El curso o evento no fue encontrado.');
        }

        $cantidad = $this->repositorio->contarInscripcionesAsociadas($id);

        if ($cantidad > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar el curso o evento porque tiene ' . $cantidad
                    . ($cantidad === 1 ? ' inscripción registrada.' : ' inscripciones registradas.')
                    . ' Puedes editarlo o desactivarlo.',
                $cantidad
            );
        }

        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación del curso o evento.');
        }

        return ['id' => $id, 'nombre' => trim((string) ($actual['ce_nombre'] ?? '')), 'puede_eliminar' => true];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{0:?int,1:string,2:string,3:?string,4:?string,5:?float,6:?float,7:?int,8:?int,9:string}
     */
    private function extraerCampos(array $input): array
    {
        return [
            !empty($input['tce_id']) ? (int) $input['tce_id'] : null,
            preg_replace('/\s+/u', ' ', trim((string) ($input['ce_nombre'] ?? ''))) ?? '',
            trim((string) ($input['ce_descripcion'] ?? '')),
            !empty($input['ce_fecha_inicio']) ? (string) $input['ce_fecha_inicio'] : null,
            !empty($input['ce_fecha_fin']) ? (string) $input['ce_fecha_fin'] : null,
            $this->normalizarDecimalOpcional($input['ce_costo_colegiado'] ?? null),
            $this->normalizarDecimalOpcional($input['ce_costo_externo'] ?? null),
            $this->normalizarEnteroOpcional($input['ce_horas'] ?? null),
            $this->normalizarEnteroOpcional($input['ce_creditos'] ?? null),
            !empty($input['ce_estado']) ? '1' : '0',
        ];
    }

    private function normalizarDecimalOpcional(mixed $valor): ?float
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return max(0.0, (float) $valor);
    }

    private function normalizarEnteroOpcional(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return max(0, (int) $valor);
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        $estado = (string) ($fila['ce_estado'] ?? '0');

        return [
            'id' => (int) $fila['ce_id'],
            'tceId' => $fila['tce_id'] !== null ? (int) $fila['tce_id'] : null,
            'tceNombre' => trim((string) ($fila['tce_nombre'] ?? '')),
            'nombre' => trim((string) ($fila['ce_nombre'] ?? '')),
            'descripcion' => trim((string) ($fila['ce_descripcion'] ?? '')),
            'fechaInicio' => $fila['ce_fecha_inicio'],
            'fechaFin' => $fila['ce_fecha_fin'],
            'costoColegiado' => $fila['ce_costo_colegiado'] !== null ? (float) $fila['ce_costo_colegiado'] : null,
            'costoExterno' => $fila['ce_costo_externo'] !== null ? (float) $fila['ce_costo_externo'] : null,
            'horas' => $fila['ce_horas'] !== null ? (int) $fila['ce_horas'] : null,
            'creditos' => $fila['ce_creditos'] !== null ? (int) $fila['ce_creditos'] : null,
            'inscritos' => (int) ($fila['inscritos'] ?? 0),
            'estado' => $estado,
            'estado_texto' => $estado === '1' ? 'Activo' : 'Inactivo',
        ];
    }
}
