<?php
/**
 * PROPOSITO: Datos de a quién avisar (correo y nombre) cuando cambia el estado de un trámite o de un ticket.
 */
declare(strict_types=1);

namespace PortalIntranet\Repositories\Correo;

use PortalIntranet\Repositories\BaseRepository;

final class NotificacionRepository extends BaseRepository
{
    /** @return array{correo:string, nombre:string, titulo:string, tc_id:?int}|null */
    public function destinatarioTramite(int $traId): ?array
    {
        $fila = $this->consultarUna(
            "SELECT t.tra_titulo AS titulo, tc.tc_id AS tc_id,
                    COALESCE(NULLIF(TRIM(tc.per_email), ''), p.per_email) AS correo,
                    TRIM(CONCAT(COALESCE(NULLIF(tc.per_nombres, ''), p.per_nombres, ''), ' ',
                                COALESCE(NULLIF(tc.per_ape_paterno, ''), p.per_ape_paterno, ''))) AS nombre
               FROM tramite t
               LEFT JOIN TRAMITE_COLEGIATURA tc ON tc.tra_id = t.tra_id
               LEFT JOIN usuario u ON u.usu_id = t.tra_usuario_id
               LEFT JOIN PERSONA p ON p.per_id = u.per_id
              WHERE t.tra_id = ?",
            [$traId]
        );

        return $this->normalizar($fila);
    }

    /** Registra una etapa en el seguimiento del expediente de colegiatura (Trazabilidad de expedientes). */
    public function registrarEtapa(int $tcId, string $estadoEtapa, string $responsable, string $accion, ?int $usuId): void
    {
        $this->ejecutar(
            "INSERT INTO tramite_colegiatura_etapa (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_fecha_hora, usu_id)
             VALUES (?, 'Mesa de Partes', ?, ?, ?, NOW(), ?)",
            [$tcId, $estadoEtapa, $responsable, $accion, $usuId]
        );
    }

    /** @return array{correo:string, nombre:string, titulo:string, codigo:string}|null */
    public function destinatarioTicket(int $ticId): ?array
    {
        $fila = $this->consultarUna(
            "SELECT t.tic_asunto AS titulo, t.tic_codigo AS codigo, p.per_email AS correo,
                    TRIM(CONCAT(COALESCE(p.per_nombres, ''), ' ', COALESCE(p.per_ape_paterno, ''))) AS nombre
               FROM ticket_soporte t
               LEFT JOIN usuario u ON u.usu_id = t.usu_id
               LEFT JOIN PERSONA p ON p.per_id = u.per_id
              WHERE t.tic_id = ?",
            [$ticId]
        );

        $r = $this->normalizar($fila);

        return $r === null ? null : $r + ['codigo' => trim((string) ($fila['codigo'] ?? ''))];
    }

    /** @param array<string,mixed>|null $fila @return array{correo:string, nombre:string, titulo:string, tc_id:?int}|null */
    private function normalizar(?array $fila): ?array
    {
        if ($fila === null) {
            return null;
        }

        $correo = trim((string) ($fila['correo'] ?? ''));

        return $correo === '' ? null : [
            'correo' => $correo,
            'nombre' => trim((string) ($fila['nombre'] ?? '')),
            'titulo' => trim((string) ($fila['titulo'] ?? '')),
            'tc_id' => isset($fila['tc_id']) && $fila['tc_id'] !== null ? (int) $fila['tc_id'] : null,
        ];
    }
}
