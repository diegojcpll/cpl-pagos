<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Front Controller del portal admin
|--------------------------------------------------------------------------
| Recibe el 100% de las peticiones que no son archivos físicos (ver
| ../.htaccess), arma el entorno y deja que el router (routes/web.php)
| decida qué Controller atiende la URL. Aquí no hay HTML ni lógica de
| negocio: cada pantalla es Controller -> (Service/Repository) -> View.
*/

define('PORTAL_INTRANET_ROOT', dirname(__DIR__));     // .../CPL/portal-intranet
define('PROJECT_ROOT', dirname(__DIR__, 2));       // .../CPL
define('VIEWS_PATH', PORTAL_INTRANET_ROOT . '/views');

// BASE_PATH + sesión (ADMIN_SESSION, porque la ruta contiene /portal-intranet/)
require_once PROJECT_ROOT . '/config/basePath.php';

// Sustitutos de mb_* por si el PHP del servidor no trae la extensión mbstring (ver el archivo)
require_once PORTAL_INTRANET_ROOT . '/src/Support/mbstring_fallback.php';

// Composer: PortalIntranet\ (portal-intranet/src) y Bramus\Router
require_once PROJECT_ROOT . '/vendor/autoload.php';

// requireLogin(), hasPermission(), etc.
require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

// e(), asset(), url()
require_once PORTAL_INTRANET_ROOT . '/src/Support/helpers.php';

// Un error fatal de PHP (memoria, tiempo, clase inexistente, etc.) dejaba una pantalla en blanco con
// HTTP 500 y la causa solo en un error_log al que no siempre se tiene acceso. Si hay sesión iniciada
// se muestra la causa técnica resumida (solo a administradores con sesión, nunca al público).
register_shutdown_function(static function (): void {
    $error = error_get_last();
    $fatales = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];

    if ($error === null || !in_array($error['type'], $fatales, true) || empty($_SESSION['user'])) {
        return;
    }

    $detalle = substr(preg_replace('/\s+/', ' ', (string) $error['message']), 0, 300)
        . ' @' . basename((string) $error['file']) . ':' . (int) $error['line'];

    if (!headers_sent()) {
        http_response_code(500);
    }

    $ruta = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (strpos($ruta, '/api/') !== false) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud. (Fatal: ' . $detalle . ')'], JSON_UNESCAPED_UNICODE);
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><div style="font:15px system-ui;max-width:760px;margin:60px auto;padding:0 20px">'
        . '<h2>No se pudo cargar esta pantalla</h2><p>Copia este texto y envíalo a soporte:</p>'
        . '<pre style="white-space:pre-wrap;background:#f4f4f5;padding:12px;border-radius:8px">' . htmlspecialchars($detalle, ENT_QUOTES, 'UTF-8') . '</pre></div>';
});

$router = new \Bramus\Router\Router();
// Bramus quita de REQUEST_URI tantos caracteres como mida el prefijo, sin comprobar que coincida:
// si INTRANET_BASE_PATH del .env no corresponde a la URL con la que se entró (p. ej. el .env de
// local copiado al servidor, donde el subdominio ya cuelga de la raíz), la ruta quedaba cortada
// y todo respondía «Ruta no definida». Solo se usa el prefijo si la URL realmente lo trae.
$rutaPeticion = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$prefijoRouter = rtrim((string) INTRANET_BASE, '/');
if ($prefijoRouter !== '' && $rutaPeticion !== $prefijoRouter && strpos($rutaPeticion, $prefijoRouter . '/') !== 0) {
    $prefijoRouter = '';
}
$router->setBasePath($prefijoRouter);

require PORTAL_INTRANET_ROOT . '/routes/web.php';
require PORTAL_INTRANET_ROOT . '/routes/api.php';

// Estatuto Art. 69: una vez al día, con la primera visita a una pantalla del panel, se recalcula la habilitación por mora.
// Se hace después de enviar la respuesta para no retrasar la página.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !empty($_SESSION['user']) && strpos($rutaPeticion, '/api/') === false) {
    $usuIdMora = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    register_shutdown_function(static function () use ($usuIdMora): void {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        // Primero las cuotas del mes vigente (el día 1 nace la del mes nuevo) y después la habilitación por mora.
        \PortalIntranet\Services\Pagos\CuotasAutomaticas::corridaDiaria($usuIdMora);
        \PortalIntranet\Services\Pagos\HabilitacionAutomatica::corridaDiaria($usuIdMora);
        // Cursos que terminaron: certifica a quienes ya asistieron y tienen el pago al día.
        \PortalIntranet\Services\Eventos\Eventos\CertificadoAutomatico::corridaDiaria();
        // Recordatorio por correo de los pagos que vencen en los próximos días (una sola vez por deuda).
        require_once PROJECT_ROOT . '/core/lib/AvisosCorreo.php';
        \AvisosCorreo::corridaDiaria();
    });
}

$router->run();
