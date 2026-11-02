<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Administrar;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de CONCEPTO_COBRO (conc_id es autoincremental) y de su regla del Estatuto en concepto_regla
 * (% de la UIT, % para el Consejo Nacional y base legal; una regla por concepto, conc_id es la llave).
 */
final class ConceptoCobroRepository extends Repository
{
    private const SELECT_CONCEPTO = 'SELECT c.conc_id, c.conc_codigo, c.conc_nombre, c.conc_descripcion, c.conc_afecto_igv, c.conc_estado,
                    r.conc_id AS rg_conc_id, r.rg_pct_uit, r.rg_pct_nacional, r.rg_base
               FROM CONCEPTO_COBRO c
               LEFT JOIN concepto_regla r ON r.conc_id = c.conc_id';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT_CONCEPTO . ' ORDER BY c.conc_estado DESC, c.conc_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT_CONCEPTO . ' WHERE c.conc_id = ? LIMIT 1', [$id]);
    }

    /** Crea o reemplaza la regla del concepto. */
    public function guardarRegla(int $concId, ?float $pctUit, ?float $pctNacional, string $base): void
    {
        $this->ejecutar(
            'INSERT INTO concepto_regla (conc_id, rg_pct_uit, rg_pct_nacional, rg_base) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rg_pct_uit = VALUES(rg_pct_uit), rg_pct_nacional = VALUES(rg_pct_nacional), rg_base = VALUES(rg_base)',
            [$concId, $pctUit, $pctNacional, $base]
        );
    }

    public function eliminarRegla(int $concId): void
    {
        $this->ejecutar('DELETE FROM concepto_regla WHERE conc_id = ?', [$concId]);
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
        // concepto_regla no tiene llave foránea: se borra a mano para no dejar una regla huérfana
        $this->eliminarRegla($id);
        $this->ejecutar('DELETE FROM CONCEPTO_COBRO WHERE conc_id = ?', [$id]);
    }

    /** DEUDA.conc_id referencia esta tabla (fk_deuda_conc_id). */
    public function contarDeudasAsociadas(int $id): int
    {
        return $this->contarRelaciones('DEUDA', 'conc_id', $id);
    }
}
