<?php
/**
 * PROPOSITO: Estatuto Art. 69 -- no pagar las cuotas ordinarias por tres meses consecutivos implica la inhabilitación
 * automática (y volver a pagar la restituye). La regla ya vive en MoraService (umbrales de «Moras y multas»); esto solo
 * decide CUÁNDO se aplica sin que nadie pulse «Recalcular habilitación»:
 *   - porPersona():  justo después de registrar un pago (se rehabilita en el acto al ponerse al día).
 *   - corridaDiaria(): una vez al día, con la primera visita al panel, porque una cuota que vence no avisa a nadie.
 * Nunca lanza: si algo falla, el pago o la pantalla siguen igual.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Pagos;

use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;

final class HabilitacionAutomatica
{
    /** Recalcula la habilitación del colegiado ligado a esa persona (si lo es). */
    public static function porPersona(\PDO $pdo, int $perId, ?int $usuId = null): void
    {
        try {
            $stmt = $pdo->prepare('SELECT MIN(col_id) FROM COLEGIADO WHERE per_id = ?');
            $stmt->execute([$perId]);
            $colId = (int) $stmt->fetchColumn();

            if ($colId > 0) {
                self::servicio($pdo)->recalcularHabilitacion($colId, $usuId);
            }
        } catch (\Throwable $e) {
            error_log('[Habilitación automática] ' . $e->getMessage());
        }
    }

    /**
     * Alinea la habilitación de un colegiado con sus pagos. Se llama cuando otro módulo (p. ej. Sanciones al levantar
     * una) lo deja «Habilitado» sin mirar si debe cuotas: aquí vuelve a Inhabilitado o Suspendido si corresponde.
     */
    public static function porColegiado(\PDO $pdo, int $colId, ?int $usuId = null): void
    {
        try {
            self::servicio($pdo)->recalcularHabilitacion($colId, $usuId ?? \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::usuarioActual());
        } catch (\Throwable $e) {
            error_log('[Habilitación automática] ' . $e->getMessage());
        }
    }

    /** Recalcula a todos los colegiados como máximo una vez por día. Devuelve cuántos cambiaron de estado. */
    public static function corridaDiaria(?int $usuId = null): int
    {
        $marca = (defined('PROJECT_ROOT') ? PROJECT_ROOT . '/storage' : sys_get_temp_dir()) . '/habilitacion_ultima_corrida.txt';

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
            $resultado = self::servicio(\DB::connect())->recalcularTodos($usuId);

            return (int) $resultado['actualizados'];
        } catch (\Throwable $e) {
            error_log('[Habilitación automática] ' . $e->getMessage());

            return 0;
        }
    }

    private static function servicio(\PDO $pdo): MoraService
    {
        return new MoraService(
            new ColegiadoPagoRepository($pdo),
            new DeudaRepository($pdo),
            new CatalogoRepository($pdo),
            new BitacoraRepository($pdo)
        );
    }
}
