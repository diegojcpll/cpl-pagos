<?php

declare(strict_types=1);

namespace App\Pagos\Services;

use App\Pagos\Dto\DeudaDto;
use App\Pagos\Dto\PagoDto;
use App\Pagos\Repositories\CatalogoRepository;
use App\Pagos\Repositories\ColegiadoPagoRepository;
use App\Pagos\Repositories\DeudaRepository;
use App\Pagos\Repositories\PagoRepository;
use App\Pagos\Validators\DeudaValidator;
use App\Pagos\Validators\PagoValidator;
use App\Shared\RegistroEnUsoException;
use App\Shared\RegistroNoEncontradoException;
use App\Shared\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Orquesta "Gestionar pagos del colegiado": para un colegiado (identificado
 * por su per_id, que es lo que realmente referencian DEUDA y PAGO) permite
 * ver sus deudas y pagos, registrar una deuda manual y registrar un pago
 * que la cubre.
 *
 * Alcance de esta primera versión (ver commit): un pago cubre exactamente
 * una deuda (1 PAGO -> 1 DETALLE_PAGO). El esquema permite que un pago
 * cubra varias deudas a la vez (DETALLE_PAGO es una tabla intermedia),
 * pero eso exigiría una UI de "aplicar monto entre varias deudas" que no
 * estaba especificada -- queda para una segunda vuelta si se necesita.
 * Tampoco emite COMPROBANTE_DE_PAGO (numeración SUNAT es un proyecto
 * aparte).
 */
final class GestionPagosColegiadoService
{
    public function __construct(
        private readonly ColegiadoPagoRepository $colegiados,
        private readonly DeudaRepository $deudas,
        private readonly PagoRepository $pagos,
        private readonly CatalogoRepository $catalogos,
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        $filas = $this->colegiados->listarConResumenDeuda();
        $data = [];

        foreach ($filas as $f) {
            $nombreCompleto = trim(
                ($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? '')
            );

            if ($nombreCompleto === ',') {
                $nombreCompleto = 'Colegiado #' . $f['col_id'];
            }

            $data[] = [
                'col_id' => (int) $f['col_id'],
                'per_id' => (int) $f['per_id'],
                'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                'nombre_colegiado' => $nombreCompleto,
                'deudas_pendientes' => (int) $f['deudas_pendientes'],
                'saldo_pendiente' => (float) $f['saldo_pendiente'],
            ];
        }

        return $data;
    }

    /** @return array{deudas: DeudaDto[], pagos: PagoDto[]} */
    public function listarDeudasYPagos(int $perId): array
    {
        return [
            'deudas' => array_map(
                static fn (array $f): DeudaDto => DeudaDto::desdeFila($f),
                $this->deudas->listarPorPersona($perId)
            ),
            'pagos' => array_map(
                static fn (array $f): PagoDto => PagoDto::desdeFila($f),
                $this->pagos->listarPorPersona($perId)
            ),
        ];
    }

    /** @return array{conceptos_cobro: array, formas_pago: array, trabajadores: array} */
    public function catalogosFormulario(): array
    {
        return [
            'conceptos_cobro' => $this->catalogos->conceptosCobroActivos(),
            'formas_pago' => $this->catalogos->formasPagoActivas(),
            'trabajadores' => $this->catalogos->trabajadoresActivos(),
        ];
    }

    public function crearDeuda(int $perId, int $concId, string $descripcion, float $monto, string $fechaVencimiento): DeudaDto
    {
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $errores = DeudaValidator::validar($concId, $monto, $descripcion);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $fechaVencimientoSql = $fechaVencimiento !== '' ? $fechaVencimiento : null;
        $id = $this->deudas->crear($perId, $concId, $descripcion, $monto, $fechaVencimientoSql);
        $fila = $this->deudas->buscarPorId($id);

        return DeudaDto::desdeFila($fila ?? []);
    }

    public function eliminarDeuda(int $deuId): void
    {
        $deuda = $this->deudas->buscarPorId($deuId);

        if ($deuda === null) {
            throw new RegistroNoEncontradoException('La deuda no fue encontrada.');
        }

        $pagosAplicados = $this->deudas->contarPagosAplicados($deuId);

        if ($pagosAplicados > 0) {
            throw new RegistroEnUsoException(
                'No se puede eliminar: ya tiene ' . $pagosAplicados . ($pagosAplicados === 1 ? ' pago aplicado.' : ' pagos aplicados.'),
                $pagosAplicados
            );
        }

        $this->deudas->eliminar($deuId);
    }

    /**
     * Registra un pago que cubre (total o parcialmente) una deuda
     * puntual. Transacción: INSERT PAGO -> INSERT DETALLE_PAGO ->
     * UPDATE DEUDA.deu_saldo. Si algo falla se revierte todo.
     */
    public function registrarPago(int $deuId, float $monto, string $fpCodigo, int $traId): PagoDto
    {
        $deuda = $this->deudas->buscarPorId($deuId);

        if ($deuda === null) {
            throw new RegistroNoEncontradoException('La deuda no fue encontrada.');
        }

        $saldoActual = (float) $deuda['deu_saldo'];
        $errores = PagoValidator::validar($deuId, $monto, $fpCodigo, $saldoActual);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $pdo = $this->deudas->conexion();
        $pdo->beginTransaction();

        try {
            $perId = (int) $deuda['per_id'];
            $pagoId = $this->pagos->crear($perId, $monto, $fpCodigo, $traId);
            $this->pagos->crearDetalle($pagoId, $deuId, $monto);
            $this->deudas->actualizarSaldo($deuId, round($saldoActual - $monto, 4));

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();

            throw new RuntimeException('No se pudo registrar el pago: ' . $error->getMessage(), previous: $error);
        }

        $filasPago = $this->pagos->listarPorPersona((int) $deuda['per_id']);

        foreach ($filasPago as $fila) {
            if ((int) $fila['pago_id'] === $pagoId) {
                return PagoDto::desdeFila($fila);
            }
        }

        // No debería pasar (se acaba de insertar en la misma transacción
        // ya confirmada), pero se cubre por si el filtro de arriba no
        // encuentra la fila.
        throw new RuntimeException('El pago se registró pero no se pudo recuperar para la respuesta.');
    }
}
