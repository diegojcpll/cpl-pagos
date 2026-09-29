<?php

declare(strict_types=1);

namespace PortalIntranet\Middlewares;

/**
 * Filtro de seguridad para los Controllers migrados a MVC completo.
 * Envuelve las funciones de api/auth.php (requireLogin, requirePermission,
 * hasPermission, requireApiPermission) -- no las reemplaza, los ~80
 * Controllers "puente" existentes que las llaman directo se quedan igual.
 *
 * Tres formas de proteger una acción, según qué responde el Controller:
 * - pagina(): la acción renderiza HTML (View::render) -- sin sesión o sin
 *   permiso, redirige a login_admin.php (comportamiento normal de página).
 * - json(): la acción responde JSON (API/AJAX) -- sin sesión o sin
 *   permiso, responde 401/403 en JSON en vez de redirigir (igual que
 *   requireApiPermission(), ya usado en api/gestion_colegiado/*.php).
 * - sesion(): solo exige que haya sesión iniciada, sin exigir un permiso
 *   de módulo concreto (ej. /permisos/refrescar, que cualquier usuario
 *   logueado puede consultar sobre sí mismo).
 */
final class Auth
{
    private static function cargar(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            http_response_code(500);
            die('Error crítico: el motor de autenticación no está disponible.');
        }
    }

    public static function pagina(string $modulo, string $accion): void
    {
        self::cargar();
        requireLogin('/login_admin.php');
        requirePermission($modulo, $accion);
    }

    public static function json(string $modulo, string $accion): void
    {
        self::cargar();
        requireApiPermission([['mod' => $modulo, 'perm' => $accion]]);
    }

    public static function sesion(): void
    {
        self::cargar();
        requireLogin('/login_admin.php');
    }

    public static function can(string $modulo, string $accion): bool
    {
        self::cargar();
        return hasPermission($modulo, $accion);
    }
}
