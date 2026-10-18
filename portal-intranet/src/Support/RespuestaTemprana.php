<?php
/**
 * PROPOSITO: Envía la respuesta JSON y CIERRA la conexión con el navegador, dejando que el script siga en segundo
 * plano (por ejemplo para mandar un correo después de guardar). Funciona con mod_php (Content-Length +
 * Connection: close + flush) y con php-fpm (fastcgi_finish_request).
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

final class RespuestaTemprana
{
    /** @param array<string,mixed> $datos */
    public static function json(array $datos, int $codigo = 200): void
    {
        ignore_user_abort(true);

        $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Limpia cualquier buffer previo para controlar el Content-Length exacto.
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        ob_start();
        echo $json;
        $longitud = ob_get_length();

        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . $longitud);
        header('Connection: close');

        ob_end_flush();
        flush();

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
    }
}
