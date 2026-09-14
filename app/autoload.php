<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Autoloader de la capa app/ (App\...)
|--------------------------------------------------------------------------
|
| El proyecto no usa el autoload de Composer para su propio código (solo
| para dependencias de terceros como dompdf/phpspreadsheet, y no hay
| binario de Composer disponible en este entorno para regenerar
| vendor/composer/autoload_psr4.php). En vez de forzar esa dependencia,
| se registra un autoloader PSR-4 mínimo: convierte "App\Pagos\Foo\Bar"
| en app/Pagos/Foo/Bar.php.
|
| Este archivo se incluye una sola vez, desde cada controlador
| (api/*.php) que necesite clases de app/ -- mismo criterio que el resto
| del proyecto de requerir explícitamente cada dependencia por archivo
| (no hay un bootstrap global que todos compartan).
*/

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';

    if (!str_starts_with($clase, $prefijo)) {
        return;
    }

    $relativa = substr($clase, strlen($prefijo));
    $ruta = __DIR__ . '/' . str_replace('\\', '/', $relativa) . '.php';

    if (is_file($ruta)) {
        require_once $ruta;
    }
});
