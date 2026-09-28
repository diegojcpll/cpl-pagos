<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Funciones globales del portal admin (las usan vistas y layout)
|--------------------------------------------------------------------------
| Se cargan con require_once desde public/index.php y desde
| views/layout/admin_head.php (para que las páginas antiguas que aún no
| pasan por el front controller también las tengan).
*/

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('assetVersion')) {
    function assetVersion(string $absolutePath): int
    {
        return is_file($absolutePath) ? filemtime($absolutePath) : time();
    }
}

if (!function_exists('adminAsset')) {
    /**
     * Ubica un asset del admin ("/assets/css/...") primero en
     * portal-intranet/public (destino de la migración a MVC) y, si aún no se
     * movió allí, en la raíz del proyecto -- así se puede migrar de a poco.
     * Devuelve [url, ruta absoluta] para armar el href/src y el ?v=.
     *
     * @return array{0:string,1:string}
     */
    function adminAsset(string $path, string $intranetBase, string $globalBase, string $projectRoot): array
    {
        $publicFile = $projectRoot . '/portal-intranet/public' . $path;

        if (is_file($publicFile)) {
            return [$intranetBase . '/public' . $path, $publicFile];
        }

        return [$globalBase . $path, $projectRoot . $path];
    }
}

if (!function_exists('asset')) {
    /** URL versionada de un asset del admin: asset('/assets/js/shared/admin-menu.js'). */
    function asset(string $path): string
    {
        [$url, $file] = adminAsset($path, INTRANET_BASE, BASE_PATH, PROJECT_ROOT);

        return $url . '?v=' . assetVersion($file);
    }
}

if (!function_exists('url')) {
    /** URL absoluta de una ruta del router: url('/aseguradora'). */
    function url(string $ruta = '/'): string
    {
        return INTRANET_BASE . ($ruta === '/' ? '/' : $ruta);
    }
}
