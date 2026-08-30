<?php

function app_destroy_named_session(string $sessionName): void
{
    if (session_status() === PHP_SESSION_ACTIVE && session_name() !== $sessionName) {
        session_write_close();
    }

    if (session_status() === PHP_SESSION_NONE) {
        if (session_name() !== $sessionName) {
            session_name($sessionName);
        }
        session_start();
    }

    $cookieName = session_name();

    // 1. Vaciar el array superglobal y desvincular variables de memoria
    $_SESSION = [];
    session_unset();

    // 2. Borrar cookie del navegador en múltiples paths para asegurar eliminación
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $expire = time() - 3600;
        $cookiePath = $params['path'] ?: '/';

        setcookie(
            $cookieName,
            '',
            $expire,
            $cookiePath,
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );

        if ($cookiePath !== '/') {
            setcookie(
                $cookieName,
                '',
                $expire,
                '/',
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }

        if (defined('BASE_PATH') && BASE_PATH !== '' && BASE_PATH !== '/' && BASE_PATH !== $cookiePath) {
            setcookie(
                $cookieName,
                '',
                $expire,
                BASE_PATH,
                $params['domain'] ?? '',
                (bool) ($params['secure'] ?? false),
                (bool) ($params['httponly'] ?? true)
            );
        }
    }

    // 3. Destruir los datos físicos de la sesión en el servidor
    session_destroy();
    session_write_close();
}

function app_send_logout_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

function app_logout_and_redirect(string $sessionName, string $redirectUrl): void
{
    app_destroy_named_session($sessionName);
    app_send_logout_headers();

    header('Location: ' . $redirectUrl);
    exit;
}
