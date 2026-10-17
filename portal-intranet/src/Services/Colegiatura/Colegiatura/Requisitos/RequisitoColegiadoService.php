<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos\RequisitoColegiadoRepository;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta la pantalla "Establecer requisitos": el checklist de
 * REQUISITO por colegiado, sobre el cruce requisito_colegiado.
 */
final class RequisitoColegiadoService
{
    public function __construct(private readonly RequisitoColegiadoRepository $repositorio)
    {
    }

    /** @return array{colegiados: array<int,array<string,mixed>>, total_requisitos_activos: int} */
    public function listarColegiados(): array
    {
        $totalActivos = $this->repositorio->contarRequisitosActivos();

        $data = array_map(static function (array $f) use ($totalActivos): array {
            $nombreCompleto = trim(
                ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
            );

            if ($nombreCompleto === ',') {
                $nombreCompleto = 'colegiado #' . $f['col_id'];
            }

            return [
                'col_id' => (int) $f['col_id'],
                'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                'nombre_colegiado' => $nombreCompleto,
                'cumplidos' => (int) $f['cumplidos'],
                // Requisitos que aplican a su categoría (Art. 13 ordinarios / Art. 14 transitorios).
                'total' => (int) ($f['total_aplicables'] ?? $totalActivos),
            ];
        }, $this->repositorio->listarColegiadosConAvance());

        return ['colegiados' => $data, 'total_requisitos_activos' => $totalActivos];
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException([], 'Identificador de colegiado no válido.');
        }

        return array_map(
            static fn (array $f): array => [
                'req_id' => (int) $f['req_id'],
                'req_nombre_app' => (string) $f['req_nombre_app'],
                'req_nombre_web' => (string) $f['req_nombre_web'],
                'req_abreviatura' => (string) $f['req_abreviatura'],
                'req_inactivo' => (int) $f['req_estado'] === 0,
                'cumplido' => (int) $f['rc_estado'] === 1,
            ],
            $this->repositorio->listarPorColegiado($colId)
        );
    }

    /** @return array{col_id:int, req_id:int, cumplido:bool} */
    public function establecer(int $colId, int $reqId, mixed $cumplidoRaw): array
    {
        if ($colId <= 0) {
            throw new ValidationException([], 'colegiado no válido.');
        }

        if (!$this->repositorio->colegiadoExiste($colId)) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        if ($this->repositorio->esHonorario($colId)) {
            throw new ValidationException([], 'Los miembros honorarios no presentan requisitos de colegiatura (Estatuto Art. 15).');
        }

        if ($reqId <= 0 || !$this->repositorio->requisitoExiste($reqId)) {
            throw new RegistroNoEncontradoException('El requisito no fue encontrado.');
        }

        if (!is_bool($cumplidoRaw) && $cumplidoRaw !== 0 && $cumplidoRaw !== 1 && $cumplidoRaw !== '0' && $cumplidoRaw !== '1') {
            throw new ValidationException([], 'Estado no válido.');
        }

        // (bool) ya trata '0' como falso en PHP, igual que 0/false.
        $cumplido = ((bool) $cumplidoRaw) ? 1 : 0;

        $existente = $this->repositorio->buscarCruce($colId, $reqId);

        if ($existente !== null) {
            $this->repositorio->actualizarEstado((int) $existente['rc_id'], $cumplido);
        } else {
            $this->repositorio->insertar($colId, $reqId, $cumplido);
        }

        return ['col_id' => $colId, 'req_id' => $reqId, 'cumplido' => (bool) $cumplido];
    }

    /** @return array{col_id:int, marcados:int} */
    public function cumplirTodos(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException([], 'colegiado no válido.');
        }

        if (!$this->repositorio->colegiadoExiste($colId)) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        if ($this->repositorio->esHonorario($colId)) {
            throw new ValidationException([], 'Los miembros honorarios no presentan requisitos de colegiatura (Estatuto Art. 15).');
        }

        $marcados = $this->repositorio->marcarTodosCumplidos($colId);

        return ['col_id' => $colId, 'marcados' => $marcados];
    }
}
