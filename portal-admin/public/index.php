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

define('PORTAL_ADMIN_ROOT', dirname(__DIR__));     // .../CPL/portal-admin
define('PROJECT_ROOT', dirname(__DIR__, 2));       // .../CPL
define('VIEWS_PATH', PORTAL_ADMIN_ROOT . '/views');

// BASE_PATH + sesión (ADMIN_SESSION, porque la ruta contiene /portal-admin/)
require_once PROJECT_ROOT . '/config/basePath.php';

// Composer: PortalAdmin\ (portal-admin/src) y Bramus\Router
require_once PROJECT_ROOT . '/vendor/autoload.php';

// requireLogin(), hasPermission(), etc.
require_once PROJECT_ROOT . '/api/auth.php';

// e(), asset(), url()
require_once PORTAL_ADMIN_ROOT . '/src/Support/helpers.php';

$router = new \Bramus\Router\Router();
$router->setBasePath(BASE_PATH . '/portal-admin');

require PORTAL_ADMIN_ROOT . '/routes/web.php';
require PORTAL_ADMIN_ROOT . '/routes/api.php';

$router->run();
