<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Registrar pago: cobra una o varias deudas de un
 * colegiado o persona externa (con forma de pago, cajero y referencia).
 * Migrado desde portal-admin/pagos/registrar_pago.php. Solo es la pantalla:
 * los datos van por /api/pagos/colegiado/colegiados (acciones
 * listar_deudores, listar_por_colegiado, catalogos, registrar_pago).
 */
class RegistrarPagoController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'register_payment');

        $pageTitle = 'Registrar pago';
        $currentSection = 'Pagos';
        $currentSubsection = 'registrar_pago';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/registrar_pago.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
