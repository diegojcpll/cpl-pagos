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

// Composer: PortalIntranet\ (portal-intranet/src) y Bramus\Router
require_once PROJECT_ROOT . '/vendor/autoload.php';

// requireLogin(), hasPermission(), etc.
require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

// e(), asset(), url()
require_once PORTAL_INTRANET_ROOT . '/src/Support/helpers.php';

$router = new \Bramus\Router\Router();
$router->setBasePath(INTRANET_BASE);

require PORTAL_INTRANET_ROOT . '/routes/web.php';
require PORTAL_INTRANET_ROOT . '/routes/api.php';

$router->run();
