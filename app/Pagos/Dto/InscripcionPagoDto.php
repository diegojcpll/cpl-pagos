<?php

declare(strict_types=1);

namespace App\Pagos\Dto;

/** Representa una fila de INSCRIPCION (con la persona y el pago, si ya se registró) para el JSON de la API. */
final class InscripcionPagoDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly int $ceId,
        public readonly string $persona,
        public readonly float $costo,
        public readonly string $fecha,
        public readonly bool $pagado,
        public readonly string $formaPago,
        public readonly string $fechaPago,
    ) {
    }

    /** @param array<string,mixed> $fila */
    public static function desdeFila(array $fila): self
    {
        $razonSocial = trim((string) ($fila['per_razon_social'] ?? ''));
        $nombre = $razonSocial !== ''
            ? $razonSocial
            : trim(trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? '')) . ', ' . ($fila['per_nombres'] ?? ''), ', ');

        $timestampIns = !empty($fila['ins_fecha']) ? strtotime((string) $fila['ins_fecha']) : false;
        $timestampPago = !empty($fila['pago_fecha']) ? strtotime((string) $fila['pago_fecha']) : false;

        return new self(
            id: (int) $fila['ins_id'],
            perId: (int) $fila['per_id'],
            ceId: (int) $fila['ce_id'],
            persona: $nombre !== '' ? $nombre : ('Persona #' . $fila['per_id']),
            costo: (float) ($fila['ins_costo'] ?? 0),
            fecha: $timestampIns !== false ? date('d/m/Y', $timestampIns) : '',
            pagado: !empty($fila['pago_id']),
            formaPago: trim((string) ($fila['fp_nombre'] ?? '')),
            fechaPago: $timestampPago !== false ? date('d/m/Y H:i', $timestampPago) : '',
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'ins_id' => $this->id,
            'per_id' => $this->perId,
            'ce_id' => $this->ceId,
            'persona' => $this->persona,
            'ins_costo' => $this->costo,
            'ins_fecha' => $this->fecha,
            'pagado' => $this->pagado,
            'estado_texto' => $this->pagado ? 'Pagado' : 'Pendiente',
            'forma_pago' => $this->formaPago,
            'fecha_pago' => $this->fechaPago,
        ];
    }
}
