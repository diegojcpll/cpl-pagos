<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Dto\Pagos\ComprobanteDto;
use PortalIntranet\Repositories\Pagos\ComprobanteRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Validators\Pagos\ComprobanteValidator;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Emite / anula COMPROBANTE_DE_PAGO a partir de un PAGO ya registrado
 * (ver RegistrarPagoService). Las líneas del comprobante se derivan
 * directamente de DETALLE_PAGO: una línea por cada deuda que ese pago
 * cubrió, igual que hacía pagos_modulo/api/pagos.php.
 *
 * IGV fijo en 18% sobre el monto de las líneas marcadas como
 * "afecto" (CONCEPTO_COBRO.conc_afecto_igv); el resto va como
 * inafecto. No calcula impuesto sobre precios "con IGV incluido": el
 * monto ya pagado se toma como base imponible.
 */
final class ComprobanteService
{
    private const IGV_TASA = 0.18;

    public function __construct(
        private readonly ComprobanteRepository $comprobantes,
        private readonly PagoRepository $pagos,
    ) {
    }

    /** @return ComprobanteDto[] */
    public function listar(): array
    {
        return array_map(
            static fn (array $f): ComprobanteDto => ComprobanteDto::desdeFila($f),
            $this->comprobantes->listar()
        );
    }

    /** @return array<int,array<string,mixed>> pagos activos sin comprobante vigente */
    public function pagosSinComprobante(): array
    {
        return $this->comprobantes->pagosSinComprobante();
    }

    public function emitir(int $pagoId, string $tcpId, string $serie, string $observacion): ComprobanteDto
    {
        $errores = ComprobanteValidator::validarEmision($pagoId, $tcpId);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $pago = $this->pagos->buscarPorId($pagoId);

        if ($pago === null) {
            throw new RegistroNoEncontradoException('El pago no fue encontrado.');
        }

        if ((string) $pago['pago_estado'] !== 'A') {
            throw new ValidationException(['pago_id' => 'El pago está extornado; no se le puede emitir comprobante.']);
        }

        $vigente = $this->comprobantes->vigentePorPago($pagoId);

        if ($vigente !== null) {
            throw new ValidationException([
                'pago_id' => 'Este pago ya tiene el comprobante ' . $vigente['cp_serie'] . '-' . $vigente['cp_numero_correlativo'] . '.',
            ]);
        }

        $lineas = $this->pagos->detalleDePago($pagoId);

        if ($lineas === []) {
            throw new ValidationException(['pago_id' => 'El pago no tiene deudas asociadas.']);
        }

        $serie = $serie !== '' ? $serie : 'B001';
        $gravado = 0.0;
        $inafecto = 0.0;

        foreach ($lineas as $l) {
            $monto = (float) $l['dp_monto_pagado'];

            if ((int) ($l['conc_afecto_igv'] ?? 0) === 1) {
                $gravado += $monto;
            } else {
                $inafecto += $monto;
            }
        }

        $igv = round($gravado * self::IGV_TASA / (1 + self::IGV_TASA), 2);
        $gravadoSinIgv = round($gravado - $igv, 2);
        $total = round($gravadoSinIgv + $igv + $inafecto, 2);
        $son = $this->montoEnLetras($total);

        $pdo = $this->comprobantes->conexion();
        $pdo->beginTransaction();

        try {
            $correlativo = $this->comprobantes->siguienteCorrelativo($serie);
            $cpId = $this->comprobantes->crear(
                (int) $pago['per_id'],
                $tcpId,
                $serie,
                $correlativo,
                $gravadoSinIgv,
                $inafecto,
                $igv,
                $total,
                $observacion,
                $son
            );

            foreach ($lineas as $l) {
                $monto = (float) $l['dp_monto_pagado'];
                $afecto = (int) ($l['conc_afecto_igv'] ?? 0) === 1;
                $descripcion = trim((string) ($l['conc_nombre'] ?? $l['deu_descripcion'] ?? 'Concepto'));

                $this->comprobantes->crearDetalle($cpId, (int) $l['deu_id'], $descripcion, 1, $monto, $afecto, $monto);
            }

            $this->comprobantes->vincularPago($pagoId, $cpId);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();

            throw new RuntimeException('No se pudo emitir el comprobante: ' . $error->getMessage(), previous: $error);
        }

        $fila = $this->comprobantes->buscarPorId($cpId);

        return ComprobanteDto::desdeFila($fila ?? []);
    }

    public function anular(int $cpId, string $observacion): void
    {
        $errores = ComprobanteValidator::validarObservacionObligatoria($observacion);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $comprobante = $this->comprobantes->buscarPorId($cpId);

        if ($comprobante === null) {
            throw new RegistroNoEncontradoException('El comprobante no fue encontrado.');
        }

        $filasAfectadas = $this->comprobantes->anular($cpId, trim($observacion));

        if ($filasAfectadas === 0) {
            throw new ValidationException(['cp_id' => 'El comprobante ya estaba anulado.']);
        }
    }

    private function montoEnLetras(float $total): string
    {
        $entero = (int) floor($total);
        $centimos = (int) round(($total - $entero) * 100);

        return 'SON ' . number_format($entero, 0, '.', ' ') . ' CON ' . str_pad((string) $centimos, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    }
}
