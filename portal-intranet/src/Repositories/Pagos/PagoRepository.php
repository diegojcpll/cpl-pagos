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
        $voucher = $this->tieneColumnaVoucher() ? 'pg.pago_voucher' : 'NULL AS pago_voucher';

        return $this->consultar('
            SELECT
                pg.pago_id, pg.per_id, pg.pago_fecha, pg.pago_total_pagado, pg.fp_codigo, pg.tra_id, ' . $voucher . ',
                fp.fp_nombre, tr.tra_apellidos_nombres,
                dp.dp_monto_pagado, cc.conc_nombre AS deuda_cubierta, d.deu_descripcion AS deuda_descripcion
            FROM PAGO pg
            LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
            LEFT JOIN TRABAJADOR tr ON tr.tra_id = pg.tra_id
            LEFT JOIN DETALLE_PAGO dp ON dp.pago_id = pg.pago_id
            LEFT JOIN DEUDA d ON d.deu_id = dp.deu_id
            LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
            WHERE pg.per_id = ? AND pg.pago_estado <> "X"
            ORDER BY pg.pago_fecha DESC, pg.pago_id DESC
        ', [$perId]);
    }

    /**
     * $traId va como NULL (no 0) cuando no se especifica trabajador:
     * PAGO.tra_id tiene FK real hacia TRABAJADOR y no existe (ni debe
     * crearse) un trabajador con id 0 -- insertar 0 ahí viola la FK
     * (SQLSTATE 23000), aunque la columna lo permita como DEFAULT.
     */
    public function crear(int $perId, float $monto, string $fpCodigo, ?int $traId, ?string $referencia = null, ?string $voucher = null): int
    {
        $tra = $traId !== null && $traId > 0 ? $traId : null;
        $ref = $referencia !== '' ? $referencia : null;

        // El comprobante adjunto (opcional) necesita la columna pago_voucher (migracion_pagos_voucher.sql)
        if ($voucher !== null && $voucher !== '') {
            $this->ejecutar(
                'INSERT INTO PAGO (pago_fecha, per_id, pago_total_pagado, fp_codigo, tra_id, pago_referencia, pago_voucher) VALUES (NOW(), ?, ?, ?, ?, ?, ?)',
                [$perId, $monto, $fpCodigo, $tra, $ref, $voucher]
            );
        } else {
            $this->ejecutar(
                'INSERT INTO PAGO (pago_fecha, per_id, pago_total_pagado, fp_codigo, tra_id, pago_referencia) VALUES (NOW(), ?, ?, ?, ?, ?)',
                [$perId, $monto, $fpCodigo, $tra, $ref]
            );
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** Ruta (relativa a la raíz del proyecto) del comprobante adjunto de un pago, si lo tiene. */
    public function rutaVoucher(int $pagoId): ?string
    {
        if (!$this->tieneColumnaVoucher()) {
            return null;
        }
        $fila = $this->consultarUna('SELECT pago_voucher FROM PAGO WHERE pago_id = ?', [$pagoId]);
        $ruta = $fila === null ? '' : trim((string) $fila['pago_voucher']);

        return $ruta !== '' ? $ruta : null;
    }

    private function tieneColumnaVoucher(): bool
    {
        static $existe = null;
        if ($existe === null) {
            $existe = $this->consultarUna("SHOW COLUMNS FROM PAGO LIKE 'pago_voucher'") !== null;
        }

        return $existe;
    }

    public function crearDetalle(int $pagoId, int $deuId, float $monto): void
    {
        $this->ejecutar(
            'INSERT INTO DETALLE_PAGO (pago_id, deu_id, dp_monto_pagado) VALUES (?, ?, ?)',
            [$pagoId, $deuId, $monto]
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT pg.*, fp.fp_nombre, tr.tra_apellidos_nombres
               FROM PAGO pg
               LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = pg.fp_codigo
               LEFT JOIN TRABAJADOR tr ON tr.tra_id = pg.tra_id
              WHERE pg.pago_id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Detalle de un pago puntual (una fila por deuda cubierta), usado
     * para armar las líneas de un COMPROBANTE_DE_PAGO a partir de un
     * pago ya registrado.
     *
     * @return array<int,array<string,mixed>>
     */
    public function detalleDePago(int $pagoId): array
    {
        return $this->consultar(
            'SELECT dp.dp_id, dp.pago_id, dp.deu_id, dp.dp_monto_pagado,
                    cc.conc_nombre, cc.conc_afecto_igv, d.deu_descripcion
               FROM DETALLE_PAGO dp
               JOIN DEUDA d ON d.deu_id = dp.deu_id
               LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE dp.pago_id = ?
              ORDER BY dp.dp_id',
            [$pagoId]
        );
    }

    public function marcarExtornado(int $pagoId, string $motivo): void
    {
        $this->ejecutar(
            "UPDATE PAGO SET pago_estado = 'X', pago_motivo_extorno = ? WHERE pago_id = ?",
            [$motivo, $pagoId]
        );
    }

    public function estaActivo(int $pagoId): bool
    {
        $fila = $this->consultarUna('SELECT pago_estado FROM PAGO WHERE pago_id = ?', [$pagoId]);

        return $fila !== null && (string) $fila['pago_estado'] === 'A';
    }
}
