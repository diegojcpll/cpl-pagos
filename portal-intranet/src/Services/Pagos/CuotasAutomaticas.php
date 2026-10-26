<?php
/**
 * PROPOSITO: Las cuotas ordinarias se generan solas, sin que nadie las genere una por una:
 *   - corridaDiaria(): una vez al día, con la primera visita al panel, crea la cuota del mes vigente a todos los que
 *     cotizan y aún no la tienen. El día 1 de cada mes eso genera la cuota del mes nuevo; si el colegiado ya la había
 *     pagado por adelantado, no se duplica.
 *   - alIncorporar(): al incorporar un colegiado, su cuota del mes vigente se crea en el acto (misma transacción).
 * Nunca lanza desde la corrida: si algo falla, la pantalla sigue igual.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CuotaAnualRepository;

final class CuotasAutomaticas
{
    /** Crea la cuota del mes vigente a todos los que cotizan. Devuelve cuántas creó. */
    public static function corridaDiaria(?int $usuId = null): int
    {
        $marca = (defined('PROJECT_ROOT') ? PROJECT_ROOT . '/storage' : sys_get_temp_dir()) . '/cuotas_ultima_corrida.txt';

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

            return (int) self::servicio(\DB::connect())->generarDesde(null, null, $usuId)['creadas'];
        } catch (\Throwable $e) {
            error_log('[Cuotas automáticas] ' . $e->getMessage());

            return 0;
        }
    }

    /**
     * Cuota del mes vigente de un colegiado recién incorporado. Va dentro de la transacción de Incorporar; si falla,
     * se anota y la incorporación sigue (la corrida del día la creará).
     */
    public static function alIncorporar(\PDO $pdo, int $perId): void
    {
        try {
            self::servicio($pdo)->generarMesVigenteParaPersona($perId);
        } catch (\Throwable $e) {
            error_log('[Cuotas automáticas] ' . $e->getMessage());
        }
    }

    public static function servicio(\PDO $pdo): CuotaAnualService
    {
        return new CuotaAnualService(new CuotaAnualRepository($pdo), new BitacoraRepository($pdo));
    }
}
