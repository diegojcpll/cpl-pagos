<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Solicitudes de deuda a externos (tabla deuda_solicitud). Una deuda manual a
 * una persona que no es colegiada queda aquí, con su sustento, hasta que otro
 * usuario la aprueba (entonces se crea la DEUDA real) o la rechaza.
 */
final class DeudaSolicitudRepository extends Repository
{
    /** Externo = persona sin ningún registro en COLEGIADO. */
    public function esExterno(int $perId): bool
    {
        return $this->consultarUna('SELECT 1 FROM COLEGIADO WHERE per_id = ? LIMIT 1', [$perId]) === null;
    }

    public function crear(int $perId, int $concId, float $monto, string $vencimiento, string $descripcion, string $sustento, ?int $usuId): int
    {
        $this->ejecutar(
            'INSERT INTO deuda_solicitud (per_id, conc_id, ds_monto, ds_fecha_vencimiento, ds_descripcion, ds_sustento, ds_usu_solicita)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$perId, $concId, round($monto, 2), $vencimiento, $descripcion !== '' ? $descripcion : null, $sustento, $usuId]
        );

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null bloquea la fila (FOR UPDATE) para que dos usuarios no la resuelvan a la vez */
    public function buscarParaResolver(int $dsId): ?array
    {
        return $this->consultarUna('SELECT * FROM deuda_solicitud WHERE ds_id = ? FOR UPDATE', [$dsId]);
    }

    public function marcarAprobada(int $dsId, int $usuId, int $deuId): void
    {
        $this->ejecutar(
            "UPDATE deuda_solicitud SET ds_estado = 'A', ds_usu_resuelve = ?, ds_fecha_resolucion = NOW(), deu_id = ? WHERE ds_id = ? AND ds_estado = 'P'",
            [$usuId, $deuId, $dsId]
        );
    }

    public function marcarRechazada(int $dsId, int $usuId, string $motivo): void
    {
        $this->ejecutar(
            "UPDATE deuda_solicitud SET ds_estado = 'R', ds_usu_resuelve = ?, ds_fecha_resolucion = NOW(), ds_motivo_rechazo = ? WHERE ds_id = ? AND ds_estado = 'P'",
            [$usuId, $motivo, $dsId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(string $estado = ''): array
    {
        $filtro = in_array($estado, ['P', 'A', 'R'], true) ? 'WHERE s.ds_estado = ?' : '';

        return $this->consultar(
            "SELECT s.ds_id, s.per_id, s.conc_id, s.ds_monto, s.ds_fecha_vencimiento, s.ds_descripcion, s.ds_sustento,
                    s.ds_estado, s.ds_fecha_solicitud, s.ds_fecha_resolucion, s.ds_motivo_rechazo, s.deu_id,
                    s.ds_usu_solicita, s.ds_usu_resuelve,
                    p.per_razon_social, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_nro_dociden,
                    td.tipo_dociden_abreviatura, c.conc_nombre,
                    us.usu_nombre_usuario AS solicitado_por, ur.usu_nombre_usuario AS resuelto_por
               FROM deuda_solicitud s
               JOIN PERSONA p ON p.per_id = s.per_id
               JOIN CONCEPTO_COBRO c ON c.conc_id = s.conc_id
               LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
               LEFT JOIN usuario us ON us.usu_id = s.ds_usu_solicita
               LEFT JOIN usuario ur ON ur.usu_id = s.ds_usu_resuelve
               $filtro
              ORDER BY s.ds_estado = 'P' DESC, s.ds_fecha_solicitud DESC",
            $filtro !== '' ? [$estado] : []
        );
    }

    public function contarPendientes(): int
    {
        return (int) ($this->consultarUna("SELECT COUNT(*) AS n FROM deuda_solicitud WHERE ds_estado = 'P'")['n'] ?? 0);
    }
}
