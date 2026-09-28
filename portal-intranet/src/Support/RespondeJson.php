<?php
/**
 * PROPOSITO: Manejo uniforme de errores para los controllers JSON.
 * Una acción devuelve ['msg' => ..., ...extra] si salió bien. Una regla de
 * negocio incumplida (ValidationException) responde su mensaje (422); ante
 * cualquier otro fallo se registra el detalle y al usuario solo se le dice
 * que hubo un error interno (nunca el texto de la excepción ni del SQL).
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

use PortalIntranet\Validators\ValidationException;
use Throwable;

trait RespondeJson
{
    /** @param callable():array<string,mixed> $accion */
    protected function ejecutar(callable $accion): never
    {
        try {
            $resultado = $accion();
            $msg = (string) ($resultado['msg'] ?? '');
            unset($resultado['msg']);

            Json::ok($msg, $resultado);
        } catch (ValidationException $e) {
            Json::error($e->getMessage(), 422);
        } catch (Throwable $e) {
            error_log(static::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            Json::error('Ocurrió un error interno. Inténtalo de nuevo.', 500);
        }
    }
}
