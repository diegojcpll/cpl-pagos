<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de CONCEPTO_COBRO (conc_id es autoincremental). */
final class ConceptoCobroRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(
            'SELECT conc_id, conc_codigo, conc_nombre, conc_descripcion, conc_afecto_igv, conc_estado
             FROM CONCEPTO_COBRO ORDER BY conc_estado DESC, conc_nombre ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT conc_id, conc_codigo, conc_nombre, conc_descripcion, conc_afecto_igv, conc_estado
             FROM CONCEPTO_COBRO WHERE conc_id = ? LIMIT 1',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorCodigo(string $codigo, ?int $excluirId = null): ?array
    {
        if ($excluirId !== null) {
            return $this->consultarUna(
                'SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = ? AND conc_id <> ? LIMIT 1',
                [$codigo, $excluirId]
            );
        }

        return $this->consultarUna('SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = ? LIMIT 1', [$codigo]);
    }

    public function crear(string $codigo, string $nombre, string $descripcion, string $afectoIgv): int
    {
        $this->ejecutar(
            'INSERT INTO CONCEPTO_COBRO (conc_codigo, conc_nombre, conc_descripcion, conc_afecto_igv, conc_estado)
             VALUES (?, ?, ?, ?, 1)',
            [$codigo, $nombre, $descripcion !== '' ? $descripcion : null, $afectoIgv]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(int $id, string $codigo, string $nombre, string $descripcion, string $afectoIgv): void
    {
        $this->ejecutar(
            'UPDATE CONCEPTO_COBRO SET conc_codigo = ?, conc_nombre = ?, conc_descripcion = ?, conc_afecto_igv = ? WHERE conc_id = ?',
            [$codigo, $nombre, $descripcion !== '' ? $descripcion : null, $afectoIgv, $id]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        $this->ejecutar('UPDATE CONCEPTO_COBRO SET conc_estado = ? WHERE conc_id = ?', [$estado, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM CONCEPTO_COBRO WHERE conc_id = ?', [$id]);
    }

    /** DEUDA.conc_id referencia esta tabla (fk_deuda_conc_id). */
    public function contarDeudasAsociadas(int $id): int
    {
        return $this->contarRelaciones('DEUDA', 'conc_id', $id);
    }
}
