<?php

namespace PortalIntranet\Controllers\Pagos;

use PortalIntranet\Support\View;

/**
 * Cascarón sin CRUD todavía ("módulo pendiente de implementación por
 * el equipo asignado"). Sin enlace en el sidebar (no aparece en el
 * documento, pedido de Junior), accesible solo por URL directa.
 * Migrado desde portal-intranet/pagos/clientes.php.
 */
class ClienteController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');

        $pageTitle = 'Cliente';
        $currentSection = 'Pagos';
        $currentSubsection = 'cliente';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/clientes.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
