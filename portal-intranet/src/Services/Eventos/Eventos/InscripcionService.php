<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;
use RuntimeException;

/**
 * Orquesta validar -> repositorio para INSCRIPCION. Migrado desde
 * api/inscripcion.php.
 *
 * Nota importante sobre ins_estado: a diferencia de todos los demás
 * campos "estado" del sistema (booleanos '1'/'0'), los registros reales
 * de INSCRIPCION usan ins_estado = 'I' -- un código categórico
 * (VARCHAR(1), probablemente "Inscrito"), no un interruptor
 * activo/inactivo. Se preserva el valor tal cual viene (recortado a 1
 * carácter, en mayúscula) y NO hay acción cambiar_estado -- no hay
 * evidencia de que sea un simple booleano.
 */
final class InscripcionService
{
    public function __construct(private readonly InscripcionRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return array_map([$this, 'formatear'], $this->repositorio->listar());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPersonas(): array
    {
        return array_map([$this, 'formatearPersona'], $this->repositorio->listarPersonas());
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCursos(): array
    {
        return array_map(
            static fn (array $fila): array => ['id' => (int) $fila['ce_id'], 'nombre' => trim((string) ($fila['ce_nombre'] ?? ''))],
            $this->repositorio->listarCursos()
        );
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function crear(array $input): array
    {
        [$perId, $ceId, $costo, $fecha, $estado] = $this->extraerCampos($input);

        $this->validarSelecciones($perId, $ceId);

        $id = $this->repositorio->crear($perId, $ceId, $costo, $fecha, $estado);

        return ['id' => $id];
    }

    /** @param array<string,mixed> $input @return array{id:int} */
    public function actualizar(int $id, array $input): array
    {
        if ($id <= 0) {
            throw new ValidationException('La inscripción seleccionada no es válida.');
        }

        if ($this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        [$perId, $ceId, $costo, $fecha, $estado] = $this->extraerCampos($input);

        $this->validarSelecciones($perId, $ceId);

        $this->repositorio->actualizar($id, $perId, $ceId, $costo, $fecha, $estado);

        return ['id' => $id];
    }

    public function eliminar(int $id): void
    {
        if ($id <= 0 || $this->repositorio->buscarPorId($id) === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        // Nadie referencia ins_id como FK -- no hace falta bloquear por
        // relaciones (a diferencia de curso_evento, donde INSCRIPCION sí
        // es la tabla que bloquea).
        if ($this->repositorio->eliminar($id) !== 1) {
            throw new RuntimeException('No se pudo confirmar la eliminación de la inscripción.');
        }
    }

    private function validarSelecciones(int $perId, int $ceId): void
    {
        if ($perId <= 0) {
            throw new ValidationException('Selecciona una persona.', ['per_id' => 'Selecciona una persona.']);
        }

        if ($ceId <= 0) {
            throw new ValidationException('Selecciona un curso o evento.', ['ce_id' => 'Selecciona un curso o evento.']);
        }
    }

    /** @param array<string,mixed> $input @return array{0:int,1:int,2:float,3:string,4:string} */
    private function extraerCampos(array $input): array
    {
        $perId = (int) ($input['per_id'] ?? 0);
        $ceId = (int) ($input['ce_id'] ?? 0);
        $costo = ($input['ins_costo'] ?? '') !== '' ? max(0.0, (float) $input['ins_costo']) : 0.0;

        $fecha = trim((string) ($input['ins_fecha'] ?? ''));
        $fecha = $fecha !== '' ? str_replace('T', ' ', $fecha) : date('Y-m-d H:i:s');

        $estado = strtoupper(trim((string) ($input['ins_estado'] ?? 'I')));
        $estado = $estado !== '' ? mb_substr($estado, 0, 1) : 'I';

        return [$perId, $ceId, $costo, $fecha, $estado];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatear(array $fila): array
    {
        return [
            'id' => (int) $fila['ins_id'],
            'perId' => $fila['per_id'] !== null ? (int) $fila['per_id'] : null,
            'perNombre' => $this->nombrePersona($fila),
            'ceId' => $fila['ce_id'] !== null ? (int) $fila['ce_id'] : null,
            'ceNombre' => trim((string) ($fila['ce_nombre'] ?? '')),
            'costo' => $fila['ins_costo'] !== null ? (float) $fila['ins_costo'] : null,
            'fecha' => $fila['ins_fecha'],
            'estado' => trim((string) ($fila['ins_estado'] ?? '')),
        ];
    }

    /** @param array<string,mixed> $fila @return array<string,mixed> */
    private function formatearPersona(array $fila): array
    {
        return ['id' => (int) $fila['per_id'], 'nombre' => $this->nombrePersona($fila)];
    }

    /** @param array<string,mixed> $fila */
    private function nombrePersona(array $fila): string
    {
        $apellidos = trim(((string) ($fila['per_ape_paterno'] ?? '')) . ' ' . ((string) ($fila['per_ape_materno'] ?? '')));

        return trim($apellidos !== '' ? $apellidos . ', ' . ((string) ($fila['per_nombres'] ?? '')) : (string) ($fila['per_nombres'] ?? ''));
    }
}
