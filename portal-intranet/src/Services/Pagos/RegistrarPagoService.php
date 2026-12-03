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
    public function registrar(array $aplicaciones, string $fpCodigo, int $traId, ?string $referencia = null, bool $avisar = true, ?string $voucher = null): array
    {
        $errorFormaPago = PagoValidator::validarFormaPago($fpCodigo);

        if ($aplicaciones === []) {
            throw new ValidationException(['aplicaciones' => 'Selecciona al menos una deuda a pagar.']);
        }

        // Si una misma deuda llega más de una vez, se suman sus montos: así se valida contra su saldo real.
        $porDeuda = [];
        foreach ($aplicaciones as $aplicacion) {
            $id = (int) ($aplicacion['deu_id'] ?? 0);
            $porDeuda[$id] = ['deu_id' => $id, 'monto' => ($porDeuda[$id]['monto'] ?? 0.0) + (float) ($aplicacion['monto'] ?? 0)];
        }
        $aplicaciones = array_values($porDeuda);

        $perId = null;
        $validadas = [];
        $errores = [];

        foreach ($aplicaciones as $aplicacion) {
            $deuId = (int) ($aplicacion['deu_id'] ?? 0);
            $monto = round((float) ($aplicacion['monto'] ?? 0), 2);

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

            // No se aceptan pagos parciales: hay que cubrir el saldo completo
            if ($erroresDeuda === [] && abs($monto - $saldoActual) > 0.001) {
                $erroresDeuda['monto'] = 'Debe cubrirse el saldo completo de la deuda.';
            }

            // Si la deuda ya estaba saldada, no se puede pagar de nuevo
            if ($saldoActual < 0.001) {
                $erroresDeuda['monto'] = 'Esta deuda ya está pagada.';
            }

            if ($erroresDeuda !== []) {
                $errores['deuda_' . $deuId] = implode(' ', $erroresDeuda);
            }

            $validadas[] = [
                'deu_id' => $deuId, 'monto' => $monto, 'saldo' => $saldoActual, 'ins_id' => (int) ($deuda['ins_id'] ?? 0),
                'descripcion' => trim((string) (($deuda['deu_descripcion'] ?? '') !== '' ? $deuda['deu_descripcion'] : ($deuda['conc_nombre'] ?? 'Deuda'))),
            ];
        }

        if ($errorFormaPago === null) {
            // Una forma de pago desactivada en su mantenimiento ya no se puede usar para cobrar
            $consulta = $this->deudas->conexion()->prepare('SELECT 1 FROM FORMA_DE_PAGO WHERE fp_codigo = ? AND fp_estado = 1 LIMIT 1');
            $consulta->execute([$fpCodigo]);
            if ($consulta->fetchColumn() === false) {
                $errorFormaPago = 'La forma de pago no existe o está desactivada.';
            }
        }

        if ($errorFormaPago !== null) {
            $errores['fp_codigo'] = $errorFormaPago;
        }

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $montoTotal = array_sum(array_column($validadas, 'monto'));

        $pdo = $this->deudas->conexion();
        // Si quien llama ya abrió una transacción (p. ej. Incorporar colegiados), el pago entra en ella: todo o nada.
        $propia = !$pdo->inTransaction();

        if ($propia) {
            $pdo->beginTransaction();
        }

        try {
            $pagoId = $this->pagos->crear((int) $perId, $montoTotal, $fpCodigo, $traId, $referencia, $voucher);

            foreach ($validadas as $aplicacion) {
                // Saldo vigente con la fila bloqueada: si otro pago lo cambió mientras tanto, se rechaza este.
                $saldoVigente = $this->deudas->saldoBloqueado($aplicacion['deu_id']);

                if ($saldoVigente === null || $aplicacion['monto'] > $saldoVigente + 0.001) {
                    throw new ValidationException(['deuda_' . $aplicacion['deu_id'] => 'El saldo de la deuda cambió (otro pago ya la afectó). Actualiza la pantalla e inténtalo de nuevo.']);
                }

                $this->pagos->crearDetalle($pagoId, $aplicacion['deu_id'], $aplicacion['monto']);
                $this->deudas->actualizarSaldo($aplicacion['deu_id'], round($saldoVigente - $aplicacion['monto'], 4));
            }

            if ($propia) {
                $pdo->commit();
            }
        } catch (ValidationException $error) {
            if ($propia) {
                $pdo->rollBack();
            }

            throw $error;
        } catch (Throwable $error) {
            if ($propia) {
                $pdo->rollBack();
            }

            throw new RuntimeException('No se pudo registrar el pago: ' . $error->getMessage(), previous: $error);
        }

        // Estatuto Art. 69: al ponerse al día se rehabilita en el acto (y si aún debe 3 meses o más, sigue inhabilitado).
        HabilitacionAutomatica::porPersona($pdo, (int) $perId);

        // Si el pago deja al día la inscripción a un curso o evento y ya asistió (y terminó), su certificado se emite solo.
        \PortalIntranet\Services\Eventos\Eventos\CertificadoAutomatico::porInscripciones($pdo, array_column($validadas, 'ins_id'));

        // Comprobante simple por correo al colegiado (se envía al terminar la petición y solo si el pago sigue vigente).
        if ($avisar) {
            require_once PROJECT_ROOT . '/core/lib/AvisosCorreo.php';
            \AvisosCorreo::pagoRegistrado(
                $pdo,
                $pagoId,
                (int) $perId,
                $montoTotal,
                $fpCodigo,
                $referencia,
                array_map(static fn (array $v): array => ['descripcion' => $v['descripcion'], 'monto' => $v['monto'], 'saldo' => round($v['saldo'] - $v['monto'], 2)], $validadas)
            );
        }

        $filas = $this->pagos->listarPorPersona((int) $perId);
        $filasDeEstePago = array_values(array_filter($filas, static fn (array $f): bool => (int) $f['pago_id'] === $pagoId));

        return array_map(static fn (array $f): PagoDto => PagoDto::desdeFila($f), $filasDeEstePago);
    }
}
