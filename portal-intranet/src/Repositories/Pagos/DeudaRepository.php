<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

final class DeudaRepository extends Repository
{
    private const SELECT_BASE = '
        d.deu_id, d.per_id, d.conc_id, d.ins_id, d.deu_descripcion, d.deu_monto_original,
        d.deu_saldo, d.deu_fecha_generacion, d.deu_fecha_vencimiento, d.deu_estado_deudor,
        cc.conc_nombre
    ';

    private const FROM_BASE = 'FROM DEUDA d LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id';

    /** @return array<int,array<string,mixed>> */
    public function listarPorPersona(int $perId): array
    {
        return $this->consultar(
            'SELECT ' . self::SELECT_BASE . ' ' . self::FROM_BASE
            // Las cuotas de meses futuros sin pagar no se muestran: la deuda del colegiado llega hasta el mes vigente
            . ' WHERE d.per_id = ? AND (d.deu_saldo <= 0 OR d.deu_fecha_generacion IS NULL OR d.deu_fecha_generacion <= NOW())'
            . ' ORDER BY d.deu_saldo > 0 DESC, d.deu_fecha_generacion DESC',
            [$perId]
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT ' . self::SELECT_BASE . ' ' . self::FROM_BASE . ' WHERE d.deu_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * DEUDA.ins_id enlaza una deuda con la inscripción que la originó
     * (ver extra_sql/adicional15_deuda_inscripcion.sql) -- usado por
     * "Gestionar pagos de eventos" para saber si una inscripción ya
     * tiene su deuda generada.
     *
     * @return array<string,mixed>|null
     */
    public function buscarPorInscripcion(int $insId): ?array
    {
        return $this->consultarUna(
            'SELECT ' . self::SELECT_BASE . ' ' . self::FROM_BASE . ' WHERE d.ins_id = ? LIMIT 1',
            [$insId]
        );
    }

    public function crear(int $perId, int $concId, string $descripcion, float $monto, ?string $fechaVencimiento, ?int $insId = null): int
    {
        $this->ejecutar(
            'INSERT INTO DEUDA (per_id, conc_id, ins_id, deu_descripcion, deu_monto_original, deu_saldo, deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, 1)',
            [$perId, $concId, $insId, $descripcion !== '' ? $descripcion : null, $monto, $monto, $fechaVencimiento]
        );

        return (int) $this->pdo->lastInsertId();
    }

    /** Saldo actual de la deuda bloqueando su fila (solo dentro de una transacción). */
    public function saldoBloqueado(int $id): ?float
    {
        $fila = $this->consultarUna('SELECT deu_saldo FROM DEUDA WHERE deu_id = ? FOR UPDATE', [$id]);

        return $fila === null ? null : (float) $fila['deu_saldo'];
    }

    public function actualizarSaldo(int $id, float $nuevoSaldo): void
    {
        $this->ejecutar(
            'UPDATE DEUDA SET deu_saldo = ?, deu_estado_deudor = ? WHERE deu_id = ?',
            [$nuevoSaldo, $nuevoSaldo > 0 ? 1 : 0, $id]
        );
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM DEUDA WHERE deu_id = ?', [$id]);
    }

    /** DETALLE_PAGO.deu_id referencia esta tabla (fk_detalle_pago_deu_id). */
    public function contarPagosAplicados(int $id): int
    {
        return $this->contarRelaciones('DETALLE_PAGO', 'deu_id', $id);
    }
}
