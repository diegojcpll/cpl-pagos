<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Aprobación de deudas: las deudas manuales a externos
 * quedan como solicitud con su sustento hasta que otro usuario las aprueba o
 * rechaza. Solo es la pantalla: los datos van por /api/pagos/colegiado/colegiados
 * (acciones listar_solicitudes, aprobar_solicitud, rechazar_solicitud).
 */
class AprobacionDeudaController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $pageTitle = 'Aprobación de deudas';
        $currentSection = 'Pagos';
        $currentSubsection = 'aprobacion_deudas';
        $puedeResolver = hasPermission('colegiado_pago', 'deuda_aprobar');

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/aprobacion_deudas.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
