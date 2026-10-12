<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

final class CierreCajaRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('
            SELECT cc.*, tr.tra_apellidos_nombres
              FROM CIERRE_CAJA cc
              LEFT JOIN TRABAJADOR tr ON tr.tra_id = cc.tra_id
             ORDER BY cc.cc_fecha DESC, cc.cc_id DESC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorFecha(string $fecha): ?array
    {
        return $this->consultarUna(
            'SELECT cc.*, tr.tra_apellidos_nombres
               FROM CIERRE_CAJA cc
               LEFT JOIN TRABAJADOR tr ON tr.tra_id = cc.tra_id
              WHERE cc.cc_fecha = ? LIMIT 1',
            [$fecha]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function detalle(int $cierreId): array
    {
        return $this->consultar(
            'SELECT ccd.*, fp.fp_nombre
               FROM CIERRE_CAJA_DETALLE ccd
               LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = ccd.fp_codigo
              WHERE ccd.cc_id = ?
              ORDER BY fp.fp_nombre',
            [$cierreId]
        );
    }

    /**
     * Totales que arroja el sistema (PAGO activo) para una fecha, agrupados por forma de pago.
     *
     * @return array<string,float> fp_codigo => monto
     */
    public function totalesSistemaPorFecha(string $fecha): array
    {
        $filas = $this->consultar(
            "SELECT fp_codigo, COALESCE(SUM(pago_total_pagado), 0) AS total
               FROM PAGO
              WHERE pago_estado = 'A' AND DATE(pago_fecha) = ?
              GROUP BY fp_codigo",
            [$fecha]
        );

        $totales = [];
        foreach ($filas as $f) {
            $totales[(string) $f['fp_codigo']] = (float) $f['total'];
        }

        return $totales;
    }

    public function crear(string $fecha, ?int $traId, float $totalSistema, float $totalDeclarado, string $observacion, ?int $usuId): int
    {
        $this->ejecutar(
            'INSERT INTO CIERRE_CAJA (cc_fecha, tra_id, cc_total_sistema, cc_total_declarado, cc_diferencia, cc_observacion, usu_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$fecha, $traId, $totalSistema, $totalDeclarado, round($totalDeclarado - $totalSistema, 2), $observacion !== '' ? $observacion : null, $usuId]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function crearDetalle(int $cierreId, string $fpCodigo, float $sistema, float $declarado): void
    {
        $this->ejecutar(
            'INSERT INTO CIERRE_CAJA_DETALLE (cc_id, fp_codigo, ccd_monto_sistema, ccd_monto_declarado) VALUES (?, ?, ?, ?)',
            [$cierreId, $fpCodigo, $sistema, $declarado]
        );
    }
}
