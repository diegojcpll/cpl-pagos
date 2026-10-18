<?php
/**
 * PROPOSITO: Cuotas extraordinarias de los afiliados (Estatuto Art. 99.d y 100.b). Se generan para todos los colegiados que
 * cotizan (los mismos que reciben la cuota mensual: sin honorarios, vitalicios, exonerados, trasladados ni retirados) y exigen el
 * acuerdo de la Asamblea que las aprueba (fecha y N.° de acta). Cada deuda lleva el nombre de la cuota en su descripción.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos\Colegiado;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\CuotaExtraordinariaRepository;
use PortalIntranet\Validators\ValidationException;

final class CuotaExtraordinariaService
{
    private const CODIGO_CONCEPTO = 'COL-CUO-EXTR';

    public function __construct(
        private readonly CuotaExtraordinariaRepository $repositorio,
        private readonly CuotaAnualRepository $cuotas,
        private readonly CatalogoRepository $catalogos,
        private readonly BitacoraRepository $bitacora
    ) {
    }

    /** @return array{data:array<int,array<string,mixed>>,cotizan:int} las cuotas ya generadas y a cuántos colegiados alcanzaría una nueva */
    public function listar(): array
    {
        return [
            'data' => array_map(static fn (array $f): array => [
                'id' => (int) $f['cex_id'],
                'nombre' => (string) $f['cex_nombre'],
                'monto' => (float) $f['cex_monto'],
                'vencimiento' => (string) $f['cex_vencimiento'],
                'acta' => (string) $f['cex_acta'],
                'fechaActa' => (string) $f['cex_fecha_acta'],
                'generadas' => (int) $f['cex_generadas'],
                'pendientes' => (int) $f['pendientes'],
                'recaudado' => (float) $f['recaudado'],
                'usuario' => $f['cex_usuario'],
                'fecha' => (string) $f['cex_fecha'],
            ], $this->repositorio->listar()),
            'cotizan' => count($this->cuotas->personasQueCotizan()),
        ];
    }

    /**
     * @param array<string,mixed> $in
     * @return array{id:int,generadas:int,total:float}
     */
    public function crear(array $in, ?int $usuId, ?string $usuario): array
    {
        $nombre = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['nombre'] ?? '')));
        $largo = mb_strlen($nombre, 'UTF-8');
        if ($largo < 5 || $largo > 120) {
            throw new ValidationException('El nombre de la cuota debe tener entre 5 y 120 caracteres (por ejemplo «Cuota extraordinaria Jul-2026»).');
        }

        $monto = round((float) ($in['monto'] ?? 0), 2);
        if ($monto <= 0 || $monto > 100000) {
            throw new ValidationException('Indica un monto mayor que cero.');
        }

        $vencimiento = $this->fecha((string) ($in['vencimiento'] ?? ''), 'La fecha de vencimiento no es válida.');
        if ($vencimiento < date('Y-m-d')) {
            throw new ValidationException('El vencimiento no puede ser anterior a hoy.');
        }

        $acta = mb_substr(trim((string) ($in['acta'] ?? '')), 0, 80);
        if ($acta === '') {
            throw new ValidationException('Indica el N.° de acta o acuerdo de la Asamblea que aprueba la cuota extraordinaria.');
        }

        $fechaActa = $this->fecha((string) ($in['fechaActa'] ?? ''), 'La fecha del acuerdo de la Asamblea no es válida.');
        if ($fechaActa > date('Y-m-d')) {
            throw new ValidationException('La fecha del acuerdo no puede ser futura.');
        }

        if ($this->repositorio->existeNombre($nombre)) {
            throw new ValidationException('Ya existe una cuota o deuda con ese nombre. Usa un nombre distinto (por ejemplo con el mes y el año).');
        }

        $concId = $this->catalogos->idConceptoPorCodigo(self::CODIGO_CONCEPTO);
        if ($concId === null) {
            throw new ValidationException('No existe el concepto de cobro de la cuota extraordinaria (' . self::CODIGO_CONCEPTO . '). Ejecuta la migración de Pagos.');
        }

        $cotizan = $this->cuotas->personasQueCotizan();
        if ($cotizan === []) {
            throw new ValidationException('No hay colegiados a quienes generar la cuota.');
        }

        $pdo = $this->cuotas->conexion();
        $pdo->beginTransaction();

        try {
            $id = $this->repositorio->insertar([
                'nombre' => $nombre, 'monto' => $monto, 'vencimiento' => $vencimiento,
                'acta' => $acta, 'fechaActa' => $fechaActa, 'usuario' => $usuario,
            ]);
            $generadas = $this->cuotas->crearCuotas($cotizan, $concId, $nombre, $monto, date('Y-m-d H:i:s'), $vencimiento . ' 00:00:00');
            $this->repositorio->registrarGeneradas($id, $generadas);
            $this->bitacora->registrar($usuId, 'cuotas_extraordinarias', 'generar', "{$nombre}: {$generadas} cuotas de S/ " . number_format($monto, 2) . " (acta {$acta})");
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }

        return ['id' => $id, 'generadas' => $generadas, 'total' => round($generadas * $monto, 2)];
    }

    private function fecha(string $valor, string $mensaje): string
    {
        $f = \DateTime::createFromFormat('Y-m-d', trim($valor));

        if ($f === false || $f->format('Y-m-d') !== trim($valor)) {
            throw new ValidationException($mensaje);
        }

        return $f->format('Y-m-d');
    }
}
