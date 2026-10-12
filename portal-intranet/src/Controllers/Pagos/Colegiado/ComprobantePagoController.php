<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Comprobantes: emisión y anulación de comprobantes
 * de pago a partir de pagos ya registrados. Migrado desde
 * portal-admin/pagos/comprobantes.php. Solo es la pantalla: los datos van
 * por /api/pagos/colegiado/colegiados (acciones listar_comprobantes,
 * pagos_sin_comprobante, catalogos, emitir_comprobante, anular_comprobante).
 */
class ComprobantePagoController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'view');

        $pageTitle = 'Comprobantes';
        $currentSection = 'Pagos';
        $currentSubsection = 'comprobante_pago';

        $canEmitir = hasPermission('colegiado_pago', 'comprobante_emit');
        $canAnular = hasPermission('colegiado_pago', 'comprobante_void');

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/comprobantes.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
