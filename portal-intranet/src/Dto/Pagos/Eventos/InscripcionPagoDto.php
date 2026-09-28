<?php

declare(strict_types=1);

namespace PortalIntranet\Dto\Pagos\Eventos;

/**
 * Representa una fila de INSCRIPCION (con la persona y, si ya se generó,
 * su DEUDA) para el JSON de la API. El estado tiene 3 posibilidades, no 2:
 * "sin deuda generada" (todavía no se activó como cobrable), "pendiente"
 * (deuda generada con saldo > 0) y "pagado" (deuda con saldo en 0).
 */
final class InscripcionPagoDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $perId,
        public readonly int $ceId,
        public readonly string $persona,
        public readonly float $costo,
        public readonly string $fecha,
        public readonly ?int $deuId,
        public readonly float $saldoDeuda,
        public readonly bool $tieneDeuda,
        public readonly bool $pendiente,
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

        $tieneDeuda = isset($fila['deu_id']) && $fila['deu_id'] !== null;
        $saldoDeuda = $tieneDeuda ? (float) ($fila['deu_saldo'] ?? 0) : 0.0;

        return new self(
            id: (int) $fila['ins_id'],
            perId: (int) $fila['per_id'],
            ceId: (int) $fila['ce_id'],
            persona: $nombre !== '' ? $nombre : ('Persona #' . $fila['per_id']),
            costo: (float) ($fila['ins_costo'] ?? 0),
            fecha: $timestampIns !== false ? date('d/m/Y', $timestampIns) : '',
            deuId: $tieneDeuda ? (int) $fila['deu_id'] : null,
            saldoDeuda: $saldoDeuda,
            tieneDeuda: $tieneDeuda,
            pendiente: $tieneDeuda && $saldoDeuda > 0.0,
        );
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        $estadoTexto = !$this->tieneDeuda ? 'Sin deuda generada' : ($this->pendiente ? 'Pendiente' : 'Pagado');

        return [
            'ins_id' => $this->id,
            'per_id' => $this->perId,
            'ce_id' => $this->ceId,
            'persona' => $this->persona,
            'ins_costo' => $this->costo,
            'ins_fecha' => $this->fecha,
            'deu_id' => $this->deuId,
            'deu_saldo' => $this->saldoDeuda,
            'tiene_deuda' => $this->tieneDeuda,
            'pendiente' => $this->pendiente,
            'estado_texto' => $estadoTexto,
        ];
    }
}
