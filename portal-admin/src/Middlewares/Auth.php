<?php
/**
 * PROPOSITO: Filtro de seguridad de las rutas del portal-admin.
 * Verifica sesión y permiso ANTES de que el Controller haga nada.
 *  - pagina(): para pantallas HTML -> redirige al login / a "sin permisos".
 *  - json():   para endpoints AJAX  -> responde 401/403 en JSON (redirigir
 *              rompería el fetch() del cliente, que esperaría JSON) y, en
 *              peticiones que modifican datos, rechaza las que vengan de
 *              otro origen (defensa contra CSRF).
 */
declare(strict_types=1);

namespace PortalAdmin\Middlewares;

final class Auth
{
    public static function pagina(string $modulo, string $permiso): void
    {
        requireLogin('/login_admin.php');
        requirePermission($modulo, $permiso);
    }

    public static function json(string $modulo, string $permiso): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            self::rechazar(401, 'Sesión no iniciada o expirada.');
        }

        if (!hasPermission($modulo, $permiso)) {
            self::rechazar(403, 'No tienes permisos para realizar esta acción.');
        }

        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'OPTIONS'], true)
            && !self::mismoOrigen()) {
            self::rechazar(403, 'Solicitud no permitida.');
        }
    }

    /** Endpoint JSON que solo exige una sesión iniciada (sin permiso de módulo). */
    public static function sesion(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            self::rechazar(401, 'Sesión no iniciada o expirada.');
        }
    }

    /**
     * La petición que modifica datos debe originarse en este mismo sitio.
     * Se usa Origin (o Sec-Fetch-Site cuando el navegador no envía Origin);
     * si ninguno viene (herramientas de línea de comandos) se deja pasar,
     * porque no llevan la cookie de sesión de un usuario engañado.
     */
    private static function mismoOrigen(): bool
    {
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origen !== '') {
            $hostOrigen = strtolower((string) parse_url($origen, PHP_URL_HOST));
            $hostActual = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);

            return $hostOrigen !== '' && $hostOrigen === $hostActual;
        }

        $sitio = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';

        return $sitio === '' || in_array($sitio, ['same-origin', 'none'], true);
    }

    private static function rechazar(int $codigo, string $mensaje): never
    {
        http_response_code($codigo);

        // Se emiten las dos convenciones que ya usa el front (ok/msg en los
        // listados y success/message en los CRUD) para no tocar el JS.
        echo json_encode([
            'ok' => false,
            'msg' => $mensaje,
            'success' => false,
            'message' => $mensaje,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
