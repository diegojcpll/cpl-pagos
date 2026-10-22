<?php
/**
 * PROPOSITO: el certificado de un curso o evento se emite solo cuando se cumple lo que ya exige InscripcionService::emitirCertificado
 * (asistió, el curso terminó y la inscripción está pagada), sin que la secretaria tenga que pulsar «Emitir» después de marcar la
 * asistencia y registrar el pago. Esas reglas siguen siendo las mismas: este servicio solo las vuelve a intentar en los momentos
 * en que algo pudo cambiar:
 *   - al marcar la asistencia (AsistenciaEventoService),
 *   - al registrar un pago que cubre la deuda de una inscripción (RegistrarPagoService),
 *   - una vez al día, para los cursos que terminaron (corridaDiaria; sin esto, un curso que termina mañana no certificaría a nadie).
 * Nunca lanza: si una regla no se cumple todavía, simplemente no emite.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Eventos\Eventos;

use PortalIntranet\Repositories\Eventos\Eventos\InscripcionRepository;

final class CertificadoAutomatico
{
    /** Valor de «emitido por» de los certificados que genera el sistema. */
    public const USUARIO = 'Automático';

    /** @return bool true si se emitió un certificado nuevo */
    public static function porInscripcion(\PDO $pdo, int $insId): bool
    {
        if ($insId <= 0) {
            return false;
        }

        try {
            return self::servicio($pdo)->emitirCertificado($insId, self::USUARIO)['nuevo'];
        } catch (\Throwable $e) {
            // Regla aún no cumplida (sin asistencia, curso sin terminar o con saldo): se reintenta cuando algo cambie.
            return false;
        }
    }

    /**
     * @param int[] $insIds
     * @return int certificados nuevos
     */
    public static function porInscripciones(\PDO $pdo, array $insIds): int
    {
        $emitidos = 0;

        foreach (array_unique($insIds) as $insId) {
            $emitidos += self::porInscripcion($pdo, (int) $insId) ? 1 : 0;
        }

        return $emitidos;
    }

    /**
     * Inscritos que asistieron y todavía no tienen certificado, de un curso (o de todos si $ceId es 0), cuyo curso ya terminó.
     *
     * @return int certificados nuevos
     */
    public static function pendientes(\PDO $pdo, int $ceId = 0, int $limite = 500): int
    {
        try {
            $stmt = $pdo->prepare(
                'SELECT i.ins_id
                   FROM INSCRIPCION i
                   INNER JOIN CURSO_EVENTO ce ON ce.ce_id = i.ce_id
                   LEFT JOIN certificado_curso cer ON cer.ins_id = i.ins_id
                  WHERE i.ins_asistio = 1 AND cer.cer_id IS NULL
                    AND (? = 0 OR i.ce_id = ?)
                    AND COALESCE(ce.ce_fecha_fin, ce.ce_fecha_inicio) <= NOW()
                    AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
                  ORDER BY i.ins_id ASC
                  LIMIT ' . max(1, $limite)
            );
            $stmt->execute([$ceId, $ceId]);

            return self::porInscripciones($pdo, array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN)));
        } catch (\Throwable $e) {
            error_log('[Certificado automático] ' . $e->getMessage());

            return 0;
        }
    }

    /** Una vez al día, con la primera visita al panel: certifica a quienes ya cumplían y esperaban a que terminara el curso. */
    public static function corridaDiaria(): int
    {
        $marca = (defined('PROJECT_ROOT') ? PROJECT_ROOT . '/storage' : sys_get_temp_dir()) . '/certificados_ultima_corrida.txt';

        try {
            if (is_file($marca) && trim((string) @file_get_contents($marca)) === date('Y-m-d')) {
                return 0;
            }

            if (!is_dir(dirname($marca))) {
                @mkdir(dirname($marca), 0775, true);
            }
            // Se anota primero: si dos personas entran a la vez, solo una hace el trabajo.
            @file_put_contents($marca, date('Y-m-d'), LOCK_EX);

            require_once PROJECT_ROOT . '/core/db.php';

            return self::pendientes(\DB::connect());
        } catch (\Throwable $e) {
            error_log('[Certificado automático] ' . $e->getMessage());

            return 0;
        }
    }

    private static function servicio(\PDO $pdo): InscripcionService
    {
        return new InscripcionService(new InscripcionRepository($pdo));
    }
}
