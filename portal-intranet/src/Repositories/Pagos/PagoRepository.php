<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

final class PagoRepository extends Repository
{
    /**
     * Un pago puede cubrir varias deudas a la vez (1 PAGO -> N
     * DETALLE_PAGO, ver RegistrarPagoService) -- por eso esto devuelve
     * una fila POR CADA deuda que cubrió, no una por pago: se expone
     * dp_monto_pagado (lo aplicado a esa deuda puntual), no
     * pago_total_pagado (el total del pago completo, que sería el
     * mismo número repetido en cada fila si el pago cubrió más de una).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarPorPersona(int $perId): array
    {
        return $this->consultar('
            SELECT
                pg.pago_id, pg.per_id, pg.pago_fecha, pg.pago_total_pagado, pg.fp_codigo, pg.tra_id,
                fp.fp_nombre, tr.tra_apellidos_nombres,
                dp.dp_monto_pagado, cc.conc_nombre AS deuda_cubierta
            FROM PAGO pg
            LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
            LEFT JOIN TRABAJADOR tr ON tr.tra_id = pg.tra_id
            LEFT JOIN DETALLE_PAGO dp ON dp.pago_id = pg.pago_id
            LEFT JOIN DEUDA d ON d.deu_id = dp.deu_id
            LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
            WHERE pg.per_id = ?
            ORDER BY pg.pago_fecha DESC, pg.pago_id DESC
        ', [$perId]);
    }

    /**
     * $traId va como NULL (no 0) cuando no se especifica trabajador:
     * PAGO.tra_id tiene FK real hacia TRABAJADOR y no existe (ni debe
     * crearse) un trabajador con id 0 -- insertar 0 ahí viola la FK
     * (SQLSTATE 23000), aunque la columna lo permita como DEFAULT.
     */
    public function crear(int $perId, float $monto, string $fpCodigo, ?int $traId): int
    {
        $this->ejecutar(
            'INSERT INTO PAGO (pago_fecha, per_id, pago_total_pagado, fp_codigo, tra_id) VALUES (NOW(), ?, ?, ?, ?)',
            [$perId, $monto, $fpCodigo, $traId !== null && $traId > 0 ? $traId : null]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function crearDetalle(int $pagoId, int $deuId, float $monto): void
    {
        $this->ejecutar(
            'INSERT INTO DETALLE_PAGO (pago_id, deu_id, dp_monto_pagado) VALUES (?, ?, ?)',
            [$pagoId, $deuId, $monto]
        );
    }
}
