<?php

declare(strict_types=1);

namespace PortalAdmin\Support;

/**
 * Renderiza una vista de views/ pasándole las variables que armó el
 * controlador. Las vistas no tienen lógica de negocio: solo pintan lo que
 * reciben ($pageTitle, $canCreateX, etc.) más $basePath y $assetUrl.
 */
final class View
{
    /** @param array<string,mixed> $datos */
    public static function render(string $vista, array $datos = []): void
    {
        if (!is_file($vista)) {
            http_response_code(500);
            die('Error crítico: no se encuentra la vista en ' . $vista);
        }

        $datos += [
            'basePath' => BASE_PATH,
            'assetUrl' => BASE_PATH . '/portal-admin/public',
        ];

        // Closure estática: la vista solo ve $datos, no el controlador ($this).
        (static function (string $__vista, array $__datos): void {
            extract($__datos, EXTR_SKIP);
            require $__vista;
        })($vista, $datos);
    }
}
