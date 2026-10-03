<?php

namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Support\View;

/**
 * Formulario de creación/edición de publicaciones (?id= activa el modo
 * edición, resuelto enteramente en el cliente -- esta vista es
 * agnóstica de crear/editar). Migrado desde
 * portal-intranet/gestion_contenido/nueva_publicacion.php.
 *
 * Sin requirePermission de página (igual que el original): cualquier
 * usuario logueado puede abrir el formulario, pero guardar exige
 * 'publicaciones.create'/'publicaciones.edit' en el API
 * (PublicacionController::api()).
 */
class NuevaPublicacionController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');

        $currentSection = 'contenido';
        // "Nueva publicación" no es una opción del menú: cuelga de Publicaciones,
        // así el grupo Portal web > Contenido sigue abierto y marcado.
        $currentSubsection = 'publicaciones';
        $pageTitle = 'Nueva publicación';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/portalWeb/contenido/nueva_publicacion.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
