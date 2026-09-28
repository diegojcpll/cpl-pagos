<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\PagoDashboardRepository;
use Throwable;

/** Migrado desde portal-intranet/pagos/dashboard.php. */
final class PagoDashboardService
{
    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    public function __construct(private readonly PagoDashboardRepository $repositorio)
    {
    }

    /** @return array<int,array{titulo:string,valor:string,icono:string,variant:string}> */
    public function metricas(): array
    {
        [$totalRecaudado, $totalPendiente, $deudoresActivos, $pagosEsteMes] = $this->intentar(
            fn () => [
                $this->repositorio->totalRecaudado(),
                $this->repositorio->totalPendiente(),
                $this->repositorio->deudoresActivos(),
                $this->repositorio->pagosEsteMes(),
            ],
            [0.0, 0.0, 0, 0],
            'Error al calcular métricas del dashboard de Pagos'
        );

        return [
            ['titulo' => 'Total recaudado', 'valor' => $this->formatearMonto($totalRecaudado), 'icono' => 'fa-solid fa-sack-dollar', 'variant' => 'green'],
            ['titulo' => 'Pendiente de cobro', 'valor' => $this->formatearMonto($totalPendiente), 'icono' => 'fa-solid fa-file-invoice-dollar', 'variant' => 'yellow'],
            ['titulo' => 'Deudores activos', 'valor' => (string) $deudoresActivos, 'icono' => 'fa-solid fa-user-clock', 'variant' => 'cyan'],
            ['titulo' => 'Pagos este mes', 'valor' => (string) $pagosEsteMes, 'icono' => 'fa-solid fa-receipt', 'variant' => 'gray'],
        ];
    }

    /** @return array{labels:array<int,string>,valores:array<int,float>} últimos 6 meses, sin huecos */
    public function tendenciaRecaudacion(): array
    {
        $totalesPorMes = $this->intentar(
            fn () => $this->repositorio->recaudacionPorMes(),
            [],
            'Error al consultar recaudación por mes'
        );

        $labels = [];
        $valores = [];

        for ($i = 5; $i >= 0; $i--) {
            $marca = date('Y-m', strtotime("-{$i} months"));
            $labels[] = self::MESES[(int) date('n', strtotime($marca . '-01')) - 1] . ' ' . date('y', strtotime($marca . '-01'));
            $valores[] = round((float) ($totalesPorMes[$marca] ?? 0), 2);
        }

        return ['labels' => $labels, 'valores' => $valores];
    }

    /** @return array{labels:array<int,string>,valores:array<int,float>} */
    public function porConcepto(): array
    {
        $filas = $this->intentar(fn () => $this->repositorio->recaudadoPorConcepto(), [], 'Error al consultar recaudación por concepto de cobro');

        return [
            'labels' => array_map(static fn ($f) => (string) $f['conc_nombre'], $filas),
            'valores' => array_map(static fn ($f) => round((float) $f['total'], 2), $filas),
        ];
    }

    /** @return array{labels:array<int,string>,valores:array<int,int>} */
    public function porFormaPago(): array
    {
        $filas = $this->intentar(fn () => $this->repositorio->formasPagoMasUsadas(), [], 'Error al consultar formas de pago más usadas');

        return [
            'labels' => array_map(static fn ($f) => (string) $f['forma'], $filas),
            'valores' => array_map(static fn ($f) => (int) $f['total'], $filas),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function ultimosPagos(): array
    {
        return $this->intentar(fn () => $this->repositorio->ultimosPagos(), [], 'Error al consultar los últimos Pagos registrados');
    }

    /** @return array<int,array<string,mixed>> */
    public function deudasPendientes(): array
    {
        return $this->intentar(fn () => $this->repositorio->deudasConMayorSaldo(), [], 'Error al consultar las deudas con mayor saldo pendiente');
    }

    public function formatearMonto(float|string|null $valor): string
    {
        return 'S/ ' . number_format((float) $valor, 2);
    }

    /** @param array<string,mixed> $persona */
    public function nombrePersona(array $persona): string
    {
        $nombre = trim(($persona['per_nombres'] ?? '') . ' ' . ($persona['per_ape_paterno'] ?? '') . ' ' . ($persona['per_ape_materno'] ?? ''));

        if ($nombre === '') {
            $nombre = trim((string) ($persona['per_razon_social'] ?? ''));
        }

        return $nombre !== '' ? $nombre : '(Sin nombre registrado)';
    }

    public function tiempoTranscurrido(?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return 'Sin fecha';
        }

        $diff = time() - strtotime($fecha);

        if ($diff < 86400) {
            return 'Hoy';
        }

        if ($diff < 2592000) {
            return 'Hace ' . (int) floor($diff / 86400) . ' días';
        }

        return 'Hace ' . (int) floor($diff / 2592000) . ' meses';
    }

    /**
     * @template T
     * @param callable():T $accion
     * @param T $respaldo
     * @return T
     */
    private function intentar(callable $accion, mixed $respaldo, string $mensajeError): mixed
    {
        try {
            return $accion();
        } catch (Throwable $error) {
            error_log($mensajeError . ': ' . $error->getMessage());

            return $respaldo;
        }
    }
}
