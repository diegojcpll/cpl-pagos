<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Dto\Pagos\DeudaDto;
use PortalIntranet\Dto\Pagos\PagoDto;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Validators\Pagos\Colegiado\DeudaValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta "Gestionar Pagos del colegiado": para un colegiado (identificado
 * por su per_id, que es lo que realmente referencian DEUDA y PAGO) permite
 * ver sus deudas y Pagos, registrar una deuda manual y registrar un pago
 * que la cubre.
 *
 * Un pago puede cubrir una o varias deudas a la vez (1 PAGO -> N
 * DETALLE_PAGO) -- esa parte (armar la transacción PAGO+DETALLE_PAGO y
 * actualizar saldos) vive en RegistrarPagoService, compartida con
 * GestionPagosEventosService, para no duplicarla. Tampoco emite
 * COMPROBANTE_DE_PAGO (numeración SUNAT es un proyecto aparte).
 */
final class GestionPagosColegiadoService
{
    public function __construct(
        private readonly ColegiadoPagoRepository $colegiados,
        private readonly DeudaRepository $deudas,
        private readonly PagoRepository $pagos,
        private readonly CatalogoRepository $catalogos,
        private readonly RegistrarPagoService $registrador,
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
                $nombreCompleto = 'colegiado #' . $f['col_id'];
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

    /** @return array{deudas: DeudaDto[], Pagos: PagoDto[]} */
    public function listarDeudasYPagos(int $perId): array
    {
        return [
            'deudas' => array_map(
                static fn (array $f): DeudaDto => DeudaDto::desdeFila($f),
                $this->deudas->listarPorPersona($perId)
            ),
            'Pagos' => array_map(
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
                'No se puede eliminar: ya tiene ' . $pagosAplicados . ($pagosAplicados === 1 ? ' pago aplicado.' : ' Pagos aplicados.'),
                $pagosAplicados
            );
        }

        $this->deudas->eliminar($deuId);
    }

    /**
     * Registra un pago que cubre una o varias deudas del colegiado en una
     * sola transacción. $aplicaciones es un arreglo de {deu_id, monto};
     * la orquestación real (INSERT PAGO -> N x (INSERT DETALLE_PAGO +
     * UPDATE DEUDA.deu_saldo)) vive en RegistrarPagoService.
     *
     * @param array<int,array{deu_id:int,monto:float}> $aplicaciones
     * @return PagoDto[]
     */
    public function registrarPago(array $aplicaciones, string $fpCodigo, int $traId): array
    {
        return $this->registrador->registrar($aplicaciones, $fpCodigo, $traId);
    }
}
