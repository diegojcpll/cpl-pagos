<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Requisitos;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Requisitos\VerRequisitosRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/** Hermano de solo lectura de Establecer requisitos. Migrado desde api/gestion_colegiado/ver_requisitos.php. */
final class VerRequisitosService
{
    public function __construct(private readonly VerRequisitosRepository $repositorio)
    {
    }

    /** @return array{data:array<int,array<string,mixed>>,total:int,total_requisitos_activos:int} */
    public function listarColegiados(): array
    {
        $totalActivos = $this->repositorio->contarRequisitosActivos();
        $filas = $this->repositorio->listarColegiadosConAvance();

        $data = [];
        foreach ($filas as $fila) {
            $data[] = [
                'col_id' => (int) $fila['col_id'],
                'num_colegiatura' => trim((string) ($fila['col_nro_registro_cpp'] ?? (string) $fila['col_id'])),
                'nombre_colegiado' => $this->nombreCompleto($fila, (int) $fila['col_id']),
                'cumplidos' => (int) $fila['cumplidos'],
                // Requisitos que aplican a su categoría (Art. 13 ordinarios / Art. 14 transitorios).
                'total' => (int) ($fila['total_aplicables'] ?? $totalActivos),
            ];
        }

        return ['data' => $data, 'total' => count($data), 'total_requisitos_activos' => $totalActivos];
    }

    /** @return array<string,mixed> */
    public function obtenerDetalle(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException('Identificador de colegiado no válido.');
        }

        $colegiado = $this->repositorio->buscarColegiadoPorId($colId);

        if ($colegiado === null) {
            throw new RegistroNoEncontradoException('El colegiado no fue encontrado.');
        }

        $filas = $this->repositorio->listarChecklistPorColegiado($colId);

        $requisitos = [];
        foreach ($filas as $fila) {
            $requisitos[] = [
                'req_id' => (int) $fila['req_id'],
                'req_nombre_app' => (string) $fila['req_nombre_app'],
                'req_nombre_web' => (string) $fila['req_nombre_web'],
                'req_abreviatura' => (string) $fila['req_abreviatura'],
                'req_inactivo' => (int) $fila['req_estado'] === 0,
                'cumplido' => (int) $fila['rc_estado'] === 1,
            ];
        }

        return [
            'col_id' => (int) $colegiado['col_id'],
            'num_colegiatura' => trim((string) ($colegiado['col_nro_registro_cpp'] ?? (string) $colegiado['col_id'])),
            'nombre_colegiado' => $this->nombreCompleto($colegiado, (int) $colegiado['col_id']),
            'requisitos' => $requisitos,
        ];
    }

    /** @param array<string,mixed> $fila */
    private function nombreCompleto(array $fila, int $colId): string
    {
        $nombre = trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? '') . ', ' . ($fila['per_nombres'] ?? ''));

        return $nombre !== ',' ? $nombre : ('colegiado #' . $colId);
    }
}
