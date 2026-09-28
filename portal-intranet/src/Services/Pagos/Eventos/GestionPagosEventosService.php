<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Eventos;

use PortalIntranet\Dto\Pagos\DeudaDto;
use PortalIntranet\Dto\Pagos\Eventos\InscripcionPagoDto;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\Eventos\EventoPagoRepository;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Shared\RegistroEnUsoException;
use PortalIntranet\Shared\RegistroNoEncontradoException;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;

/**
 * Orquesta "Gestionar Pagos de eventos": por curso/evento
 * (maestro/detalle) se ven sus inscripciones y se cobra el costo de
 * cada una -- que ya viene fijado en INSCRIPCION.ins_costo desde que la
 * persona se inscribió.
 *
 * Igual que Gestionar Pagos del colegiado, el costo se cobra como una
 * DEUDA (contra el concepto ING-CUR-EVEN, enlazada por DEUDA.ins_id --
 * ver extra_sql/adicional15_deuda_inscripcion.sql), no con un mecanismo
 * aparte: así un mismo pago puede cubrir a la vez una cuota de
 * colegiatura y una inscripción a un evento, tal como demuestra la
 * siembra de datos real. La orquestación de "PAGO + N x DETALLE_PAGO"
 * vive en RegistrarPagoService, compartida con
 * GestionPagosColegiadoService.
 */
final class GestionPagosEventosService
{
    /** Código fijo de CONCEPTO_COBRO contra el que se generan estas deudas. */
    private const CODIGO_CONCEPTO_EVENTOS = 'ING-CUR-EVEN';

    public function __construct(
        private readonly EventoPagoRepository $eventos,
        private readonly DeudaRepository $deudas,
        private readonly CatalogoRepository $catalogos,
        private readonly RegistrarPagoService $registrador,
    ) {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarEventos(): array
    {
        $filas = $this->eventos->listarEventosConResumenPago();
        $data = [];

        foreach ($filas as $f) {
            $data[] = [
                'ce_id' => (int) $f['ce_id'],
                'ce_nombre' => trim((string) ($f['ce_nombre'] ?? 'Evento #' . $f['ce_id'])),
                'fecha_inicio' => self::formatearFecha($f['ce_fecha_inicio'] ?? null),
                'total_inscritos' => (int) $f['total_inscritos'],
                'pendientes_pago' => (int) $f['pendientes_pago'],
            ];
        }

        return $data;
    }

    /** @return InscripcionPagoDto[] */
    public function listarInscripciones(int $ceId): array
    {
        return array_map(
            static fn (array $f): InscripcionPagoDto => InscripcionPagoDto::desdeFila($f),
            $this->eventos->listarInscripcionesPorEvento($ceId)
        );
    }

    /**
     * Pagos aplicados a las deudas de inscripción de este evento --
     * proyección de solo lectura (igual que listarEventos()), no hace
     * falta un DTO propio para esto.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarPagos(int $ceId): array
    {
        $filas = $this->eventos->listarPagosPorEvento($ceId);
        $data = [];

        foreach ($filas as $f) {
            $razonSocial = trim((string) ($f['per_razon_social'] ?? ''));
            $persona = $razonSocial !== ''
                ? $razonSocial
                : trim(trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '')) . ', ' . ($f['per_nombres'] ?? ''), ', ');

            $timestamp = !empty($f['pago_fecha']) ? strtotime((string) $f['pago_fecha']) : false;

            $data[] = [
                'pago_id' => (int) $f['pago_id'],
                'fecha' => $timestamp !== false ? date('d/m/Y H:i', $timestamp) : '',
                'persona' => $persona !== '' ? $persona : 'Persona sin nombre',
                'monto' => (float) ($f['dp_monto_pagado'] ?? $f['pago_total_pagado'] ?? 0),
                'forma_pago' => trim((string) ($f['fp_nombre'] ?? '')),
                'trabajador' => trim((string) ($f['tra_apellidos_nombres'] ?? '')),
            ];
        }

        return $data;
    }

    /** @return array{formas_pago: array, trabajadores: array} */
    public function catalogosFormulario(): array
    {
        return [
            'formas_pago' => $this->catalogos->formasPagoActivas(),
            'trabajadores' => $this->catalogos->trabajadoresActivos(),
        ];
    }

    private static function formatearFecha(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $timestamp = strtotime($fecha);

        return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
    }

    /**
     * Genera la DEUDA de una inscripción que todavía no la tiene: el
     * monto ya viene fijado en INSCRIPCION.ins_costo, esto solo la
     * "activa" como deuda cobrable (contra ING-CUR-EVEN), igual que
     * cualquier otra deuda -- después se paga con registrarPago() como
     * una más.
     */
    public function generarDeuda(int $insId): DeudaDto
    {
        $inscripcion = $this->eventos->buscarInscripcion($insId);

        if ($inscripcion === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        if (!empty($inscripcion['deu_id'])) {
            throw new RegistroEnUsoException('Esta inscripción ya tiene una deuda generada.', 1);
        }

        $costo = (float) ($inscripcion['ins_costo'] ?? 0);

        if ($costo <= 0) {
            throw new ValidationException(['ins_costo' => 'La inscripción no tiene un costo válido para generar la deuda.']);
        }

        $concId = $this->catalogos->idConceptoPorCodigo(self::CODIGO_CONCEPTO_EVENTOS);

        if ($concId === null) {
            throw new RuntimeException(
                'No se encontró el concepto de cobro "' . self::CODIGO_CONCEPTO_EVENTOS . '" (Curso - Evento).'
            );
        }

        $descripcion = trim((string) ($inscripcion['ce_nombre'] ?? '')) ?: 'Inscripción a evento';

        $id = $this->deudas->crear((int) $inscripcion['per_id'], $concId, $descripcion, $costo, null, $insId);
        $fila = $this->deudas->buscarPorId($id);

        return DeudaDto::desdeFila($fila ?? []);
    }

    /**
     * Registra un pago que cubre una o varias deudas de inscripción a
     * eventos en una sola transacción (misma orquestación que
     * Gestionar Pagos del colegiado, ver RegistrarPagoService).
     *
     * @param array<int,array{deu_id:int,monto:float}> $aplicaciones
     * @return \PortalIntranet\Dto\Pagos\PagoDto[]
     */
    public function registrarPago(array $aplicaciones, string $fpCodigo, int $traId): array
    {
        return $this->registrador->registrar($aplicaciones, $fpCodigo, $traId);
    }
}
