<?php
declare(strict_types=1);

/*
| Compatibilidad: la pantalla de inicio ahora la sirve el router
| (routes/web.php -> HomeController -> views/inicio.php).
| Este archivo solo redirige los favoritos / enlaces antiguos.
*/

require_once __DIR__ . '/../config/basePath.php';

header('Location: ' . BASE_PATH . '/portal-admin/', true, 301);
exit;
