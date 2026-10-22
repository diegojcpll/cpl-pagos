<?php
/**
 * PROPOSITO: cuando un colegiado deja de cotizar (renuncia aceptada, traslado completado, expulsión, exoneración otorgada o
 * pase a Miembro Vitalicio), sus cuotas mensuales YA generadas para los meses que ya no le corresponden se quitan para que no
 * queden como deuda, inflen «Por cobrar» ni cuenten como mora. Regla única (la misma de la generación de cuotas, ver
 * CuotaAnualRepository::personasQueCotizan): la cuota de un mes no se cobra si el hecho rige desde el primer día de ese mes.
 * Solo se quitan cuotas ordinarias sin ningún pago ni comprobante (nunca se toca lo ya cobrado) y se anota en la bitácora.
 * Nunca lanza: si algo falla, el cambio que la originó sigue igual.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;

final class LiberarCuotas
{
    /** @return int cuotas quitadas */
    public static function desdeColegiado(\PDO $pdo, int $colId, string $fechaEfecto, string $motivo, ?int $usuId = null): int
    {
        try {
            $stmt = $pdo->prepare('SELECT per_id FROM COLEGIADO WHERE col_id = ?');
            $stmt->execute([$colId]);
            $perId = (int) $stmt->fetchColumn();

            return $perId > 0 ? self::desdePersona($pdo, $perId, $fechaEfecto, $motivo, $usuId) : 0;
        } catch (\Throwable $e) {
            error_log('[Liberar cuotas] ' . $e->getMessage());

            return 0;
        }
    }

    /** @return int cuotas quitadas */
    public static function desdePersona(\PDO $pdo, int $perId, string $fechaEfecto, string $motivo, ?int $usuId = null): int
    {
        try {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $fechaEfecto)) {
                return 0;
            }

            $fecha = substr($fechaEfecto, 0, 10);
            $cuotas = new CuotaAnualRepository($pdo);
            $ids = [];

            foreach ($cuotas->cuotasOrdinariasSinPagar($perId) as $c) {
                $periodo = CuotaAnualService::periodoDe((string) ($c['deu_descripcion'] ?? ''), (string) ($c['deu_fecha_generacion'] ?? ''));

                // «Desde» el primer día del mes: si el hecho es del 15 de junio, junio sigue siendo suyo y julio ya no.
                if ($periodo !== null && $fecha <= $periodo . '-01') {
                    $ids[] = (int) $c['deu_id'];
                }
            }

            $quitadas = $cuotas->eliminarCuotas($ids);

            if ($quitadas > 0) {
                (new BitacoraRepository($pdo))->registrar(
                    $usuId ?? \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::usuarioActual(),
                    'colegiado_pago',
                    'liberar_cuotas',
                    'per_id=' . $perId . ': ' . $quitadas . ' cuota(s) sin pagos desde ' . $fecha . ' (' . $motivo . ')'
                );
            }

            return $quitadas;
        } catch (\Throwable $e) {
            error_log('[Liberar cuotas] ' . $e->getMessage());

            return 0;
        }
    }
}
