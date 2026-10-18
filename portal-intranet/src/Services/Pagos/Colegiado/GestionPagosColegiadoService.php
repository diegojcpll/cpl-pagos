<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Dto\Pagos\DeudaDto;
use PortalIntranet\Dto\Pagos\PagoDto;
use PortalIntranet\Dto\Pagos\Administrar\PersonaDto;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\DeudorRepository;
use PortalIntranet\Repositories\Pagos\PagoRepository;
use PortalIntranet\Services\Pagos\Administrar\PersonaService;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Validators\Pagos\Colegiado\DeudaValidator;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;

/**
 * Orquesta "Gestionar pagos del colegiado": para un colegiado (identificado
 * por su per_id, que es lo que realmente referencian DEUDA y PAGO) permite
 * ver sus deudas y pagos, registrar una deuda manual y registrar un pago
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
        private readonly DeudorRepository $deudores,
        private readonly PersonaService $personas,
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

    /** @return array{conceptos_cobro: array, formas_pago: array, trabajadores: array, tipos_comprobante: array, tipos_documento: array} */
    public function catalogosFormulario(): array
    {
        return [
            'conceptos_cobro' => $this->catalogos->conceptosCobroActivos(),
            'uit' => $this->catalogos->uitDelAnio(),
            'formas_pago' => $this->catalogos->formasPagoActivas(),
            'trabajadores' => $this->catalogos->trabajadoresActivos(),
            'tipos_comprobante' => $this->catalogos->tiposComprobanteActivos(),
            'tipos_documento' => $this->catalogos->tiposDocumentoActivos(),
        ];
    }

    public function crearDeuda(int $perId, int $concId, string $descripcion, float $monto, string $fechaVencimiento): DeudaDto
    {
        $descripcion = preg_replace('/\s+/u', ' ', trim($descripcion)) ?? trim($descripcion);

        $errores = DeudaValidator::validar($concId, $monto, $descripcion);

        // Si el Estatuto fija el monto como % de la UIT (apelación 10 %, reincorporación 1.5 %), no se escribe a mano.
        $pct = $concId > 0 ? $this->catalogos->porcentajeUitDelConcepto($concId) : null;
        $uit = $pct !== null ? $this->catalogos->uitDelAnio() : null;
        if ($pct !== null && $uit !== null) {
            $esperado = round($uit * $pct / 100, 2);

            if (abs($monto - $esperado) > 0.005) {
                $errores['deu_monto_original'] = 'El monto de este concepto lo fija el Estatuto: ' . rtrim(rtrim(number_format($pct, 3, '.', ''), '0'), '.')
                    . ' % de la UIT (S/ ' . number_format($uit, 2) . ') = S/ ' . number_format($esperado, 2) . '.';
            }
        }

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

    /**
     * Igual que registrarPago(), pero acepta una referencia/N° de
     * operación opcional (usada por "Registrar pago", la pantalla que
     * cubre colegiados y externos a la vez).
     *
     * @param array<int,array{deu_id:int,monto:float}> $aplicaciones
     * @return PagoDto[]
     */
    public function registrarPagoConReferencia(array $aplicaciones, string $fpCodigo, int $traId, string $referencia): array
    {
        return $this->registrador->registrar($aplicaciones, $fpCodigo, $traId, $referencia !== '' ? $referencia : null);
    }

    /** Colegiados + personas externas con resumen de deuda, para "Registrar deuda" y "Registrar pago". */
    public function listarDeudores(): array
    {
        return $this->deudores->listarConResumenDeuda();
    }

    /** KPIs para "Resumen de pagos": por cobrar, vencido, recaudado del mes, habilitados, con deuda. */
    public function resumen(): array
    {
        $pdo = $this->deudas->conexion();

        $porCobrar = (float) $pdo->query('SELECT COALESCE(SUM(deu_saldo), 0) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();
        $vencido = (float) $pdo->query("SELECT COALESCE(SUM(deu_saldo), 0) FROM DEUDA WHERE deu_saldo > 0 AND deu_fecha_vencimiento < CURDATE()")->fetchColumn();
        $recaudadoMes = (float) $pdo->query("
            SELECT COALESCE(SUM(pago_total_pagado), 0) FROM PAGO
             WHERE pago_estado = 'A' AND DATE_FORMAT(pago_fecha, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
        ")->fetchColumn();
        $habilitados = (int) $pdo->query('SELECT COUNT(*) FROM COLEGIADO WHERE esthab_id = 1')->fetchColumn();
        $conDeuda = (int) $pdo->query('SELECT COUNT(DISTINCT per_id) FROM DEUDA WHERE deu_saldo > 0')->fetchColumn();

        $porTipo = $pdo->query("
            SELECT
                CASE
                    WHEN cc.conc_nombre LIKE '%colegiatura%' OR cc.conc_nombre LIKE '%cuota%' THEN 'Colegiatura'
                    WHEN cc.conc_nombre LIKE '%evento%' OR cc.conc_nombre LIKE '%inscrip%' THEN 'Eventos'
                    ELSE 'Otros'
                END AS grupo,
                COALESCE(SUM(dp.dp_monto_pagado), 0) AS total
            FROM DETALLE_PAGO dp
            JOIN PAGO pg ON pg.pago_id = dp.pago_id
            JOIN DEUDA d ON d.deu_id = dp.deu_id
            LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
            WHERE pg.pago_estado = 'A' AND DATE_FORMAT(pg.pago_fecha, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
            GROUP BY grupo
        ")->fetchAll();

        $grupos = ['Colegiatura' => 0.0, 'Eventos' => 0.0, 'Otros' => 0.0];
        foreach ($porTipo as $fila) {
            $grupos[$fila['grupo']] = (float) $fila['total'];
        }

        return [
            'por_cobrar' => $porCobrar,
            'vencido' => $vencido,
            'recaudado_mes' => $recaudadoMes,
            'colegiados_habilitados' => $habilitados,
            'con_deuda_pendiente' => $conDeuda,
            'recaudado_por_tipo' => $grupos,
        ];
    }

    /**
     * Crea una persona no colegiada (natural 'N' o jurídica 'E', según el
     * tipo de documento que haya elegido el formulario) para poder
     * generarle deudas/pagos desde "Registrar deuda" / "Registrar pago".
     */
    public function crearExterno(array $datos): PersonaDto
    {
        if (!in_array($datos['tipo_persona'] ?? '', ['N', 'E'], true)) {
            $datos['tipo_persona'] = 'N';
        }

        return $this->personas->crear($datos);
    }

    /**
     * Revierte un pago activo: restaura el saldo de cada deuda que cubrió
     * y lo marca como extornado (PAGO.pago_estado = 'X'). Bloqueado si el
     * pago tiene un comprobante vigente (hay que anularlo primero) --
     * ver ComprobanteService, que es quien conoce esa regla real.
     */
    public function extornarPago(int $pagoId, string $motivo, callable $tieneComprobanteVigente): void
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new ValidationException(['motivo' => 'Ingresa el motivo del extorno.']);
        }

        $pago = $this->pagos->buscarPorId($pagoId);

        if ($pago === null) {
            throw new RegistroNoEncontradoException('El pago no fue encontrado.');
        }

        if ((string) $pago['pago_estado'] !== 'A') {
            throw new ValidationException(['pago_id' => 'El pago ya está extornado.']);
        }

        if ($tieneComprobanteVigente($pagoId)) {
            throw new ValidationException(['pago_id' => 'El pago tiene un comprobante vigente. Anúlalo primero.']);
        }

        $pdo = $this->deudas->conexion();
        $pdo->beginTransaction();

        try {
            foreach ($this->pagos->detalleDePago($pagoId) as $linea) {
                $deuda = $this->deudas->buscarPorId((int) $linea['deu_id']);

                if ($deuda !== null) {
                    $this->deudas->actualizarSaldo((int) $linea['deu_id'], round((float) $deuda['deu_saldo'] + (float) $linea['dp_monto_pagado'], 2));
                }
            }

            $this->pagos->marcarExtornado($pagoId, $motivo);
            $pdo->commit();
        } catch (\Throwable $error) {
            $pdo->rollBack();

            throw new \RuntimeException('No se pudo extornar el pago: ' . $error->getMessage(), previous: $error);
        }
    }
}
