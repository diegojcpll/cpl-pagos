<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos;

/** Representa un CIERRE_CAJA junto con su detalle por forma de pago. */
final class CierreCajaDto
{
    /** @param array<int,array{fp_codigo:string,fp_nombre:string,sistema:float,declarado:float,diferencia:float}> $detalle */
    public function __construct(
        public readonly int $id,
        public readonly string $fecha,
        public readonly ?int $traId,
        public readonly string $trabajador,
        public readonly float $totalSistema,
        public readonly float $totalDeclarado,
        public readonly float $diferencia,
        public readonly string $observacion,
        public readonly array $detalle,
    ) {
    }

    /**
     * @param array<string,mixed> $fila
     * @param array<int,array<string,mixed>> $filasDetalle
     */
    public static function desdeFila(array $fila, array $filasDetalle = []): self
    {
        $timestamp = !empty($fila['cc_fecha']) ? strtotime((string) $fila['cc_fecha']) : false;

        $detalle = array_map(static fn (array $d): array => [
            'fp_codigo' => (string) $d['fp_codigo'],
            'fp_nombre' => trim((string) ($d['fp_nombre'] ?? '')),
            'sistema' => (float) $d['ccd_monto_sistema'],
            'declarado' => (float) $d['ccd_monto_declarado'],
            'diferencia' => round((float) $d['ccd_monto_declarado'] - (float) $d['ccd_monto_sistema'], 2),
        ], $filasDetalle);

        return new self(
            id: (int) $fila['cc_id'],
            fecha: $timestamp !== false ? date('d/m/Y', $timestamp) : '',
            traId: isset($fila['tra_id']) && $fila['tra_id'] !== null ? (int) $fila['tra_id'] : null,
            trabajador: trim((string) ($fila['tra_apellidos_nombres'] ?? 'Sin especificar')),
            totalSistema: (float) $fila['cc_total_sistema'],
            totalDeclarado: (float) $fila['cc_total_declarado'],
            diferencia: (float) $fila['cc_diferencia'],
            observacion: trim((string) ($fila['cc_observacion'] ?? '')),
            detalle: $detalle
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'cc_id' => $this->id,
            'fecha' => $this->fecha,
            'tra_id' => $this->traId,
            'trabajador' => $this->trabajador,
            'total_sistema' => $this->totalSistema,
            'total_declarado' => $this->totalDeclarado,
            'diferencia' => $this->diferencia,
            'cuadrado' => abs($this->diferencia) < 0.01,
            'observacion' => $this->observacion,
            'detalle' => $this->detalle,
        ];
    }
}
