<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Dto\Pagos\CierreCajaDto;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\CierreCajaRepository;
use PortalIntranet\Shared\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Cierre de caja diario: compara lo que el sistema registró en PAGO
 * (por forma de pago) contra lo que el cajero declara al cerrar, y
 * guarda la diferencia. No bloquea nada si no cuadra -- solo lo deja
 * registrado (ver CIERRE_CAJA.cc_diferencia / cc_observacion).
 */
final class CierreCajaService
{
    public function __construct(
        private readonly CierreCajaRepository $cierres,
        private readonly CatalogoRepository $catalogos,
        private readonly BitacoraRepository $bitacora,
    ) {
    }

    /** @return CierreCajaDto[] */
    public function listar(): array
    {
        return array_map(
            fn (array $f): CierreCajaDto => CierreCajaDto::desdeFila($f, $this->cierres->detalle((int) $f['cc_id'])),
            $this->cierres->listar()
        );
    }

    /** Totales del sistema por forma de pago para una fecha, para precargar el formulario. */
    public function totalesParaFecha(string $fecha): array
    {
        $totalesSistema = $this->cierres->totalesSistemaPorFecha($fecha);
        $formas = $this->catalogos->formasPagoActivas();

        return array_map(static fn (array $f): array => [
            'fp_codigo' => $f['fp_codigo'],
            'fp_nombre' => $f['fp_nombre'],
            'sistema' => $totalesSistema[$f['fp_codigo']] ?? 0.0,
        ], $formas);
    }

    /**
     * @param array<int,array{fp_codigo:string,declarado:float}> $detalle
     */
    public function registrar(string $fecha, ?int $traId, array $detalle, string $observacion, ?int $usuId): CierreCajaDto
    {
        if ($fecha === '') {
            throw new ValidationException(['cc_fecha' => 'Selecciona la fecha a cerrar.']);
        }

        if ($this->cierres->buscarPorFecha($fecha) !== null) {
            throw new ValidationException(['cc_fecha' => 'Ya existe un cierre registrado para esa fecha.']);
        }

        $totalesSistema = $this->cierres->totalesSistemaPorFecha($fecha);
        $totalSistema = array_sum($totalesSistema);
        $totalDeclarado = 0.0;

        foreach ($detalle as $d) {
            $totalDeclarado += (float) ($d['declarado'] ?? 0);
        }

        $pdo = $this->cierres->conexion();
        $pdo->beginTransaction();

        try {
            $cierreId = $this->cierres->crear($fecha, $traId, $totalSistema, $totalDeclarado, $observacion, $usuId);

            foreach ($detalle as $d) {
                $fpCodigo = (string) ($d['fp_codigo'] ?? '');
                if ($fpCodigo === '') {
                    continue;
                }
                $this->cierres->crearDetalle(
                    $cierreId,
                    $fpCodigo,
                    $totalesSistema[$fpCodigo] ?? 0.0,
                    (float) ($d['declarado'] ?? 0)
                );
            }

            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();

            throw new RuntimeException('No se pudo registrar el cierre de caja: ' . $error->getMessage(), previous: $error);
        }

        $diferencia = round($totalDeclarado - $totalSistema, 2);
        $this->bitacora->registrar(
            $usuId,
            'pagos_avanzado',
            'cierre_caja',
            'Cierre de caja ' . $fecha . ' (diferencia: S/ ' . number_format($diferencia, 2) . ')'
        );

        $fila = $this->cierres->buscarPorFecha($fecha);

        return CierreCajaDto::desdeFila($fila ?? [], $this->cierres->detalle($cierreId));
    }
}
