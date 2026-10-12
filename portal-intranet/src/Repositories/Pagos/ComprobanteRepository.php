<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/** Acceso a datos de COMPROBANTE_DE_PAGO / DETALLE_COMPROBANTE_DE_PAGO / PAGO_COMPROBANTE. */
final class ComprobanteRepository extends Repository
{
    private const SELECT_BASE = '
        c.cp_id, c.per_id, c.tcp_id, c.cp_serie, c.cp_numero_correlativo,
        c.cp_fecha_emision, c.cp_total_gravado, c.cp_total_inafecto, c.cp_igv, c.cp_total,
        c.cp_observacion, c.cp_son, c.cp_estado_sunat, t.tcp_nombre,
        COALESCE(NULLIF(TRIM(p.per_razon_social), \'\'),
                 TRIM(CONCAT_WS(\' \', p.per_ape_paterno, p.per_ape_materno, p.per_nombres))) AS receptor
    ';

    private const FROM_BASE = 'FROM COMPROBANTE_DE_PAGO c
        LEFT JOIN TIPO_COMPROBANTE_DE_PAGO t ON t.tcp_id = c.tcp_id
        LEFT JOIN PERSONA p ON p.per_id = c.per_id';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ' . self::SELECT_BASE . ' ' . self::FROM_BASE . ' ORDER BY c.cp_id DESC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ' . self::SELECT_BASE . ' ' . self::FROM_BASE . ' WHERE c.cp_id = ? LIMIT 1', [$id]);
    }

    /** Comprobante vigente (no anulado) que ya cubre este pago, si existe. */
    public function vigentePorPago(int $pagoId): ?array
    {
        return $this->consultarUna(
            "SELECT c.cp_id, c.cp_serie, c.cp_numero_correlativo
               FROM PAGO_COMPROBANTE pc
               JOIN COMPROBANTE_DE_PAGO c ON c.cp_id = pc.cp_id
              WHERE pc.pago_id = ? AND c.cp_estado_sunat = 'E' LIMIT 1",
            [$pagoId]
        );
    }

    /** Pagos activos que todavía no tienen comprobante vigente (para la bandeja "pendientes"). */
    public function pagosSinComprobante(): array
    {
        return $this->consultar("
            SELECT pg.pago_id, pg.pago_fecha, pg.per_id, pg.pago_total_pagado,
                   p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social
              FROM PAGO pg
              JOIN PERSONA p ON p.per_id = pg.per_id
             WHERE pg.pago_estado = 'A'
               AND NOT EXISTS (
                    SELECT 1 FROM PAGO_COMPROBANTE pc
                    JOIN COMPROBANTE_DE_PAGO c ON c.cp_id = pc.cp_id
                   WHERE pc.pago_id = pg.pago_id AND c.cp_estado_sunat = 'E'
               )
             ORDER BY pg.pago_fecha DESC
        ");
    }

    /** Próximo correlativo de una serie, bloqueando la fila para que dos emisiones simultáneas no choquen. */
    public function siguienteCorrelativo(string $serie): string
    {
        $fila = $this->consultarUna(
            'SELECT MAX(CAST(cp_numero_correlativo AS UNSIGNED)) AS n FROM COMPROBANTE_DE_PAGO WHERE cp_serie = ? FOR UPDATE',
            [$serie]
        );

        return (string) ((int) ($fila['n'] ?? 0) + 1);
    }

    public function crear(
        int $perId,
        string $tcpId,
        string $serie,
        string $correlativo,
        float $gravado,
        float $inafecto,
        float $igv,
        float $total,
        string $observacion,
        string $son
    ): int {
        $this->ejecutar(
            "INSERT INTO COMPROBANTE_DE_PAGO
                (per_id, tcp_id, cp_serie, cp_numero_correlativo, cp_fecha_emision, cp_hora_emision,
                 cp_total_gravado, cp_total_inafecto, cp_igv, cp_total, cp_observacion, cp_son, cp_estado_sunat)
             VALUES (?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?, ?, 'E')",
            [$perId, $tcpId, $serie, $correlativo, $gravado, $inafecto, $igv, $total, $observacion !== '' ? $observacion : null, $son]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function crearDetalle(int $cpId, int $deuId, string $descripcion, int $cantidad, float $precioUnitario, bool $afectoIgv, float $subtotal): void
    {
        $this->ejecutar(
            'INSERT INTO DETALLE_COMPROBANTE_DE_PAGO
                (cp_id, deu_id, dcp_descripcion, dcp_cantidad, dcp_precio_unitario, dcp_descuento, dcp_afecto_igv, dcp_subtotal)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?)',
            [$cpId, $deuId, $descripcion, $cantidad, $precioUnitario, $afectoIgv ? 1 : 0, $subtotal]
        );
    }

    public function vincularPago(int $pagoId, int $cpId): void
    {
        $this->ejecutar('INSERT INTO PAGO_COMPROBANTE (pago_id, cp_id) VALUES (?, ?)', [$pagoId, $cpId]);
    }

    public function anular(int $cpId, string $observacion): int
    {
        $stmt = $this->ejecutar(
            "UPDATE COMPROBANTE_DE_PAGO SET cp_estado_sunat = 'A', cp_observacion = ? WHERE cp_id = ? AND cp_estado_sunat = 'E'",
            [$observacion, $cpId]
        );

        return $stmt->rowCount();
    }
}
