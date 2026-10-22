<?php
/**
 * PROPOSITO: única puerta para cambiar COLEGIADO.esthab_id. Antes lo escribían por su cuenta Pagos (mora), Sanciones,
 * Renuncias y Traslados, y solo la mora dejaba rastro: el «Historial de habilitación» no mostraba por qué un colegiado
 * pasó a Suspendido, Retirado o Trasladado. Ahora todos pasan por aquí y cada cambio queda en la bitácora.
 * Nunca lanza por la bitácora: anotar el cambio no debe impedirlo.
 */
declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura;

final class HabilitacionColegiado
{
    public const MODULO = 'habilitacion';
    public const ACCION = 'cambio_estado';

    /**
     * Cambia el estado de habilitación del colegiado (null = sin estado, p. ej. un honorario) y lo anota en la bitácora
     * con el formato «Colegiado col_id=N -> esthab_id=X (origen: detalle) [antes esthab_id=Y]» (0 = sin estado).
     *
     * @param bool $bitacora false cuando quien llama ya deja su propio registro (el recálculo por mora)
     * @return bool true si el estado cambió
     */
    public static function cambiar(
        \PDO $pdo,
        int $colId,
        ?int $nuevoEsthabId,
        string $origen,
        string $detalle = '',
        bool $bitacora = true,
        ?int $usuId = null
    ): bool {
        $stmt = $pdo->prepare('SELECT esthab_id FROM COLEGIADO WHERE col_id = ?');
        $stmt->execute([$colId]);
        $fila = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($fila === false) {
            return false;
        }

        $antes = $fila['esthab_id'] !== null ? (int) $fila['esthab_id'] : null;

        if ($antes === $nuevoEsthabId) {
            return false;
        }

        $pdo->prepare('UPDATE COLEGIADO SET esthab_id = ? WHERE col_id = ?')->execute([$nuevoEsthabId, $colId]);

        if ($bitacora) {
            try {
                $descripcion = 'Colegiado col_id=' . $colId . ' -> esthab_id=' . ($nuevoEsthabId ?? 0)
                    . ' (' . $origen . ($detalle !== '' ? ': ' . $detalle : '') . ') [antes esthab_id=' . ($antes ?? 0) . ']';
                $pdo->prepare('INSERT INTO BITACORA (usu_id, bit_modulo, bit_accion, bit_descripcion) VALUES (?, ?, ?, ?)')
                    ->execute([$usuId ?? self::usuarioActual(), self::MODULO, self::ACCION, mb_substr($descripcion, 0, 255)]);
            } catch (\Throwable $e) {
                error_log('[Habilitación] no se pudo anotar el cambio en la bitácora: ' . $e->getMessage());
            }
        }

        return true;
    }

    public static function usuarioActual(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }
}
