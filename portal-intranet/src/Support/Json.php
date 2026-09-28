<?php
/**
 * PROPOSITO: Entrada y salida JSON de los endpoints AJAX del portal-intranet.
 *  - cuerpo(): lee el JSON de la petición con límites (tamaño, tipo, forma).
 *  - ok()/error(): respuesta uniforme {ok, msg, ...} que ya entiende el JS.
 * Nunca se devuelve al cliente el texto de una excepción interna.
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

final class Json
{
    private const MAX_BYTES = 1048576; // 1 MB

    /** @return array<string,mixed> */
    public static function cuerpo(): array
    {
        $tipo = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

        // Exigir application/json evita que un formulario de otro sitio
        // (text/plain, x-www-form-urlencoded) pueda disparar la acción.
        if (!str_starts_with($tipo, 'application/json')) {
            self::error('Tipo de contenido no admitido.', 415);
        }

        $raw = file_get_contents('php://input', false, null, 0, self::MAX_BYTES + 1);

        if ($raw === false || $raw === '') {
            return [];
        }

        if (strlen($raw) > self::MAX_BYTES) {
            self::error('La solicitud es demasiado grande.', 413);
        }

        $datos = json_decode($raw, true, 12);

        if (!is_array($datos)) {
            self::error('El cuerpo de la solicitud no es válido.', 400);
        }

        return $datos;
    }

    /** @param array<string,mixed> $extra */
    public static function ok(string $msg, array $extra = []): never
    {
        self::enviar(array_merge(['ok' => true, 'msg' => $msg], $extra), 200);
    }

    public static function error(string $msg, int $codigo = 422): never
    {
        self::enviar(['ok' => false, 'msg' => $msg], $codigo);
    }

    /** @param array<string,mixed> $datos */
    public static function enviar(array $datos, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
