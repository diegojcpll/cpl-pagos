<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Dto\Pagos\PagoDto;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Validators\Pagos\PagoValidator;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Registra un pago que cubre una o varias deudas (PAGO + N x
 * DETALLE_PAGO, en una sola transacción), sin importar de qué
 * concepto sean -- la siembra de datos real ya demuestra que un
 * mismo pago puede repartirse entre una cuota de colegiatura y una
 * inscripción a un evento a la vez, porque ambas son solo filas de
 * DEUDA.
 *
 * Compartido por GestionPagosColegiadoService y
 * GestionPagosEventosService: ninguno de los 2 sabe de SQL de
 * PAGO/DETALLE_PAGO, solo arman la lista de deudas a cubrir y llaman
 * a este Service.
 */
final class RegistrarPagoService
{
    public function __construct(
        private readonly DeudaRepository $deudas,
        private readonly PagoRepository $pagos,
    ) {
    }

    /**
     * @param array<int,array{deu_id:int,monto:float}> $aplicaciones
     * @return PagoDto[] una fila por cada deuda que cubrió este pago
     */
    public function registrar(array $aplicaciones, string $fpCodigo, int $traId, ?string $referencia = null): array
    {
        $errorFormaPago = PagoValidator::validarFormaPago($fpCodigo);

        if ($aplicaciones === []) {
            throw new ValidationException(['aplicaciones' => 'Selecciona al menos una deuda a pagar.']);
        }

        $perId = null;
        $validadas = [];
        $errores = [];

        foreach ($aplicaciones as $aplicacion) {
            $deuId = (int) ($aplicacion['deu_id'] ?? 0);
            $monto = (float) ($aplicacion['monto'] ?? 0);

            $deuda = $deuId > 0 ? $this->deudas->buscarPorId($deuId) : null;

            if ($deuda === null) {
                throw new RegistroNoEncontradoException('Una de las deudas seleccionadas no fue encontrada.');
            }

            if ($perId === null) {
                $perId = (int) $deuda['per_id'];
            } elseif ($perId !== (int) $deuda['per_id']) {
                throw new ValidationException(['aplicaciones' => 'Todas las deudas seleccionadas deben pertenecer a la misma persona.']);
            }

            $saldoActual = (float) $deuda['deu_saldo'];
            $erroresDeuda = PagoValidator::validarAplicacion($deuId, $monto, $saldoActual);

            if ($erroresDeuda !== []) {
                $errores['deuda_' . $deuId] = implode(' ', $erroresDeuda);
            }

            $validadas[] = ['deu_id' => $deuId, 'monto' => $monto, 'saldo' => $saldoActual];
        }

        if ($errorFormaPago !== null) {
            $errores['fp_codigo'] = $errorFormaPago;
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $montoTotal = array_sum(array_column($validadas, 'monto'));

        $pdo = $this->deudas->conexion();
        $pdo->beginTransaction();

        try {
            $pagoId = $this->pagos->crear((int) $perId, $montoTotal, $fpCodigo, $traId, $referencia);

            foreach ($validadas as $aplicacion) {
                $this->pagos->crearDetalle($pagoId, $aplicacion['deu_id'], $aplicacion['monto']);
                $this->deudas->actualizarSaldo($aplicacion['deu_id'], round($aplicacion['saldo'] - $aplicacion['monto'], 4));
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();

            throw new RuntimeException('No se pudo registrar el pago: ' . $error->getMessage(), previous: $error);
        }

        $filas = $this->pagos->listarPorPersona((int) $perId);
        $filasDeEstePago = array_values(array_filter($filas, static fn (array $f): bool => (int) $f['pago_id'] === $pagoId));

        return array_map(static fn (array $f): PagoDto => PagoDto::desdeFila($f), $filasDeEstePago);
    }
}
