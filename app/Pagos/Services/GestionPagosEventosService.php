<?php

declare(strict_types=1);

namespace App\Pagos\Services;

use App\Pagos\Dto\InscripcionPagoDto;
use App\Pagos\Repositories\CatalogoRepository;
use App\Pagos\Repositories\EventoPagoRepository;
use App\Pagos\Repositories\PagoRepository;
use App\Pagos\Validators\PagoInscripcionValidator;
use App\Shared\RegistroEnUsoException;
use App\Shared\RegistroNoEncontradoException;
use App\Shared\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Orquesta "Gestionar pagos de eventos": por curso/evento
 * (maestro/detalle) se ven sus inscripciones y se registra el pago de
 * cada una. A diferencia de Gestionar pagos del colegiado, aquí no se
 * "crea una deuda" -- el monto ya viene fijado en
 * INSCRIPCION.ins_costo desde que la persona se inscribió; solo hace
 * falta registrar el PAGO y enlazarlo (ver
 * extra_sql/adicional14_pago_inscripcion.sql).
 */
final class GestionPagosEventosService
{
    public function __construct(
        private readonly EventoPagoRepository $eventos,
        private readonly PagoRepository $pagos,
        private readonly CatalogoRepository $catalogos,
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
     * Registra el pago de una inscripción puntual. Transacción: INSERT
     * PAGO -> UPDATE INSCRIPCION.pago_id. No admite pagos parciales
     * (el costo de una inscripción es un monto fijo, a diferencia de
     * una DEUDA con saldo variable) ni revertir un pago ya registrado
     * (misma postura que Gestionar pagos del colegiado: un pago
     * confirmado no se deshace desde la UI).
     */
    public function registrarPago(int $insId, string $fpCodigo, int $traId): InscripcionPagoDto
    {
        $inscripcion = $this->eventos->buscarInscripcion($insId);

        if ($inscripcion === null) {
            throw new RegistroNoEncontradoException('La inscripción no fue encontrada.');
        }

        if (!empty($inscripcion['pago_id'])) {
            throw new RegistroEnUsoException('Esta inscripción ya tiene un pago registrado.', 1);
        }

        $errores = PagoInscripcionValidator::validar($insId, $fpCodigo);

        if ($errores !== []) {
            throw new ValidationException($errores);
        }

        $pdo = $this->eventos->conexion();
        $pdo->beginTransaction();

        try {
            $perId = (int) $inscripcion['per_id'];
            $monto = (float) $inscripcion['ins_costo'];

            $pagoId = $this->pagos->crear($perId, $monto, $fpCodigo, $traId);
            $this->eventos->marcarComoPagada($insId, $pagoId);

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();

            throw new RuntimeException('No se pudo registrar el pago: ' . $error->getMessage(), previous: $error);
        }

        $filas = $this->eventos->listarInscripcionesPorEvento((int) $inscripcion['ce_id']);

        foreach ($filas as $fila) {
            if ((int) $fila['ins_id'] === $insId) {
                return InscripcionPagoDto::desdeFila($fila);
            }
        }

        throw new RuntimeException('El pago se registró pero no se pudo recuperar para la respuesta.');
    }
}
